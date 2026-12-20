<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Admin web page to backfill external image localization for existing
 * Database records.
 *
 * Only users with the local/mention:manage capability at system level may
 * access this page. Queueing tasks requires a valid sesskey (CSRF protection).
 *
 * The page does NOT download images itself. It scans existing database records
 * whose textarea fields contain <img> tags, groups the matching record ids
 * into batches, and queues one adhoc task per batch
 * (\local_mention\task\sync_external_images). The cron worker then reuses the
 * same idempotent localization logic as entry saving.
 *
 * Access: Site administration > Plugins > Local plugins > Backfill external images
 *
 * @package   local_mention
 * @copyright 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$databaseid  = optional_param('databaseid', '', PARAM_RAW);
$databaseid  = trim($databaseid);
$recordid    = optional_param('rid', '', PARAM_RAW);
$recordid    = trim($recordid);
$batchsize   = optional_param('batchsize', 100, PARAM_INT);
$recordlimit = optional_param('recordlimit', 0, PARAM_INT);
$action      = optional_param('action', '', PARAM_ALPHA);

admin_externalpage_setup('local_mention_syncextimages');

if ($action) {
    require_sesskey();
    if (!in_array($action, ['preview', 'queue'], true)) {
        throw new moodle_exception('invalidaction', 'local_mention');
    }
}

$formurl = new moodle_url('/local/mention/sync_external_images.php');
$formurl->param('sesskey', sesskey());

// Helper: normalize a comma/spaces separated id list ("3, 7" / "3 7") => array of ints.
$parseidlist = function ($value): array {
    if ($value === '') {
        return [];
    }
    return array_values(array_filter(array_map('intval', preg_split('/[\s,]+/', $value))));
};

// Helper: classify an img src the same way localize_external_images() does,
// so the preview can show what the backfill would skip / process.
$classifyurl = function (string $url): string {
    global $CFG;
    if (strpos($url, '@@PLUGINFILE@@') !== false) {
        return 'pluginfile';
    }
    $urlhost = parse_url($url, PHP_URL_HOST);
    $sitehost = parse_url($CFG->wwwroot, PHP_URL_HOST);
    if ($urlhost && strcasecmp($urlhost, $sitehost) === 0) {
        return 'site';
    }
    $cdnconfig = get_config('local_mention', 'cdn_domains');
    if ($cdnconfig && $urlhost) {
        foreach (preg_split('/\r\n|\r|\n/', $cdnconfig) as $line) {
            if (trim($line) !== '' && strcasecmp(strtolower($urlhost), strtolower(trim($line))) === 0) {
                return 'cdn';
            }
        }
    }
    if (!preg_match('/^https?:\/\//i', $url)) {
        return 'other';
    }
    return 'external';
};

// Helper: collect all <img> src values from the textarea fields of the
// given records, together with their recordid / field / classification.
$collectimgs = function (array $recordids) use ($DB, $classifyurl): array {
    if (empty($recordids)) {
        return [];
    }
    [$insql, $inparams] = $DB->get_in_or_equal($recordids, SQL_PARAMS_NAMED, 'rpre');
    $contents = $DB->get_records_sql(
        "SELECT dc.id, dc.recordid, dc.content, df.name AS fieldname, dr.dataid
           FROM {data_content} dc
           JOIN {data_fields} df ON df.id = dc.fieldid AND df.type = 'textarea'
           JOIN {data_records} dr ON dr.id = dc.recordid
          WHERE dc.recordid $insql
            AND dc.content IS NOT NULL AND dc.content <> ''",
        $inparams
    );
    $items = [];
    foreach ($contents as $content) {
        if (!preg_match_all('/<img[^>]+src\s*=\s*["\']([^"\']+)["\'][^>]*>/i', $content->content, $matches)) {
            continue;
        }
        foreach ($matches[1] as $raw) {
            // 与 localize_external_images() 相同的 URL 清洗规则。
            $url = trim($raw, "`\"' \t\n\r\0\x0B");
            if ($url === '') {
                continue;
            }
            $items[] = [
                'recordid' => $content->recordid,
                'dataid' => $content->dataid,
                'fieldname' => $content->fieldname,
                'url' => $url,
                'status' => $classifyurl($url),
            ];
        }
    }
    return $items;
};

