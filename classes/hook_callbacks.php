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

namespace local_mention;

use core\hook\output\before_footer_html_generation;
use core\hook\output\before_standard_head_html_generation;
use core\hook\output\after_standard_main_region_html_generation;

/**
 * Hook callbacks for local_mention.
 *
 * @package    local_mention
 * @copyright  2026 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {

    /**
     * Callback for before_footer_html_generation hook.
     *
     * Loads the data_tag_filter AMD module on Database activity add/edit entry pages
     * to filter tag options based on the user's mod/data:approve capability.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $PAGE, $USER;

        // Respect the admin setting.
        $enable = get_config('local_mention', 'enabletagfilter');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        // Only process module contexts.
        if ($PAGE->context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        // Ensure we have a course module.
        if (!$PAGE->cm) {
            return;
        }

        // Only apply to Database activity (mod_data).
        if ($PAGE->cm->modname !== 'data') {
            return;
        }

        // Determine if the user has approve capability using context-based permission check.
        // This is the authoritative check - no role ID, role name, or DOM guessing.
        $canapprove = has_capability('mod/data:approve', $PAGE->context);

        // Load the AMD module with the capability flag.
        $PAGE->requires->js_call_amd('local_mention/data_tag_filter', 'init', [$canapprove]);
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * Replaces the rating aggregate label on Database activity record view pages.
     * Changes "Average of ratings"/"平均分" to "Rating"/"评分" without modifying core.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_rating_label(before_footer_html_generation $hook): void {
        global $PAGE;

        // Respect the admin setting.
        $enable = get_config('local_mention', 'enableratinglabel');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        // Only process module contexts.
        if ($PAGE->context->contextlevel !== CONTEXT_MODULE) {
            return;
        }

        // Ensure we have a course module.
        if (!$PAGE->cm) {
            return;
        }

        // Only apply to Database activity (mod_data).
        if ($PAGE->cm->modname !== 'data') {
            return;
        }

        // Determine the desired label text based on current language.
        // Chinese variants (zh_cn, zh_tw, etc.) use the Chinese label, others use the English label.
        $lang = current_language();
        if (strpos($lang, 'zh') === 0) {
            $labeltext = trim((string)(get_config('local_mention', 'ratingchineselabel') ?: '我来评分：'));
        } else {
            $labeltext = trim((string)(get_config('local_mention', 'ratingenglishlabel') ?: 'Rating:'));
        }

        // Load the AMD module with the replacement text.
        $PAGE->requires->js_call_amd('local_mention/rating_label', 'init', [$labeltext]);
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * Defaults the TinyMCE image dialog's "decorative" checkbox to checked,
     * so users don't have to fill in alt text when inserting images.
     * Loaded on all pages — the MutationObserver is passive when no dialog exists.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_tiny_image_decorative(
        before_footer_html_generation $hook
    ): void {
        global $PAGE;

        // Respect the admin setting.
        $enable = get_config('local_mention', 'enabledecorative');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        $PAGE->requires->js_call_amd('local_mention/tiny_image_decorative', 'init');
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * Loads the TinyMCE image compression AMD module on all pages that
     * include a TinyMCE editor. The module intercepts image uploads,
     * drag-and-drop, and paste at the browser level, compressing
     * JPEG/PNG/WebP images before they reach the Moodle draft area.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_tiny_image_compress(
        before_footer_html_generation $hook
    ): void {
        global $PAGE;

        // Respect the admin setting.
        $enable = get_config('local_mention', 'enableimagecompress');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        $maxWidth = (int)(get_config('local_mention', 'imagemaxwidth') ?: 1080);
        $quality  = (float)(get_config('local_mention', 'imagequality') ?: 0.82);

        $PAGE->requires->js_call_amd(
            'local_mention/tiny_image_compress',
            'init',
            [$maxWidth, $quality]
        );
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * Controls the display of the first course section whose name matches the
     * configured value (default: 愿心加油站). The selected section can be either
     * collapsed (remembered per user) or hidden entirely, without changing core.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_section_display(before_footer_html_generation $hook): void {
        global $PAGE;

        // Respect the admin setting.
        $enable = get_config('local_mention', 'enablesectiondisplay');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        // Only course pages on the standard course view layout.
        if (!$PAGE->course || $PAGE->course->id <= 0 || $PAGE->course->id == SITEID) {
            return;
        }
        if (strpos($PAGE->pagetype, 'course-view-') !== 0) {
            return;
        }

        $mode       = (string)(get_config('local_mention', 'sectiondisplaymode') ?: 'fold');
        $sectionname = trim((string)(get_config('local_mention', 'sectiondisplayname') ?: '愿心加油站'));
        if ($sectionname === '') {
            return;
        }

        $PAGE->requires->js_call_amd(
            'local_mention/course_section_display',
            'init',
            [$mode, $sectionname]
        );
    }

    /**
     * Callback for before_standard_head_html_generation hook.
     *
     * Hides the tool_courserating rating widget on courses that contain a
     * Database activity (mod_data). This prevents the course rating block
     * from appearing when the course uses Database for its own rating system.
     *
     * @param before_standard_head_html_generation $hook The hook instance.
     */
    public static function before_standard_head_html_generation(
        before_standard_head_html_generation $hook
    ): void {
        global $PAGE;

        // Respect the admin setting.
        $enable = get_config('local_mention', 'enablehiderating');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        // Must have a course context (not module, not system).
        if (!$PAGE->course || $PAGE->course->id <= 0) {
            return;
        }

        // Skip the site front page.
        if ($PAGE->course->id == SITEID) {
            return;
        }

        // Use cached course module info to efficiently check for Database activities.
        // get_fast_modinfo() uses the module cache, so this is not a DB query.
        $modinfo = get_fast_modinfo($PAGE->course->id);
        $datainstances = $modinfo->get_instances_of('data');

        // Only hide the course rating widget when the course has exactly one
        // Database activity. This covers the typical "use Database as a rating
        // tool" scenario while keeping the widget visible on courses with
        // multiple activities or zero data instances.
        if (count($datainstances) === 1) {
            // Hide the course rating widget via CSS injected in <head>.
            // This runs before the widget is rendered, so no FOUC/flash.
            $hook->add_html(
                '<style>.tool_courserating-widget { display: none !important; }</style>'
            );
        }
    }

    /**
     * Callback for before_standard_head_html_generation hook.
     *
     * Loads the entry_view AMD module on native Database activity single-record
     * view pages (/mod/data/view.php?rid=X). The module logs a view against the
     * aggregated counter table so browsing across all entry points is counted.
     *
     * @param before_standard_head_html_generation $hook The hook instance.
     */
    public static function before_standard_head_html_generation_entry_view(
        before_standard_head_html_generation $hook
    ): void {
        global $PAGE, $DB;

        // Respect the admin setting.
        $enable = get_config('local_mention', 'enablerecordview');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        // Only operate on the native Database activity view page.
        if (strpos($PAGE->url->out(), '/mod/data/view.php') === false) {
            return;
        }

        // A single-record view always carries a rid parameter.
        $rid = optional_param('rid', 0, PARAM_INT);
        if ($rid <= 0) {
            return;
        }

        // Keep the record info columns (user/added, last edited, actions) on a
        // single row on small screens (<768px). The default template stacks the
        // "actions" column below once the middle column is widened, so we switch
        // the flex container to nowrap and let the time-info column take up the
        // remaining space. This overrides the core Bootstrap grid via CSS only.
        $hook->add_html(
            '<style>
                @media (max-width: 767.98px) {
                    #data-singleview-content .row.h-100 {
                        flex-wrap: nowrap !important;
                    }
                    #data-singleview-content .row.h-100 > .col-auto,
                    #data-singleview-content .row.h-100 > .col-3,
                    #data-singleview-content .row.h-100 > .col-4.col-md-3.ms-auto {
                        flex: 0 1 auto !important;
                        max-width: none !important;
                        min-width: 0 !important;
                    }
                    #data-singleview-content .row.h-100 > .col-4.col-md-6.text-end.align-self-center.data-timeinfo {
                        flex: 1 1 55% !important;
                        max-width: none !important;
                        min-width: 0 !important;
                        white-space: nowrap !important;
                        text-align: right !important;
                        justify-content: flex-end !important;
                    }
                }
            </style>'
        );

        // Register the view asynchronously.
        $PAGE->requires->js_call_amd('local_mention/entry_view', 'init', [$rid]);

        // Show the aggregated view counter on the single-record view.
        $enabledisplay = get_config('local_mention', 'enablerecordviewdisplay');
        if ($enabledisplay === false || (bool)$enabledisplay === true) {
            $count = 0;
            $total = $DB->get_record_sql(
                "SELECT SUM(viewcount + seedcount) AS total
                   FROM {local_mention_entry_views}
                  WHERE recordid = ?",
                [$rid]
            );
            if ($total) {
                $count = (int)$total->total;
            }

            if ($count > 0) {
                $label = get_string('viewcount', 'local_mention', $count);
                $target = get_config('local_mention', 'entryviewcounttarget');
                $PAGE->requires->js_call_amd('local_mention/entry_view_count', 'init', [$label, $target]);
            }
        }

        // Re-format the ##timeadded## / ##timemodified## labels on the
        // single-record view using the configured date format (no core change).
        $dateformat = (string)get_config('local_mention', 'entryviewdateformat');
        if ($dateformat !== '') {
            $record = $DB->get_record('data_records', ['id' => $rid], 'id,timecreated,timemodified');
            if ($record) {
                // Build a list of {title, text} pairs. The title attribute
                // keeps the original full date/time produced by userdate(),
                // which acts as a stable match anchor in the DOM, while "text"
                // is the target formatted label we want to display.
                $items = [];
                $timecreated = (int)$record->timecreated;
                $timemodified = !empty($record->timemodified) ? (int)$record->timemodified : 0;

                if ($timecreated > 0) {
                    $items[] = [
                        'title' => userdate($timecreated),
                        'text' => userdate($timecreated, $dateformat),
                    ];
                }
                if ($timemodified > 0) {
                    $items[] = [
                        'title' => userdate($timemodified),
                        'text' => userdate($timemodified, $dateformat),
                    ];
                }

                if (!empty($items)) {
                    $PAGE->requires->js_call_amd('local_mention/entry_dateformat', 'init', [$items]);
                }
            }
        }
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * On the Database activity entry-edit page (/mod/data/edit.php), when the
     * current user is editing an existing record and is neither the record
     * author nor a site admin (i.e. an "expert"), the fields that are not in the
     * configured editable list are disabled (read-only). Fields are matched by
     * the title attribute of their wrapper <div>.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_expert_editable(
        before_footer_html_generation $hook
    ): void {
        global $PAGE, $DB, $USER;

        // Only operate on the Database activity edit page.
        if (strpos($PAGE->url->out(), '/mod/data/edit.php') === false) {
            return;
        }

        // A record edit always carries a rid parameter. New-entry pages (no rid)
        // are not affected.
        $rid = optional_param('rid', 0, PARAM_INT);
        if ($rid <= 0) {
            return;
        }

        // Retrieve the record author to decide whether the current user is an
        // "expert" (neither the author nor a site admin).
        $authorid = $DB->get_field('data_records', 'userid', ['id' => $rid]);
        if ($authorid === false) {
            return;
        }

        // Site admins, site-level managers and the record author keep full
        // editing rights. "Manager" here means a site-level management account
        // (shortname "manager" normally carries moodle/course:update at the
        // system context), which we detect via that capability.
        $systemadmin = is_siteadmin()
            || has_capability('moodle/site:config', \context_system::instance())
            || has_capability('moodle/course:update', \context_system::instance());
        if ($systemadmin || (int)$authorid === (int)$USER->id) {
            return;
        }

        // Build the list of fields the expert is allowed to edit from the
        // configured multiselect. Empty selection means the expert cannot edit
        // any field.
        $allowed = get_config('local_mention', 'expert_editable_fields');
        if ($allowed === false || $allowed === '') {
            $allowed = [];
        } else {
            $allowed = array_values(array_filter(array_map('trim', explode(',', (string)$allowed))));
        }
        $allowed = array_values(array_filter($allowed, function($v) {
            return in_array($v, ['subject', 'description', 'cover_page', 'share_file', 'channels', 'code'], true);
        }));

        // Even with an empty allow-list we still want to disable all fields, so
        // always load the module with the current allow-list.
        $PAGE->requires->js_call_amd('local_mention/expert_field_lock', 'init', [$allowed]);
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * On Database activity record view pages, hide the approve/disapprove menu
     * items for records the current user is not assigned as the reviewer of.
     * The reviewer/approver resolution is done by the local_mention plugin; this
     * only hides the menu entries client-side so no core templates are touched.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_approval_menu_filter(
        before_footer_html_generation $hook
    ): void {
        global $DB, $PAGE, $USER;

        // Only operate on the native Database activity view page.
        if (strpos($PAGE->url->out(), '/mod/data/view.php') === false) {
            return;
        }

        // Only process module contexts for the Database activity.
        if (!$PAGE->cm || $PAGE->cm->modname !== 'data') {
            return;
        }

        // The reject action is only relevant when the approval filter is
        // enabled and the user holds the approve capability. Reuse the same
        // gate as the core template to avoid injecting the filter where there
        // is nothing to filter.
        $approvalfilter = get_config('local_mention', 'enableapprovalfilter');
        $canapprove = (bool)$approvalfilter && has_capability('mod/data:approve', $PAGE->context);

        // Review-only mode: when enabled, for Database activities that are NOT
        // listed in "auto_approve_databases", hide the "Edit/Delete" items in
        // the record action menus for everyone except system administrators and
        // the record authors themselves. This must work regardless of the
        // approve capability (the affected users are typically the record
        // authors, who usually lack it).
        $hideeditdelete = false;
        $ownrecordids = [];
        $reviewonly = get_config('local_mention', 'enablereviewonly');
        if ((bool)$reviewonly) {
            $autolist = get_config('local_mention', 'auto_approve_databases');
            $inauto = false;
            foreach (explode(',', (string)$autolist) as $id) {
                if ((int)$id === (int)$PAGE->cm->instance) {
                    $inauto = true;
                    break;
                }
            }
            if (!$inauto) {
                $systemctx = \context_system::instance();
                $systemadmin = is_siteadmin()
                    || has_capability('moodle/site:config', $systemctx)
                    || has_capability('moodle/course:update', $systemctx);
                if (!$systemadmin) {
                    $hideeditdelete = true;
                    // Collect the records this user created in the current
                    // Database activity so the client can keep the
                    // "Edit/Delete" items on their own entries.
                    $ownrecordids = $DB->get_fieldset_sql(
                        'SELECT id FROM {data_records} WHERE dataid = :dataid AND userid = :userid',
                        ['dataid' => (int)$PAGE->cm->instance, 'userid' => (int)$USER->id]
                    );
                    $ownrecordids = array_map('intval', $ownrecordids);
                }
            }
        }

        // Nothing to do for this user (no reject items and nothing to hide).
        if (!$canapprove && !$hideeditdelete) {
            return;
        }

        // Both the list view and the single-record view render ##actionsmenu##
        // containers, so no further per-view gate is required. Pass the flags
        // so the client short-circuits when nothing is rendered.
        $PAGE->requires->js_call_amd(
            'local_mention/approval_menu_filter',
            'init',
            [$canapprove, $hideeditdelete, $ownrecordids]
        );
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * Adds a "Save draft" button to the Database activity add/edit sticky
     * footer. Clicking it saves the current entry while ensuring the
     * "草稿(DRAFT)" tag is included; clicking "Save" acts as a publish and
     * removes the draft tag. This keeps the "draft skips auto-approval"
     * background logic consistent with what the user intends to do.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_draft_save(before_footer_html_generation $hook): void {
        global $PAGE;

        // Only operate on the native Database activity add/edit page.
        if (strpos($PAGE->url->out(), '/mod/data/edit.php') === false) {
            return;
        }

        // Only process module contexts for the Database activity.
        if (!$PAGE->cm || $PAGE->cm->modname !== 'data') {
            return;
        }

        // The "Save draft" button is shown whenever the native sticky-footer
        // toolbar is rendered. If that toolbar (and its "Save" button) exists
        // the user is able to edit this entry here, so draft saving is always
        // meaningful. No extra permission filter is needed.
        $savelabel = get_string('savedraft', 'local_mention');
        $publishlabel = get_string('publish', 'local_mention');

        // Pin/prime checkboxes are rendered only for "entry managers": system
        // administrators (global scope) or anyone holding the
        // mod/data:manageentries capability in this activity (channel scope).
        $pinprime = null;
        $systemctx = \context_system::instance();
        $isglobal = is_siteadmin()
            || has_capability('moodle/site:config', $systemctx)
            || has_capability('moodle/course:update', $systemctx);
        $ismanager = $isglobal || has_capability('mod/data:manageentries', $PAGE->context);
        if ($ismanager) {
            $scope = $isglobal ? 'global' : 'channel';
            $pinprime = [
                'scope' => $scope,
                'labels' => [
                    'pin' => get_string('pinlabel_' . $scope, 'local_mention'),
                    'prime' => get_string('primelabel_' . $scope, 'local_mention'),
                ],
                'tags' => [
                    'pin' => get_string('pintag_' . $scope, 'local_mention'),
                    'prime' => get_string('primetag_' . $scope, 'local_mention'),
                ],
            ];
        }

        $PAGE->requires->js_call_amd(
            'local_mention/data_draft_save',
            'init',
            [$savelabel, $publishlabel, $pinprime]
        );
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * Limits how many options can be selected in Database "multi-select menu"
     * (multimenu) fields on the native add/edit page, based on the
     * "field description:max" rules configured in the plugin settings. The
     * enforcement is client-side only (the select's "change" event trims
     * over-limit selections), so no Database core file needs to change.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_multimenu_limit(
        before_footer_html_generation $hook
    ): void {
        global $PAGE;

        // Respect the admin switch.
        $enable = get_config('local_mention', 'enablemm_limit');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        // Site administrators and users with site-level config capabilities are
        // exempt: they manage entries in bulk and must not be constrained by the
        // front-end multi-select limit.
        if (is_siteadmin() || has_capability('moodle/site:config', \context_system::instance())) {
            return;
        }

        // Only operate on the native Database activity add/edit page.
        if (strpos($PAGE->url->out(), '/mod/data/edit.php') === false) {
            return;
        }

        // Only process module contexts for the Database activity.
        if (!$PAGE->cm || $PAGE->cm->modname !== 'data') {
            return;
        }

        // Parse the rules: one "description:max" pair per line, e.g.
        // "channels:3" means the field whose description is "channels" can
        // have at most 3 selected options.
        $raw = (string)(get_config('local_mention', 'mm_limit_rules') ?? '');
        $rules = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $bits = explode(':', $line, 2);
            if (count($bits) !== 2) {
                continue;
            }
            $desc = trim($bits[0]);
            $max = (int)trim($bits[1]);
            if ($desc === '' || $max < 1) {
                continue;
            }
            $rules[] = [$desc, $max];
        }

        if (empty($rules)) {
            return;
        }

        $hint = get_string('multimenu_limit_hint', 'local_mention');
        $PAGE->requires->js_call_amd(
            'local_mention/multimenu_limit',
            'init',
            [$rules, $hint]
        );
    }

    /**
     * Callback for the before_http_headers output hook.
     *
     * When a non-admin user with category management capabilities opens
     * /course/management.php without explicitly specifying a categoryid, core
     * defaults to the first top-level child category. If that user only holds
     * a management role on a sub-category, redirect them straight into the
     * first category they can actually manage (equivalent to appending
     * ?categoryid=X to the URL).
     *
     * This runs before any HTTP headers are sent, so the redirect is safe.
     *
     * @param \core\hook\output\before_http_headers $hook The hook instance.
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        global $CFG, $USER, $PAGE;

        // Respect the admin setting.
        $enable = get_config('local_mention', 'enablecategorydefault');
        if ($enable === false || (bool)$enable === false) {
            return;
        }

        // Safari/legacy contexts skipped; only operate on the course management page.
        if ($PAGE === null || strpos($PAGE->url->out(), '/course/management.php') === false) {
            return;
        }

        // Only when landing without an explicit category selection.
        $categoryid = optional_param('categoryid', null, PARAM_INT);
        $courseid = optional_param('courseid', null, PARAM_INT);
        if ($categoryid !== null || $courseid !== null) {
            return;
        }

        // Never redirect the site admin or guests.
        if (is_siteadmin() || isguestuser() || !isloggedin()) {
            return;
        }

        require_once($CFG->dirroot . '/course/lib.php');

        // Two-level priority lookup for the default landing category:
        //  1. Categories where the user holds a category management role
        //     (moodle/category:manage).
        //  2. Otherwise, categories where the user holds a course creator role
        //     (moodle/course:create, e.g. the stock "Course creator" role or any
        //     role derived from that archetype), which allows course creation.
        //
        // Note: make_categories_list() uses has_all_capabilities(), so a single
        // call with both capabilities requires the user to have BOTH. They are
        // therefore queried separately to honour the "any of" semantics.
        $candidates = [];
        $manageable = \core_course_category::make_categories_list(['moodle/category:manage']);
        if (!empty($manageable)) {
            $candidates = array_keys($manageable);
        } else {
            $creatable = \core_course_category::make_categories_list(['moodle/course:create']);
            $candidates = array_keys($creatable);
        }
        if (empty($candidates)) {
            return;
        }

        $targetid = (int) reset($candidates);

        // Determine the category core would default to (first top-level child).
        $topchildren = \core_course_category::top()->get_children();
        if (empty($topchildren)) {
            return;
        }
        $defaultcategory = reset($topchildren);
        $defaultid = (int) $defaultcategory->id;

        // No redirect needed when the first manageable category already equals
        // the default landing category.
        if ($targetid === $defaultid) {
            return;
        }

        redirect(
            new \moodle_url('/course/management.php', ['categoryid' => $targetid])
        );
    }

    /**
     * Callback for before_standard_head_html_generation hook.
     *
     * If the "hide page elements" feature is enabled, injects a <style> tag
     * into <head> that hides the CSS selectors matching the current user's
     * role. Because the CSS is applied before the body is first rendered,
     * the hidden elements never flash on page load.
     *
     * @param before_standard_head_html_generation $hook The hook instance.
     */
    public static function before_standard_head_html_generation_element_hider(
        before_standard_head_html_generation $hook
    ): void {
        // Respect the admin setting.
        $enable = get_config('local_mention', 'enableelementhider');
        if (empty($enable)) {
            return;
        }

        $css = \local_mention\local\element_hider::get_matching_css();
        if ($css === '') {
            return;
        }

        $hook->add_html('<style>' . $css . '</style>');
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * If enabled, computes the CSS selectors matching the current user's role
     * (per the element_hider rules) and asks the element_hider AMD module to
     * hide them.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_element_hider(
        before_footer_html_generation $hook
    ): void {
        // Legacy implementation kept for the footer hook registration.
        // Intentionally empty: hiding is now performed head-first.
    }

    /**
     * Callback for after_standard_main_region_html_generation hook.
     *
     * Auto-injects the course description (summary) onto every course view page,
     * rendered as a "course summary" block. Nothing is rendered when the summary
     * is empty, or when the feature is disabled by the admin setting.
     *
     * @param after_standard_main_region_html_generation $hook The hook instance.
     */
    public static function after_main_region_course_summary(
        after_standard_main_region_html_generation $hook
    ): void {
        global $PAGE;

        // Respect the admin setting (defaults to enabled when unset).
        $enable = get_config('local_mention', 'enablecoursesummary');
        if ($enable === null) {
            $enable = true;
        }
        if ((bool)$enable === false) {
            return;
        }

        // Only process course view pages, and never the site home page.
        if (strpos($PAGE->pagetype, PAGE_COURSE_VIEW) !== 0) {
            return;
        }
        if (!$PAGE->course || (int)$PAGE->course->id === SITEID) {
            return;
        }

        $course = $PAGE->course;
        $context = \context_course::instance($course->id);

        // Rewrite any course file URLs, then render the formatted summary.
        $summary = file_rewrite_pluginfile_urls(
            $course->summary,
            'pluginfile.php',
            $context->id,
            'course',
            'summary',
            null
        );
        $options = new \stdClass();
        $options->noclean = true;
        $options->overflowdiv = true;
        $html = format_text($summary, $course->summaryformat, $options);

        // Skip when the summary has no visible text and no embedded media.
        $plain = trim(strip_tags($html));
        if ($plain === '' && !preg_match('/<(img|video|audio|embed|object|iframe)\b/i', $html)) {
            return;
        }

        $renderer = $hook->renderer;
        $hook->add_html($renderer->render_from_template(
            'local_mention/course_summary',
            ['summary' => $html]
        ));

        // Move the injected block to the top of the main content area.
        $PAGE->requires->js_call_amd('local_mention/course_summary', 'init');
    }

    /**
     * Callback for before_http_headers hook.
     *
     * Registers the "content" block region on course view pages before the page
     * block manager loads its block instances. Without this registration the
     * Comments blocks that were added with region "content" would be treated as
     * belonging to an unknown region and silently moved into the page default
     * region (side-pre for Boost), i.e. the right-hand drawer.
     *
     * @param \core\hook\output\before_http_headers $hook The hook instance.
     */
    public static function before_http_headers_content_region(\core\hook\output\before_http_headers $hook): void {
        global $PAGE;

        if ($PAGE === null) {
            return;
        }

        // Only course view pages (course-view, course-view-*).
        if (strpos($PAGE->pagetype, PAGE_COURSE_VIEW) !== 0) {
            return;
        }
        if (!$PAGE->course || (int)$PAGE->course->id === SITEID) {
            return;
        }

        // Nothing to do unless at least one Comments block lives in the content region.
        if (!comments_block_helper::has_content_region_comments((int)$PAGE->course->id)) {
            return;
        }

        // Add the region to the per-page region list so load_blocks() keeps the
        // block in "content" instead of falling back to the theme default region.
        // $custom = true also registers the region for this page type in the
        // session (like a theme-declared region), so block management actions
        // (drag & drop, move) recognise "content" exactly like "side-pre".
        if (!$PAGE->blocks->is_known_region('content')) {
            $PAGE->blocks->add_region('content');
        }
    }

    /**
     * Callback for after_standard_main_region_html_generation hook.
     *
     * Renders any blocks that belong to the "content" region right below the
     * main content area. Boost and most other themes never render the "content"
     * region themselves, so without this hook the Comments blocks placed in that
     * region would simply be invisible.
     *
     * @param after_standard_main_region_html_generation $hook The hook instance.
     */
    public static function after_main_region_content_blocks(
        after_standard_main_region_html_generation $hook
    ): void {
        global $PAGE;

        // Only course view pages.
        if (strpos($PAGE->pagetype, PAGE_COURSE_VIEW) !== 0) {
            return;
        }
        if (!$PAGE->course || (int)$PAGE->course->id === SITEID) {
            return;
        }

        // Nothing to render unless at least one Comments block lives in the content region.
        if (!comments_block_helper::has_content_region_comments((int)$PAGE->course->id)) {
            return;
        }

        // Render the "content" block region itself. core_renderer::blocks()
        // knows how to build the region container (and switches <aside> to
        // <section> for the main content region automatically).
        $hook->add_html($hook->renderer->blocks('content'));

        // Boost renders this hook output *after* the footer (see
        // theme/boost/templates/drawers.mustache: standard_after_main_region_html),
        // so relocate the whole #block-region-content element into the bottom of
        // the main content card (#region-main) afterwards.
        $PAGE->requires->js_call_amd('local_mention/content_region_blocks', 'init');
    }

    /**
     * Callback for before_standard_head_html_generation hook.
     *
     * Injects the CSS used by the link preview cards. The styles are only sent
     * on the native Database activity single-record view page when the feature
     * is enabled, so no other page pays for them.
     *
     * @param before_standard_head_html_generation $hook The hook instance.
     */
    public static function before_standard_head_html_generation_link_card(
        before_standard_head_html_generation $hook
    ): void {
        global $PAGE;

        // Respect the admin setting (defaults to enabled when unset).
        $enable = get_config('local_mention', 'enablelinkcard');
        if ($enable === null) {
            $enable = true;
        }
        if ((bool)$enable === false) {
            return;
        }

        // Only operate on the native Database activity view page.
        if (strpos($PAGE->url->out(), '/mod/data/view.php') === false) {
            return;
        }

        // A single-record view always carries a rid parameter.
        $rid = optional_param('rid', 0, PARAM_INT);
        if ($rid <= 0) {
            return;
        }

        $hook->add_html(
            '<style>
/* local_mention link preview cards */
.lm-linkcard {
    display: block;
    width: 100%;
    text-align: left;
}
.lm-linkcard .lm-card {
    display: flex;
    align-items: stretch;
    gap: 2px;
    border: 1px solid rgba(0,0,0,.12);
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
    color: inherit;
    text-decoration: none;
    margin: 6px 0;
    min-width: 0;
    text-align: left;
}
.lm-linkcard .lm-card:hover,
.lm-linkcard .lm-card:focus {
    border-color: rgba(0,0,0,.28);
    box-shadow: 0 2px 8px rgba(0,0,0,.08);
    text-decoration: none;
}
.lm-linkcard .lm-card-icon {
    flex: 0 0 120px;
    max-width: 120px;
    background: #f6f7f9;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    margin: 0;
}
/* The <i> gets a fixed 28x28 box so the icon is dead-centre in the 120px
   icon column. Font Awesome 6 renders the glyph through a ::before that
   inherits the per-glyph advance width of the icon font; without an explicit
   box the inline-block <i> can come out wider than the visible glyph (e.g.
   66px) and the glyph sits off-centre inside it. A block box + line-height +
   text-align:center makes the position deterministic. */
.lm-linkcard .lm-card-icon i {
    display: block;
    width: 28px;
    height: 28px;
    font-size: 28px;
    line-height: 28px;
    text-align: center;
    color: #6a737d;
}
.lm-linkcard .lm-card-icon-video { background: #1d1f24; }
.lm-linkcard .lm-card-icon-video i { color: #fff; }
.lm-linkcard .lm-card-icon-image { background: linear-gradient(135deg,#eef2f7,#dce3ec); }
.lm-linkcard .lm-card-icon-document { background: #f0f4ff; }
.lm-linkcard .lm-card-icon-document i { color: #4b7bec; }
.lm-linkcard .lm-card-icon-course { background: #e9f5f0; }
.lm-linkcard .lm-card-icon-course i { color: #1d7a5e; }
.lm-linkcard .lm-card-icon-database { background: #f3edfa; }
.lm-linkcard .lm-card-icon-database i { color: #7249c0; }
.lm-linkcard .lm-card-icon-forum { background: #e8f0fe; }
.lm-linkcard .lm-card-icon-forum i { color: #2b6cb0; }
.lm-linkcard .lm-card-icon-user { background: #fef5e7; }
.lm-linkcard .lm-card-icon-user i { color: #b9770e; }
.lm-linkcard .lm-card-media {
    flex: 0 0 160px;
    max-width: 160px;
    min-height: 90px;
    position: relative;
    background: #f6f7f9;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.lm-linkcard .lm-card-media img {
    width: 100%;
    height: 100%;
    min-height: 90px;
    object-fit: cover;
    display: block;
}
.lm-linkcard .lm-card-play {
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%,-50%);
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(0,0,0,.55);
    display: flex;
    align-items: center;
    justify-content: center;
}
.lm-linkcard .lm-card-play i {
    color: #fff;
    font-size: 16px;
    margin-left: 3px;
}
.lm-linkcard .lm-card-body {
    flex: 1 1 auto;
    min-width: 0;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    text-align: left;
    text-indent: 0;
}
.lm-linkcard .lm-card-body > * {
    text-indent: 0;
    padding: 0;
    margin: 0;
}
.lm-linkcard .lm-card-title {
    font-size: 15px;
    font-weight: 600;
    line-height: 1.35;
    color: #1d2226;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-align: left;
}
.lm-linkcard .lm-card-desc {
    margin-top: 4px;
    font-size: 13px;
    line-height: 1.45;
    color: #5c6670;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-align: left;
}
.lm-linkcard .lm-card-footer {
    margin-top: 4px;
    font-size: 12px;
    color: #5c6670;
    text-align: left;
}
.lm-linkcard .lm-card-site {
    margin-top: 6px;
    font-size: 12px;
    color: #8a9199;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    text-align: left;
}
.lm-linkcard .lm-card-icon i::before {
    margin-left: -36px;
}
@media (max-width: 575.98px) {
    .lm-linkcard .lm-card-media { flex-basis: 110px; max-width: 110px; }
    .lm-linkcard .lm-card-icon { flex-basis: 70px; max-width: 70px; }
}
</style>'
        );

        $PAGE->requires->js_call_amd('local_mention/link_card', 'init');
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * On the Database activity entry-edit page (/mod/data/edit.php), reroutes
     * the sticky-footer "Cancel" button to the URL carried by the "backto"
     * query parameter of the current page. The server-side PARAM_LOCALURL
     * filter can empty a multi-encoded value, so the target is re-read
     * client-side straight from the address bar; only same-site targets are
     * honoured.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_edit_cancel_backto(
        before_footer_html_generation $hook
    ): void {
        global $PAGE;

        // Only operate on the native Database activity add/edit page.
        if (strpos($PAGE->url->out(), '/mod/data/edit.php') === false) {
            return;
        }

        // Only process module contexts for the Database activity.
        if (!$PAGE->cm || $PAGE->cm->modname !== 'data') {
            return;
        }

        $PAGE->requires->js_call_amd('local_mention/edit_cancel_backto', 'init');
    }

    /**
     * Callback for before_http_headers hook.
     *
     * For non-admin users visiting the plain Database activity entry page
     * (/mod/data/view.php?id=X with no record/action parameters), redirect
     * straight to the vitrinadb directory page hosting this database. Admins
     * keep the native page. Record drill-downs (rid), delete confirmations,
     * approvals and the edit page are never intercepted because they carry
     * their own parameters and are handled by dedicated hooks.
     *
     * @param before_http_headers $hook The hook instance.
     */
    public static function before_http_headers_data_entry_redirect(
        \core\hook\output\before_http_headers $hook
    ): void {
        global $PAGE;

        // Only the native Database activity view page.
        if ($PAGE === null || strpos($PAGE->url->out(), '/mod/data/view.php') === false) {
            return;
        }

        // Only module entry forms (cmid "id" or "d") matter here; views
        // targeting a single record or performing an action are skipped.
        $id = optional_param('id', 0, PARAM_INT);
        $d = optional_param('d', 0, PARAM_INT);
        if ($id <= 0 && $d <= 0) {
            return;
        }

        $rid = optional_param('rid', 0, PARAM_INT);
        $delete = optional_param('delete', 0, PARAM_INT);
        $approve = optional_param('approve', 0, PARAM_INT);
        $disapprove = optional_param('disapprove', 0, PARAM_INT);
        $confirm = optional_param('confirm', 0, PARAM_INT);
        $serialdelete = optional_param('serialdelete', null, PARAM_RAW);
        $multidelete = optional_param_array('delcheck', null, PARAM_INT);
        if ($rid > 0 || $delete > 0 || $approve > 0 || $disapprove > 0 || $confirm > 0 ||
                !empty($serialdelete) || !empty($multidelete)) {
            return;
        }

        // Admins, site-level managers and guests keep the native page.
        if (is_siteadmin() || isguestuser() || !isloggedin()) {
            return;
        }
        $systemctx = \context_system::instance();
        if (has_capability('moodle/site:config', $systemctx) ||
                has_capability('moodle/course:update', $systemctx)) {
            return;
        }

        // Resolve the dataid: prefer the already-loaded course module, then
        // fall back to the "d" parameter.
        $dataid = 0;
        if (!empty($PAGE->cm) && $PAGE->cm->modname === 'data') {
            $dataid = (int)$PAGE->cm->instance;
        } else if ($id > 0) {
            $cm = get_coursemodule_from_id('data', $id, 0, false, MUST_EXIST);
            $dataid = $cm ? (int)$cm->instance : 0;
        } else {
            $dataid = (int)$d;
        }
        if ($dataid <= 0) {
            return;
        }

        // A configured vitrinadb mapping (or the auto-resolver) decides the
        // destination; without a match the native page stays untouched.
        $instanceid = self::find_vitrinadb_instance_for_data($dataid);
        if ($instanceid <= 0) {
            return;
        }

        redirect(new \moodle_url('/blocks/vitrinadb/', [
            'view' => 'default',
            'id' => $instanceid,
            'single' => 1,
        ]));
    }

    /**
     * Callback for before_footer_html_generation hook.
     *
     * On the Database activity delete-confirmation page
     * (/mod/data/view.php?d=X&delete=Y), reroutes both the "Cancel" and the
     * "Delete" buttons to the vitrinadb directory page serving this Database
     * (/blocks/vitrinadb/?view=default&id=INSTANCE&single=1) instead of the
     * native record-list page. The Cancel button first tries to go back to
     * the page the user came from (same-site HTTP Referer), falling back to
     * the vitrinadb directory page.
     *
     * The target block instance can be pinned per Database through the
     * "local_mention/vitrinadb_instance_map" setting; when no mapping exists
     * the block's own resolver is used as a fallback.
     *
     * @param before_footer_html_generation $hook The hook instance.
     */
    public static function before_footer_html_generation_delete_redirect(
        before_footer_html_generation $hook
    ): void {
        global $PAGE;

        // Only operate on the native Database activity view page.
        if (strpos($PAGE->url->out(), '/mod/data/view.php') === false) {
            return;
        }

        // Only process module contexts for the Database activity.
        if (!$PAGE->cm || $PAGE->cm->modname !== 'data') {
            return;
        }

        // Only the delete-confirmation renders (no "confirm" yet).
        $delete = optional_param('delete', 0, PARAM_INT);
        $serialdelete = optional_param('serialdelete', null, PARAM_RAW);
        $confirm = optional_param('confirm', 0, PARAM_INT);
        if ($delete <= 0 && empty($serialdelete)) {
            return;
        }
        if (!empty($confirm)) {
            return;
        }

        // Resolve the vitrinadb block instance hosting this Database and
        // build the directory URL to redirect to. A mapping configured in
        // settings wins, the auto-resolver is the fallback.
        $instanceid = self::find_vitrinadb_instance_for_data((int)$PAGE->cm->instance);
        if ($instanceid <= 0) {
            return;
        }

        $url = new \moodle_url('/blocks/vitrinadb/', [
            'view' => 'default',
            'id' => $instanceid,
            'single' => 1,
        ]);

        // The page the user came from before opening the confirmation page.
        // Validated with PARAM_LOCALURL so only same-site targets pass.
        $cancelurl = '';
        if (!empty($_SERVER['HTTP_REFERER'])) {
            $referrer = clean_param($_SERVER['HTTP_REFERER'], PARAM_LOCALURL);
            if ($referrer !== '') {
                $cancelurl = $referrer;
            }
        }

        $PAGE->requires->js_call_amd('local_mention/delete_redirect', 'init', [$url->out(false), $cancelurl]);
    }

    /**
     * Find the block_vitrinadb block instance that resolves to the given
     * Database (mod_data) instance.
     *
     * A per-Database mapping configured in "local_mention/vitrinadb_instance_map"
     * (one "dataid:blockinstanceid" per line) is honoured first. When no
     * mapping exists, reuses
     * \block_vitrinadb\local\controller::resolve_data_id_for_instance() so
     * the configured sourcecourse/categories rules are applied in exactly the
     * same way the directory page resolves them. The result is cached for the
     * current request because every delete-confirmation render repeats the
     * lookup.
     *
     * @param int $dataid The mod_data instance id.
     * @return int The matching block instance id, or 0 when none matches.
     */
    private static function find_vitrinadb_instance_for_data(int $dataid): int {
        global $DB;

        if ($dataid <= 0) {
            return 0;
        }

        static $cache = [];
        if (array_key_exists($dataid, $cache)) {
            return $cache[$dataid];
        }

        // 1) Honour the explicit per-Database mapping configured in settings.
        $mapping = get_config('local_mention', 'vitrinadb_instance_map');
        if (!empty($mapping)) {
            foreach (explode("\n", $mapping) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                $parts = explode(':', $line);
                if (count($parts) !== 2) {
                    continue;
                }
                $mappeddata = (int)trim($parts[0]);
                $mappedid = (int)trim($parts[1]);
                if ($mappeddata === $dataid && $mappedid > 0) {
                    $cache[$dataid] = $mappedid;
                    return $mappedid;
                }
            }
        }

        // 2) Auto-resolve through the block's own resolver.
        if (!class_exists('\block_vitrinadb\local\controller')) {
            $cache[$dataid] = 0;
            return 0;
        }

        $instanceid = 0;
        $instances = $DB->get_records('block_instances', ['blockname' => 'vitrinadb']);
        foreach ($instances as $instance) {
            try {
                $resolved = \block_vitrinadb\local\controller::resolve_data_id_for_instance((int)$instance->id);
            } catch (\Throwable $e) {
                continue;
            }
            if ($resolved === $dataid) {
                $instanceid = (int)$instance->id;
                break;
            }
        }

        $cache[$dataid] = $instanceid;
        return $instanceid;
    }
}