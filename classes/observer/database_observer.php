<?php

namespace local_mention\observer;

defined('MOODLE_INTERNAL') || die();

/**
 * Database 活动模块事件观察者
 *
 * 监听 mod_data\event\record_created 和 record_updated 事件，
 * 实现两大功能：
 *
 * 一、审核通知
 *   当学生提交/更新待审核条目时，自动通知相关审核人员。
 *   核心流程（process_record_review）：
 *   1. 本地化条目中的外部图片（见功能二）
 *   2. 检查条目是否仍为待审核状态（approved=0）
 *   3. 解析审核人列表（resolve_reviewer_ids）
 *      - 根据条目的 channels 字段值，匹配用户自定义字段中的审核人配置
 *      - 匹配失败则使用系统管理员兜底
 *      - 若唯一匹配的审批人就是条目创建人（过滤自审后无其他人选），
 *        先回退到兜底审核人；兜底也为空时，仅自动内容审批活动回退给创建人本人
 *   4. 更新现有待发送记录（status=0）的审核人列表和内容
 *   5. 退休已发送/已取消的旧记录（seq 设为 -id）
 *   6. 如果没有活跃的 seq=1 记录，则创建新的初始通知
 *
 * 二、外部图片本地化
 *   条目保存时自动提取 textarea 字段 HTML 中的外部 <img> 图片 URL，
 *   下载到 Moodle 文件系统，替换为 @@PLUGINFILE@@ 本地引用。
 *   这样即使原始图片 URL 失效，条目中的图片也不会丢失。
 *   实现方法：localize_external_images()
 */
class database_observer {