$databaseid = $parseidlist($databaseid);
$recordid   = $parseidlist($recordid);

// Build the WHERE clause used to find candidate records.
$conditions = ["df.type = 'textarea'"];
$params = [];
if (!empty($databaseid)) {
    [$idsql, $idparams] = $DB->get_in_or_equal($databaseid, SQL_PARAMS_NAMED, 'did');
    $conditions[] = "dr.dataid $idsql";
    $params += $idparams;
}
if (!empty($recordid)) {
    [$ridsql, $ridparams] = $DB->get_in_or_equal($recordid, SQL_PARAMS_NAMED, 'rid');
    $conditions[] = "dc.recordid $ridsql";
    $params += $ridparams;
}
// A LIKE pre-filter on '<img' keeps the scan cheap; exact external-image
// detection happens later inside localize_external_images (idempotent).
$likeimg = $DB->sql_like('dc.content', ':likeimg', false);
$conditions[] = $likeimg;
$params['likeimg'] = '%<img%';

$where = implode(' AND ', $conditions);

$sqlcount = "SELECT COUNT(DISTINCT dc.recordid) AS cnt
               FROM {data_content} dc
               JOIN {data_records} dr ON dr.id = dc.recordid
               JOIN {data_fields} df ON df.id = dc.fieldid
              WHERE $where";

$sqlids = "SELECT DISTINCT dc.recordid
             FROM {data_content} dc
             JOIN {data_records} dr ON dr.id = dc.recordid
             JOIN {data_fields} df ON df.id = dc.fieldid
            WHERE $where
            ORDER BY dc.recordid";

$result = null;
if ($action === 'preview') {
    $total = $DB->count_records_sql($sqlcount, $params);
    $result = ['action' => 'preview', 'total' => $total];

    // 预览时列出候选条目的图片链接（限制条数，避免一次查询过多导致页面卡顿）。
    // 与「单次点击最多条数」联动，未设置时默认最多预览 50 条。
    $previewlimit = $recordlimit > 0 ? $recordlimit : 50;
    if ($total > 0) {
        $previewids = $DB->get_fieldset_sql($sqlids, $params, 0, $previewlimit);
        $result['shown'] = count($previewids);
        $result['images'] = $collectimgs($previewids);
    }
} else if ($action === 'queue') {
    $batchsize = max(1, $batchsize);
    $total = $DB->count_records_sql($sqlcount, $params);

    // Optional cap so one click never floods the queue with thousands of tasks.
    $fetchtotal = $recordlimit > 0 ? $recordlimit : $total;
    $recordids = $DB->get_fieldset_sql($sqlids, $params, 0, $fetchtotal);
    $recordscovered = count($recordids);

    $queued = 0;
    $chunks = array_chunk($recordids, $batchsize);
    foreach ($chunks as $index => $chunk) {
        $task = new \local_mention\task\sync_external_images();
        $task->set_component('local_mention');
        $task->set_custom_data([
            'recordids' => $chunk,
            'taskindex' => $index + 1,
        ]);
        \core\task\manager::queue_adhoc_task($task);
        $queued++;
    }

    $result = [
        'action' => 'queue',
        'total' => $total,
        'covered' => $recordscovered,
        'queued' => $queued,
        'remaining' => max(0, $total - $recordscovered),
    ];
}

// Count already-queued backfill tasks for the warning note.
// get_adhoc_tasks() 会排除已 running 的任务（skiprunning=true），
// 通过 classname 精确匹配本插件的补扫任务类。
$queuedtasks = \core\task\manager::get_adhoc_tasks(
    'local_mention\task\sync_external_images',
    false,
    true  // skiprunning：不把正在运行的任务重复计入待处理数量
);
$pendingtasks = count($queuedtasks);

echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('sync_external_images', 'local_mention'));

if ($result !== null) {
    if ($result['action'] === 'preview') {
        if ($result['total'] > 0) {
            echo $OUTPUT->notification(
                get_string('sync_external_images_preview', 'local_mention', ['total' => $result['total']]),
                'notifywarning'
            );

            // 列出预览到的图片引用（如果并非所有候选条目都被预览，给出提示）。
            if ($result['shown'] < $result['total']) {
                echo html_writer::tag('p', get_string('sync_external_images_preview_shown', 'local_mention', [
                    'shown' => $result['shown'],
                    'total' => $result['total'],
                ]));
            }
            if (!empty($result['images'])) {
                $statustext = function (string $status): string {
                    if ($status === 'pluginfile') {
                        return get_string('sync_external_images_status_pluginfile', 'local_mention');
                    }
                    if ($status === 'site') {
                        return get_string('sync_external_images_status_site', 'local_mention');
                    }
                    if ($status === 'cdn') {
                        return get_string('sync_external_images_status_cdn', 'local_mention');
                    }
                    if ($status === 'other') {
                        return get_string('sync_external_images_status_other', 'local_mention');
                    }
                    return get_string('sync_external_images_status_external', 'local_mention');
                };

                // 分组：待本地化（external）在前并默认展开；跳过（pluginfile/site/cdn/other）在后并默认折叠。
                $tolocalize = [];
                $skipped = [];
                foreach ($result['images'] as $img) {
                    if ($img['status'] === 'external') {
                        $tolocalize[] = $img;
                    } else {
                        $skipped[] = $img;
                    }
                }

                $renderimggroup = function (array $images) use ($statustext): string {
                    $imgtable = new html_table();
                    $imgtable->attributes['class'] = 'generaltable mod_data';
                    $imgtable->head = [
                        get_string('sync_external_images_img_record', 'local_mention'),
                        get_string('sync_external_images_img_field', 'local_mention'),
                        get_string('sync_external_images_img_url', 'local_mention'),
                        get_string('sync_external_images_img_status', 'local_mention'),
                    ];
                    foreach ($images as $img) {
                        // 条目ID 单元格直接链接到该条目的独立视图：/mod/data/view.php?d=<dataid>&rid=<recordid>
                        $viewurl = new moodle_url('/mod/data/view.php', [
                            'd' => $img['dataid'],
                            'rid' => $img['recordid'],
                        ]);
                        $urllink = html_writer::link($img['url'], $img['url'], ['target' => '_blank', 'rel' => 'noopener']);
                        $urlcell = new html_table_cell($urllink);
                        // 图片地址列限制宽度并允许长链接换行，避免撑破表格。
                        $urlcell->style = 'min-width: 400px; max-width: 1200px; overflow-wrap: anywhere;';
                        $imgtable->data[] = [
                            html_writer::link($viewurl, $img['recordid'], ['target' => '_blank', 'rel' => 'noopener']),
                            $img['fieldname'],
                            $urlcell,
                            $statustext($img['status']),
                        ];
                    }
                    return html_writer::table($imgtable);
                };

                // 待本地化：默认展开。
                if (!empty($tolocalize)) {
                    echo html_writer::start_tag('details', ['open' => 'open']);
                    echo html_writer::tag('summary',
                        get_string('sync_external_images_group_tolocalize', 'local_mention', ['count' => count($tolocalize)]));
                    echo $renderimggroup($tolocalize);
                    echo html_writer::end_tag('details');
                }

                // 跳过：默认折叠。
                if (!empty($skipped)) {
                    echo html_writer::start_tag('details');
                    echo html_writer::tag('summary',
                        get_string('sync_external_images_group_skipped', 'local_mention', ['count' => count($skipped)]));
                    echo $renderimggroup($skipped);
                    echo html_writer::end_tag('details');
                }
            }
        } else {
            echo $OUTPUT->notification(
                get_string('sync_external_images_empty', 'local_mention'),
                'notifysuccess'
            );
        }
    } else {
        if ($result['total'] == 0) {
            echo $OUTPUT->notification(
                get_string('sync_external_images_empty', 'local_mention'),
                'notifysuccess'
            );
        } else {
            echo html_writer::start_div('alert alert-success');
            echo get_string('sync_external_images_queued', 'local_mention', (object)[
                'total' => $result['total'],
                'covered' => $result['covered'],
                'queued' => $result['queued'],
            ]);
            if ($result['remaining'] > 0) {
                echo html_writer::tag('div', get_string('sync_external_images_remaining', 'local_mention', [
                    'remaining' => $result['remaining'],
                ]));
            }
            echo html_writer::end_div();
        }
    }
    // 返回链接保留已填写的过滤参数，方便基于当前范围直接微调再查。
    $backurl = new moodle_url('/local/mention/sync_external_images.php');
    $backurl->params(array_filter([
        'sesskey' => sesskey(),
        'databaseid' => optional_param('databaseid', '', PARAM_RAW),
        'rid' => optional_param('rid', '', PARAM_RAW),
        'batchsize' => $batchsize,
        'recordlimit' => $recordlimit,
    ]));
    echo html_writer::link(
        $backurl,
        get_string('sync_external_images_back', 'local_mention'),
        ['class' => 'btn btn-primary']
    );
    echo $OUTPUT->footer();
    exit;
}