    /**
     * 条目创建事件处理
     *
     * record_created 事件在 data_content 尚未写入（先于字段保存触发）时被抛出，
     * 此时若同步解析 channels 会读不到值。因此改为调度 adhoc task 延迟数秒执行，
     * 待字段落库后再解析审核人并发送通知。
     */
    public static function record_created(\mod_data\event\record_created $event): void {
        $task = new \local_mention\task\database_review_notification();
        $task->set_component('local_mention');
        $task->set_custom_data([
            'cmid' => $event->contextinstanceid,
            'recordid' => $event->objectid,
        ]);
        // 延迟 2 秒，确保 data_content 已写入。
        $task->set_next_run_time(time() + 2);
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * 条目更新事件处理
     *
     * record_updated 事件虽然在各字段（含 channels）落库之后才触发，无字段竞态；
     * 但 mod_data 在 edit.php 中先触发本事件、之后才执行 core_tag_tag::set_item_tags()
     * 写标签。若同步处理，读取到的 draft 等标签仍是保存前的旧值，导致
     * "去草稿保存后要再保存一次才被识别为已去草稿"的滞后。
     * 因此同样改为调度 adhoc task 延迟执行，待新标签落库后再判定草稿并自动审批。
     */
    public static function record_updated(\mod_data\event\record_updated $event): void {
        $task = new \local_mention\task\database_review_notification();
        $task->set_component('local_mention');
        $task->set_custom_data([
            'cmid' => $event->contextinstanceid,
            'recordid' => $event->objectid,
        ]);
        // 延迟 2 秒，确保 core_tag_tag::set_item_tags() 已完成标签写入。
        $task->set_next_run_time(time() + 2);
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * 统一处理条目审核通知（record_created / record_updated / adhoc task 共用）
     *
     * @param \stdClass $cm 课程模块记录
     * @param \stdClass $record data_records 记录
     * @param string $url 条目查看 URL
     */
    public static function process_record_review(\stdClass $cm, \stdClass $record, string $url): void {
        global $DB, $CFG;

        // 本地化条目中的外部图片（所有条目都处理，不限于待审核状态）
        self::localize_external_images($cm, $record);

        // 已审核的条目不再需要通知
        if ((int)$record->approved != 0) {
            return;
        }

        // 获取提交人姓名
        $submitter = $DB->get_record('user', ['id' => $record->userid]);
        $submittername = $submitter ? fullname($submitter) : get_string('user');

        // 获取 Database 活动名称（用于通知标题和内容）
        $data = $DB->get_record('data', ['id' => $cm->instance]);
        $dataname = $data ? $data->name : 'Database';

        // 敏感词检查：扫描条目所有 textarea 字段的 HTML 内容
        $matchedwords = self::check_sensitive_words($record, $data);
        $sensitivewarning = '';
        if (!empty($matchedwords)) {
            $sensitivewarning = get_string('sensitive_warning', 'local_mention', implode(', ', $matchedwords));
        }

        // 草稿检查：标签中含 "draft"（不区分大小写）的条目视为草稿。
        // 草稿仅是暂存状态，不应进入自动内容审批，需等去除草稿标签后再审批。
        $isdraft = false;
        $tags = \core_tag_tag::get_item_tags_array('mod_data', 'data_records', $record->id);
        foreach ($tags as $tagname) {
            if (stripos($tagname, 'draft') !== false) {
                $isdraft = true;
                break;
            }
        }

        // 自动内容审批检查
        // 如果该 Database 活动已配置自动内容审批，且条目内容无敏感词，且非草稿，则自动完成审核，跳过通知流程
        $autoapprovedatabases = get_config('local_mention', 'auto_approve_databases');
        if (!empty($autoapprovedatabases)) {
            $autoapproveids = explode(',', $autoapprovedatabases);
            $autoapproveids = array_map('trim', $autoapproveids);
            if (!empty($cm->instance) && in_array((string)$cm->instance, $autoapproveids, true) && empty($matchedwords) && !$isdraft) {
                require_once($CFG->dirroot . '/mod/data/locallib.php');
                data_approve_entry($record->id, true);

                // 退休该条目所有待发送的队列通知，避免队列处理器做无用功
                $DB->execute(
                    "UPDATE {local_mention_notify_queue}
                        SET seq = -id, status = 3, timemodified = ?
                      WHERE component = ? AND itemtype = ? AND itemid = ? AND status = 0",
                    [time(), 'mod_data', 'data_record', $record->id]
                );
                return;
            }
        }

        // 解析审核人列表
        // 注意：自动审批检查位于本步骤之前，审核人列表为空（例如唯一审批人
        // 是条目创建人时会被 resolve_reviewer_ids 过滤掉）不应阻断自动审批。
        $reviewerids = self::resolve_reviewer_ids($cm, $record);
        if (empty($reviewerids)) {
            return;
        }

        $context = \context_module::instance($cm->id);

        // 查找该条目所有待发送的通知记录（status=0）
        // 这些记录可能是初始通知（seq=1）或尚未发送的周期提醒（seq>=2）
        $pendingrecords = $DB->get_records('local_mention_notify_queue', [
            'component' => 'mod_data',
            'itemtype' => 'data_record',
            'itemid' => $record->id,
            'notiftype' => 'data_review',
            'status' => 0,
        ]);

        // 更新所有待发送记录的审核人列表和内容
        // 场景：用户修改了 channels 字段，导致审核人变更
        // 此时需要更新尚未发送的通知记录，确保发送给正确的审核人
        foreach ($pendingrecords as $pending) {
            $DB->update_record('local_mention_notify_queue', [
                'id' => $pending->id,
                'userto' => json_encode($reviewerids),
                'subject' => get_string('datareviewsubject', 'local_mention', [
                    'dataname' => $dataname,
                    'submitter' => $submittername,
                ]),
                'content' => get_string('datareviewcontent', 'local_mention', [
                    'dataname' => $dataname,
                    'submitter' => $submittername,
                    'url' => $url,
                ]) . $sensitivewarning,
                'timemodified' => time(),
            ]);
        }

        // 退休所有非待发送的活跃记录
        // 场景：条目被更新后，之前的通知记录可能已发送（status=1）或已取消（status=3）
        // 将它们的 seq 设为 -id，避免与新创建的 seq=1 记录产生唯一键冲突
        $DB->execute("UPDATE {local_mention_notify_queue} SET seq = -id WHERE component = ? AND itemtype = ? AND itemid = ? AND notiftype = ? AND seq >= 1 AND status != 0",
            ['mod_data', 'data_record', $record->id, 'data_review']);

        // 判断是否存在活跃的 seq=1 记录
        // 如果存在，说明初始通知已经在队列中（status=0），不需要重复创建
        // 如果不存在（已被退休或从未创建），则创建新的初始通知
        $hasactiveseq1 = false;
        foreach ($pendingrecords as $pending) {
            if ((int)$pending->seq === 1) {
                $hasactiveseq1 = true;
                break;
            }
        }

        // 没有活跃的 seq=1 记录，创建新的初始通知
        // 这会重置整个提醒周期（从 Day 0 重新计算）
        if (!$hasactiveseq1) {

            self::enqueue_notification([
                'component' => 'mod_data',
                'itemtype' => 'data_record',
                'itemid' => (int)$record->id,
                'contextid' => (int)$context->id,
                'courseid' => (int)$cm->course,
                'userfrom' => (int)$record->userid,
                'userto' => json_encode($reviewerids),
                'notiftype' => 'data_review',
                'seq' => 1,
                'subject' => get_string('datareviewsubject', 'local_mention', [
                    'dataname' => $dataname,
                    'submitter' => $submittername,
                ]),
                'content' => get_string('datareviewcontent', 'local_mention', [
                    'dataname' => $dataname,
                    'submitter' => $submittername,
                    'url' => $url,
                ]) . $sensitivewarning,
                'payload' => json_encode([
                    'cmid' => (int)$cm->instance,
                    'recordid' => (int)$record->id,
                    'submitter' => $submittername,
                    'dataname' => $dataname,
                    'url' => $url,
                ]),
                'scheduledtime' => time(),
            ]);
        }
    }

    /**
     * 本地化条目文本域中的外部图片
     *
     * 遍历条目中所有 textarea 类型字段的 HTML 内容，
     * 提取 <img> 标签中的外部图片 URL（排除本站域名），
     * 下载到 Moodle 文件系统，并替换为 @@PLUGINFILE@@ 本地引用。
     *
     * 这样即使原始图片 URL 失效，条目中的图片也不会丢失。
     *
     * @param \stdClass $cm 课程模块记录
     * @param \stdClass $record 条目记录
     */
    private static function localize_external_images(\stdClass $cm, \stdClass $record): void {
        global $DB, $CFG;

        // 获取本站域名，用于排除本站图片
        $sitehost = parse_url($CFG->wwwroot, PHP_URL_HOST);

        // 获取 CDN 域名白名单（每行一个域名）。属于这些域名的图片跳过本地化处理。
        $cdndomains = [];
        $cdnconfig = get_config('local_mention', 'cdn_domains');
        if (!empty($cdnconfig)) {
            foreach (preg_split('/\r\n|\r|\n/', $cdnconfig) as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $cdndomains[] = strtolower($line);
                }
            }
        }

        // 获取该 Database 活动中所有 textarea 类型的字段
        $fields = $DB->get_records('data_fields', [
            'dataid' => $cm->instance,
            'type' => 'textarea',
        ]);
        if (empty($fields)) {
            return;
        }

        $fieldids = array_keys($fields);

        // 获取该条目在这些字段上的所有内容
        [$insql, $inparams] = $DB->get_in_or_equal($fieldids, SQL_PARAMS_NAMED);
        $contents = $DB->get_records_select('data_content',
            "recordid = :recordid AND fieldid $insql",
            array_merge(['recordid' => $record->id], $inparams)
        );
        if (empty($contents)) {
            return;
        }

        $fs = get_file_storage();
        $context = \context_module::instance($cm->id);

        foreach ($contents as $content) {
            if (empty($content->content)) {
                continue;
            }

            $html = $content->content;
            $modified = false;

            // 提取所有 <img> 标签的 src 属性
            // 匹配模式：<img ... src="url" ...>
            if (!preg_match_all('/<img[^>]+src\s*=\s*["\']([^"\']+)["\'][^>]*>/i', $html, $matches)) {
                continue;
            }

            $urls = $matches[1];  // 所有 src 值
            $fulltags = $matches[0];  // 完整的 <img> 标签

            for ($i = 0; $i < count($urls); $i++) {
                // 保留原始 src 与完整标签（可能带反引号/引号等复制残留字符）
                $urlraw = $urls[$i];
                $fulltagraw = $fulltags[$i];
                // 清洗 URL 中的反引号/引号/空白字符，否则协议判断与 host 解析会失败，
                // 图片将无法被本地化。
                $url = trim($urlraw, "`\"' \t\n\r\0\x0B");
                // 同步清洗标签中的 URL，确保后续 str_replace 能匹配
                $fulltag = str_replace($urlraw, $url, $fulltagraw);

                // 跳过已经是 @@PLUGINFILE@@ 的本地引用
                if (strpos($url, '@@PLUGINFILE@@') !== false) {
                    continue;
                }

                // 跳过本站域名下的图片
                $urlhost = parse_url($url, PHP_URL_HOST);
                if ($urlhost && strcasecmp($urlhost, $sitehost) === 0) {
                    continue;
                }

                // 跳过属于 CDN 白名单域名的图片（不本地化，保留远程引用）
                if ($urlhost && in_array(strtolower($urlhost), $cdndomains)) {
                    continue;
                }

                // 跳过非 http/https 协议（data: URI 等）
                if (!preg_match('/^https?:\/\//i', $url)) {
                    continue;
                }

                // 提取文件名（从 URL 路径中获取，处理 query string）
                $urlpath = parse_url($url, PHP_URL_PATH);
                $originalname = $urlpath ? basename($urlpath) : 'image';
                // 确保文件名有合理的扩展名
                if (!preg_match('/\.(jpg|jpeg|png|gif|svg|webp|bmp|ico)$/i', $originalname)) {
                    $originalname .= '.jpg';
                }
                // 加 hash 前缀避免文件名冲突
                $filename = substr(md5($url), 0, 8) . '_' . $originalname;

                try {
                    $filerecord = [
                        'contextid' => $context->id,
                        'component' => 'mod_data',
                        'filearea' => 'content',
                        'itemid' => $content->id,
                        'filepath' => '/',
                        'filename' => $filename,
                    ];

                    $file = $fs->create_file_from_url((object)$filerecord, $url);

                    // 图片本地化（下载外部图片）不受总开关影响。
                    // --- 图片瘦身：复用 local_mention 的图片压缩配置 ---
                    // enableimagecompress 为总开关；关闭时不执行 resize，但仍完成图片本地化。
                    // imagemaxwidth：超过此宽度的图片按比例缩小（默认 1080）。
                    // imagequality：0–1 质量，换算为 GD 的 0–100（仅 JPEG/WebP 使用；PNG 为无损级别 9）。
                    if ($file && (bool)(get_config('local_mention', 'enableimagecompress') ?: 1)) {
                        $maxwidth = (int)(get_config('local_mention', 'imagemaxwidth') ?: 1080);
                        $gdquality = (int)round((float)(get_config('local_mention', 'imagequality') ?: 0.82) * 100);
                        $gdquality = max(1, min(100, $gdquality));
                        $imageinfo = $file->get_imageinfo();
                        if ($imageinfo && !empty($imageinfo['width']) && $imageinfo['width'] > $maxwidth) {
                            $mimetype = $imageinfo['mimetype'] ?? '';

                            // 跳过 SVG（矢量图，不适于像素缩放）
                            if ($mimetype === 'image/svg+xml') {
                                // 不执行 resize
                            } else {
                                // 跳过动画 GIF（缩放会丢失动画帧）
                                if ($mimetype !== 'image/gif' || !self::is_animated_gif($file->get_content())) {
                                    $newwidth = $maxwidth;
                                    $newheight = round($maxwidth * $imageinfo['height'] / $imageinfo['width']);

                                    $filecontent = $file->get_content();
                                    $src = @imagecreatefromstring($filecontent);

                                    if ($src) {
                                        $dst = imagescale($src, $newwidth, $newheight);

                                        if ($dst) {
                                            $tempdir = make_temp_directory('local_mention_resize');
                                            $tmppath = $tempdir . '/' . uniqid() . '_' . $filename;

                                            $saved = false;
                                            switch ($mimetype) {
                                                case 'image/jpeg':
                                                case 'image/pjpeg':
                                                    $saved = imagejpeg($dst, $tmppath, $gdquality);
                                                    break;
                                                case 'image/png':
                                                    $saved = imagepng($dst, $tmppath, 9);
                                                    break;
                                                case 'image/webp':
                                                    $saved = imagewebp($dst, $tmppath, $gdquality);
                                                    break;
                                                case 'image/gif':
                                                    $saved = imagegif($dst, $tmppath);
                                                    break;
                                                default:
                                                    // 未知格式回退为 JPEG
                                                    $saved = imagejpeg($dst, $tmppath, $gdquality);
                                                    break;
                                            }

                                            if ($saved) {
                                                $file->delete();
                                                $file = $fs->create_file_from_pathname(
                                                    (object)$filerecord, $tmppath
                                                );
                                            }

                                            @unlink($tmppath);
                                            imagedestroy($dst);
                                        }
                                        imagedestroy($src);
                                    }
                                }
                            }
                        }
                    }

                    // 替换 HTML 中的外部 URL 为 @@PLUGINFILE@@ 引用
                    // 注意：用原始标签 fulltagraw 作为匹配目标（可能含反引号残留），
                    // 替换后的 newtag 内部 URL 已是清洗后的 @@PLUGINFILE@@ 引用。
                    $newtag = str_replace($url, '@@PLUGINFILE@@/' . rawurlencode($filename), $fulltag);
                    $html = str_replace($fulltagraw, $newtag, $html);
                    $modified = true;
                } catch (\Exception $e) {
                    // 下载失败时保留原始 URL，不中断流程
                    debugging("local_mention: 下载外部图片失败: $url, 错误: " . $e->getMessage(), DEBUG_DEVELOPER);
                }
            }

            // 如果有修改，更新数据库
            if ($modified) {
                $DB->update_record('data_content', [
                    'id' => $content->id,
                    'content' => $html,
                ]);
            }
        }
    }

    /**
     * 检查条目内容中是否包含敏感词
     *
     * 读取插件配置中的敏感词列表（每行一个），
     * 遍历条目所有 textarea 字段的 HTML 内容，
     * 去除 HTML 标签后逐词匹配（不区分大小写）。
     *
     * @param \stdClass $record 条目记录
     * @param \stdClass $data Database 活动记录（需含 id）
     * @return array 命中的敏感词数组（无命中则返回空数组）
     */
    public static function check_sensitive_words(\stdClass $record, \stdClass $data): array {
        global $DB;

        // 读取敏感词配置
        $keywordconfig = get_config('local_mention', 'sensitive_keywords');
        if (empty($keywordconfig)) {
            return [];
        }

        // 按行分割，每行一个敏感词
        $keywords = preg_split('/[\r\n]+/', $keywordconfig);
        $keywords = array_values(array_filter(array_map('trim', $keywords)));
        if (empty($keywords)) {
            return [];
        }

        // 获取该 Database 活动中所有 textarea 类型的字段
        $fields = $DB->get_records('data_fields', [
            'dataid' => $data->id,
            'type' => 'textarea',
        ]);
        if (empty($fields)) {
            return [];
        }

        // 获取该条目在这些字段上的所有内容
        [$insql, $inparams] = $DB->get_in_or_equal(array_keys($fields), SQL_PARAMS_NAMED);
        $contents = $DB->get_records_select('data_content',
            "recordid = :recordid AND fieldid $insql",
            array_merge(['recordid' => $record->id], $inparams)
        );
        if (empty($contents)) {
            return [];
        }

        // 拼接所有字段的纯文本
        $fulltext = '';
        foreach ($contents as $content) {
            if (!empty($content->content)) {
                // 将 <br> 等换行标签转换为空格，再去除 HTML 标签
                $text = preg_replace('/<br\s*\/?>/i', "\n", $content->content);
                $text = strip_tags($text);
                $fulltext .= "\n" . $text;
            }
        }

        // 逐词匹配（不区分大小写）
        $matched = [];
        foreach ($keywords as $keyword) {
            if ($keyword !== '' && stripos($fulltext, $keyword) !== false) {
                $matched[] = $keyword;
            }
        }

        return $matched;
    }

    /**
     * 解析条目对应的审核人ID列表
     *
     * 匹配逻辑：
     * 1. 获取条目 channels 字段的值（格式："选项1##选项2##..."）
     *    - ## 是多选字段的分隔符
     * 2. 对每个选项进行标准化处理：
     *    - 统一斜杠为正斜杠（处理用户可能输入的反斜杠、全角斜杠）
     *    - 去除所有空格
     * 3. 查找用户自定义字段：[Database活动名称] + "审批"
     *    - 例如活动名称为"频道数据库"，则查找"频道数据库审批"字段
     * 4. 遍历所有用户的该自定义字段值
     *    - 按行分割（支持换行分隔的多值配置）
     *    - 与条目 channels 值进行精确匹配
     * 5. 过滤掉条目创建人（不通知自己）
     *    若过滤后为空（唯一匹配的审批人就是创建人本人）：
     *    - 先回退到兜底审核人（fallback_reviewers）
     *    - 兜底也为空时，仅自动内容审批活动回退给创建人本人；其余返回空
     *
     * @param \stdClass $cm 课程模块记录
     * @param \stdClass $record 条目记录
     * @return array 审核人ID数组
     */
    private static function resolve_reviewer_ids(\stdClass $cm, \stdClass $record): array {
        global $DB;

        $reviewerids = [];

        // 获取 Database 活动信息
        $data = $DB->get_record('data', ['id' => $cm->instance]);
        if (!$data) {
            return self::get_fallback_reviewers();
        }

        // 查找 channels 字段（用于存储审核人分组的多选字段）
        $channelsfield = $DB->get_record_sql(
            "SELECT * FROM {data_fields} WHERE dataid = :dataid AND " . $DB->sql_compare_text('description') . " = :channels",
            ['dataid' => $cm->instance, 'channels' => 'channels']
        );
        if (!$channelsfield) {
            return self::get_fallback_reviewers();
        }

        // 获取条目的 channels 字段值
        $channelsvalue = $DB->get_field('data_content', 'content', [
            'recordid' => $record->id,
            'fieldid' => $channelsfield->id,
        ]);
        if (empty($channelsvalue)) {
            return self::get_fallback_reviewers();
        }

        // 解析 channels 值：按 ## 分割为数组
        // 例如："传灯##慈善中心" → ["传灯", "慈善中心"]
        $channelitems = array_values(array_filter(array_map('trim', preg_split('/##/', $channelsvalue))));

        // 标准化回调函数：统一斜杠、去除空格
        $normalizecb = function($v) {
            $v = str_replace(['\\', '／', '＼'], '/', $v);
            $v = preg_replace('/\s+/', '', $v);
            return $v;
        };
        $channelitems = array_values(array_map($normalizecb, $channelitems));
        if (empty($channelitems)) {
            return self::get_fallback_reviewers();
        }

        // 构建用户自定义字段名称：[活动名称] + "审批"
        // 例如：频道数据库审批
        $fieldname = $data->name . '审批';

        // 查找该自定义字段
        $userfield = $DB->get_record_sql(
            "SELECT * FROM {user_info_field} WHERE " . $DB->sql_compare_text('name', 255) . " = :name",
            ['name' => $fieldname]
        );
        if (!$userfield) {
            return self::get_fallback_reviewers();
        }

        // 获取所有用户在该字段上的配置数据
        $userdatas = $DB->get_records('user_info_data', ['fieldid' => $userfield->id]);
        foreach ($userdatas as $userdata) {
            $rawdata = $userdata->data;

            // 如果是 HTML 格式（dataformat=1），需要转换为纯文本
            if ((int)$userdata->dataformat === 1) {
                // 将 <br> 和块级标签转换为换行符
                $rawdata = preg_replace('/<br\s*\/?>/i', "\n", $rawdata);
                $rawdata = preg_replace('/<\/(p|div|li|h[1-6]|tr)>/i', "\n", $rawdata);
                // 移除所有 HTML 标签
                $rawdata = strip_tags($rawdata);
            }

            // 按行分割用户配置（每行一个分组路径）
            $lines = array_filter(array_map('trim', preg_split('/\r?\n/', $rawdata)));
            $normalizedlines = array_values(array_map($normalizecb, $lines));

            // 精确匹配：用户配置的行值与条目的 channels 值有交集
            $matched = array_intersect($channelitems, $normalizedlines);
            if (!empty($matched)) {
                $reviewerids[] = (int)$userdata->userid;
            }
        }

        // 去重、过滤无效ID
        $reviewerids = array_values(array_unique(array_filter($reviewerids)));
        if (empty($reviewerids)) {
            return self::get_fallback_reviewers();
        }

        // 优先过滤掉条目创建人（不通知自己、不允许自审）
        $nonauthors = array_values(array_filter($reviewerids, function($id) use ($record) {
            return $id != $record->userid;
        }));
        if (!empty($nonauthors)) {
            return $nonauthors;
        }

        // 唯一匹配的审批人就是条目创建人本人：
        // 1. 先回退到兜底审核人（fallback_reviewers），优先交由独立的审核人处理
        $fallback = self::get_fallback_reviewers();
        if (!empty($fallback)) {
            return $fallback;
        }

        // 2. 兜底审核人也为空时，仅当该 Database 活动配置了自动内容审批
        //    （auto_approve_databases）才回退给创建人本人，避免"唯一审批人=创建人"
        //    的条目成为无人知晓的审核黑洞；非自动审批活动保持原行为（不通知、不自审）。
        $autoapprovedatabases = get_config('local_mention', 'auto_approve_databases');
        if (!empty($autoapprovedatabases)) {
            $autoapproveids = array_map('trim', explode(',', $autoapprovedatabases));
            if (in_array((string)$cm->instance, $autoapproveids, true)) {
                return $reviewerids;
            }
        }

        return [];
    }

    /**
     * 获取兜底审核人列表
     *
     * 从配置（fallback_reviewers）读取指定接收人，支持换行/逗号/分号/空格分隔，
     * 每项可为用户ID或用户名。
     *
     * 未配置兜底接收人时返回空数组，调用方因此不会发送通知。
     *
     * @return array 兜底接收人ID数组（可能为空）
     */
    private static function get_fallback_reviewers(): array {
        global $DB;

        $reviewerids = [];

        // No fallback reviewers configured: return empty so no notification is sent.
        $config = get_config('local_mention', 'fallback_reviewers');
        if (empty($config)) {
            return $reviewerids;
        }

        // Accept newline, comma, Chinese comma, semicolon, Chinese semicolon or space as separators.
        $items = preg_split('/[,，;；\s]+/u', (string)$config);
        foreach ($items as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            // Numeric value is treated as a user id, otherwise as a username.
            if (is_numeric($item)) {
                $user = $DB->get_record('user', ['id' => (int)$item]);
            } else {
                $user = $DB->get_record('user', ['username' => $item]);
            }
            if ($user) {
                $reviewerids[] = (int)$user->id;
            }
        }

        return array_values(array_unique(array_filter($reviewerids)));
    }

    /**
     * 判断当前用户是否为某条目的审核人
     *
     * 复用条目审核人的解析规则（resolve_reviewer_ids + get_fallback_reviewers），
     * 用于 mod/data 单视图/列表视图的审批权限控制：仅当当前用户是该条目的
     * 审核人（或被配置为兜底审核人），或虽然是创建人但在自动内容审批活动中
     * 回退为其本人审核。
     *
     * 与发送通知时的一致性：resolve_reviewer_ids 默认不返回条目创建人，
     * 仅当该条目除创建人外没有其他审核人、兜底审核人也为空、且活动配置了
     * 自动内容审批（auto_approve_databases）时，才回退返回创建人本人。
     *
     * @param \stdClass $cm    课程模块记录
     * @param \stdClass $record 条目记录
     * @return bool 当前用户是否有权审批该条目
     */
    public static function is_reviewer_for_record(\stdClass $cm, \stdClass $record): bool {
        global $USER;

        // 网站管理员（site admin，$CFG->siteadmins）始终拥有审批权。
        if (is_siteadmin()) {
            return true;
        }

        // 方案 A：在系统上下文授予了"管理员/经理"角色的用户同样放行。
        // 注意：标准 Manager 角色并不拥有 moodle/site:config（那是 Admin 专属），
        // 因此这里额外检查 Manager 在系统上下文的标志能力 moodle/course:update。
        $systemcontext = \context_system::instance();
        if (has_capability('moodle/site:config', $systemcontext)
                || has_capability('moodle/course:update', $systemcontext)) {
            return true;
        }

        // 方案二：resolve_reviewer_ids 内部已内聚兜底逻辑——
        // 过滤创建人后无其他审批人时，先回退到兜底审核人（fallback_reviewers）；
        // 兜底也为空时，仅自动内容审批活动回退返回创建人本人，其余返回空。
        $reviewers = self::resolve_reviewer_ids($cm, $record);

        return in_array((int)$USER->id, array_map('intval', $reviewers), true);
    }

    /**
     * 将通知记录加入队列
     *
     * 在插入前检查是否已存在相同的待发送记录
     * （防止并发事件导致的重复插入）
     *
     * @param array $data 通知记录数据
     */
    private static function enqueue_notification(array $data): void {
        global $DB;

        $data['timecreated'] = time();
        $data['timemodified'] = time();

        // 检查是否已存在相同的待发送记录
        // 唯一键：(component, itemtype, itemid, notiftype, seq, status)
        $existing = $DB->get_record('local_mention_notify_queue', [
            'component' => $data['component'],
            'itemtype' => $data['itemtype'],
            'itemid' => $data['itemid'],
            'notiftype' => $data['notiftype'],
            'seq' => $data['seq'],
            'status' => 0,
        ]);

        if ($existing) {
            return;
        }

        try {
            $DB->insert_record('local_mention_notify_queue', $data);
        } catch (\dml_write_exception $e) {
            // 唯一键冲突：并发场景下已被其他请求插入，安全跳过
            if (strpos($e->getMessage(), 'uniq_pending') !== false) {
                return;
            }
            throw $e;
        }
    }

    /**
     * 检测 GIF 是否为动画（多帧）。
     *
     * 通过读取 Graphic Control Extension (GCE) 标记的数量来判断：
     * 动画 GIF 至少包含 2 个 GCE 块（每个帧对应一个）。
     *
     * @param string $content GIF 文件的二进制内容
     * @return bool
     */
    private static function is_animated_gif(string $content): bool {
        // 非 GIF 或头部异常，直接返回 false
        if (substr($content, 0, 6) !== 'GIF87a' && substr($content, 0, 6) !== 'GIF89a') {
            return false;
        }

        // 计算 Graphic Control Extension 块的数量
        // 每个块以 0x21 0xF9 开头
        $count = substr_count($content, "\x21\xF9");
        return $count > 1;
    }
}