echo html_writer::tag('p', get_string('sync_external_images_desc', 'local_mention'));
if ($pendingtasks > 0) {
    echo $OUTPUT->notification(
        get_string('sync_external_images_pending', 'local_mention', ['count' => $pendingtasks]),
        'warning'
    );
}
echo $OUTPUT->notification(get_string('sync_external_images_page_note', 'local_mention'), 'info');

$helpitems = [
    get_string('sync_external_images_help_1', 'local_mention'),
    get_string('sync_external_images_help_2', 'local_mention'),
    get_string('sync_external_images_help_3', 'local_mention'),
    get_string('sync_external_images_help_4', 'local_mention'),
];
echo html_writer::start_div('card mb-3');
echo html_writer::start_div('card-body');
echo html_writer::tag('h5', get_string('sync_external_images_help_title', 'local_mention'));
echo html_writer::alist($helpitems);
echo html_writer::end_div();
echo html_writer::end_div();

$formattrs = ['method' => 'post', 'action' => $formurl->out(false)];
echo html_writer::start_tag('form', $formattrs);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);

$table = new html_table();
$table->attributes['class'] = 'generaltable';

$table->data = [
    [
        html_writer::label(get_string('sync_external_images_database', 'local_mention'), 'id-databaseid'),
        html_writer::empty_tag('input', [
            'type' => 'text',
            'name' => 'databaseid',
            'id' => 'id-databaseid',
            'value' => optional_param('databaseid', '', PARAM_RAW),
            'size' => 20,
        ]),
    ],
    [
        html_writer::label(get_string('sync_external_images_rid', 'local_mention'), 'id-rid'),
        html_writer::empty_tag('input', [
            'type' => 'text',
            'name' => 'rid',
            'id' => 'id-rid',
            'value' => optional_param('rid', '', PARAM_RAW),
            'size' => 20,
        ]),
    ],
    [
        html_writer::label(get_string('sync_external_images_batchsize', 'local_mention'), 'id-batchsize'),
        html_writer::empty_tag('input', [
            'type' => 'text',
            'name' => 'batchsize',
            'id' => 'id-batchsize',
            'value' => $batchsize,
            'size' => 8,
        ]),
    ],
    [
        html_writer::label(get_string('sync_external_images_recordlimit', 'local_mention'), 'id-recordlimit'),
        html_writer::empty_tag('input', [
            'type' => 'text',
            'name' => 'recordlimit',
            'id' => 'id-recordlimit',
            'value' => $recordlimit,
            'size' => 8,
        ]),
    ],
];
echo html_writer::table($table);

echo html_writer::start_div('form-buttons');
echo html_writer::empty_tag('input', ['type' => 'submit', 'name' => 'action', 'value' => 'preview',
    'class' => 'btn btn-secondary me-1']);
echo html_writer::empty_tag('input', ['type' => 'submit', 'name' => 'action', 'value' => 'queue',
    'class' => 'btn btn-primary']);
echo html_writer::end_div();

echo html_writer::end_tag('form');

echo $OUTPUT->footer();