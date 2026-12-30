<?php
// This file is part of Moodle - http://moodle.org/

$string['pluginname'] = 'Share service';
$string['savedraft'] = 'Save draft';
$string['publish'] = 'Publish';

// Pin/prime checkbox labels and tag names (global uses square brackets, channel uses parentheses).
$string['pinlabel_global'] = 'Pin (global)';
$string['primelabel_global'] = 'Featured (global)';
$string['pinlabel_channel'] = 'Pin (channel)';
$string['primelabel_channel'] = 'Featured (channel)';
$string['pintag_global'] = '置顶[PIN]';
$string['primetag_global'] = '精选[PRIME]';
$string['pintag_channel'] = '置顶(pin)';
$string['primetag_channel'] = '精选(prime)';
$string['privacy:metadata'] = 'The local_mention plugin stores mention notifications.';
$string['messageprovider:mentions'] = 'Mention notifications';
$string['mentionnotificationsubject'] = '{$a->author} mentioned you: {$a->item}';
$string['mentionnotificationdefaultitem'] = 'a post';
$string['mentionnotificationfullmessage'] = '{$a->author} mentioned you in {$a->item}. Open: {$a->url}';
$string['mentionnotificationfullmessagehtml'] = '{$a->author} mentioned you in {$a->link}.';
$string['mentionnotificationsmall'] = '{$a} mentioned you';
$string['unresolvedmentionsconfirmtitle'] = 'Some @mentions cannot be recognized as valid mentions';
$string['unresolvedmentionsconfirmbody'] = '{$a}\n\nChoose OK to return and re-select these mentions from the suggestion list.\nChoose Cancel to ignore them and continue submitting.';
$string['unresolvedmentionsconfirmmoresuffix'] = ' and {$a} more';
$string['datareviewsubject'] = '{$a->dataname} review: {$a->submitter} submitted new content';
$string['datareviewcontent'] = 'User {$a->submitter} submitted pending content in "{$a->dataname}". View: {$a->url}';
$string['datareviewremindersubject'] = '{$a->dataname} review reminder #{$a->seq}';
$string['datareviewremindercontent'] = '[Reminder #{$a->seq}] User {$a->submitter} submitted content in "{$a->dataname}" {$a->elapseddays} days ago. Please review: {$a->url}';
$string['sensitive_keywords'] = 'Sensitive keywords';
$string['sensitive_keywords_desc'] = 'Enter one keyword per line (case-insensitive). When Database entry content contains these keywords, a warning will be appended to the review notification.';
$string['sensitive_warning'] = "\n\n" . '⚠️ Caution! Entry contains sensitive word(s): {$a}';
$string['fallback_reviewers'] = 'Fallback reviewers';
$string['fallback_reviewers_desc'] = 'When the channels of a Database entry cannot be matched to any reviewer, these fallback recipients will be notified. Each item can be a user id or username, separated by newline, comma, semicolon or space. Leave empty to send no notification.';
$string['auto_approve_databases'] = 'Auto content approval';
$string['auto_approve_databases_desc'] = 'Select Database activities that should be auto-approved (multiple selection allowed). When the entry content of a selected activity contains no sensitive words, the entry will be automatically approved without human intervention.';
$string['reminder_interval'] = 'Review reminder interval';
$string['reminder_interval_desc'] = 'The interval between periodic review reminders. Default: 7 days.';
$string['max_notifications'] = 'Maximum review notifications';
$string['max_notifications_desc'] = 'The maximum number of notifications (including the initial notification) sent for a single pending entry. Default: 4.';
$string['mention:manage'] = 'Manage Mention service settings';

// TinyMCE image compression settings
$string['enableimagecompress'] = 'Enable image compression';
$string['enableimagecompress_desc'] = 'Enable automatic front-end image compression when uploading, dragging, or pasting images in the TinyMCE editor.';
$string['imagemaxwidth'] = 'Maximum image width';
$string['imagemaxwidth_desc'] = 'Images wider than this value will be proportionally scaled down. Default: 1080 pixels.';
$string['imagequality'] = 'Image compression quality';
$string['imagequality_desc'] = 'JPEG/WebP compression quality (0.0 to 1.0). Higher values produce better quality but larger files. PNG is not affected by this setting. Default: 0.82.';
$string['cdn_domains'] = 'CDN domains (whitelist)';
$string['cdn_domains_desc'] = 'Images hosted on these domains will be kept as remote references and will NOT be localized/downloaded. Enter one domain per line, e.g. cdn.example.com. Leave empty to localize all external images.';
$string['enabletagfilter'] = 'Enable Database tag filtering';
$string['enabletagfilter_desc'] = 'Filter tag options on Database activity add/edit entry pages based on the mod/data:approve capability (show/hide tags containing "draft").';
$string['enableratinglabel'] = 'Enable rating label replacement';
$string['enableratinglabel_desc'] = 'Replace the rating aggregate label on Database record view pages with the configured text.';
$string['ratingchineselabel'] = 'Chinese rating label';
$string['ratingchineselabel_desc'] = 'The replacement text used for the rating label in Chinese-language environments. Default: 我来评分：';
$string['ratingenglishlabel'] = 'English rating label';
$string['ratingenglishlabel_desc'] = 'The replacement text used for the rating label in non-Chinese language environments. Default: Rating:';
$string['enabledecorative'] = 'Enable "decorative" image default';
$string['enabledecorative_desc'] = 'Automatically check the "This image is decorative only" checkbox in the TinyMCE image dialog so users do not need to enter alt text.';
$string['enablehiderating'] = 'Enable hiding course rating widget';
$string['enablehiderating_desc'] = 'Hide the tool_courserating widget on courses that contain exactly one Database activity.';
$string['enablesectiondisplay'] = 'Enable section display control';
$string['enablesectiondisplay_desc'] = 'Control the display of the first course section whose name matches the configured value, either by folding it (remembered per user) or hiding it entirely.';
$string['sectiondisplayname'] = 'Section name';
$string['sectiondisplayname_desc'] = 'The name of the first course section to control. Default: 愿心加油站';
$string['sectiondisplaymode'] = 'Section display mode';
$string['sectiondisplaymode_desc'] = 'How to display the matching section on the course page.';
$string['sectiondisplaymode_fold'] = 'Collapse (remember)';
$string['sectiondisplaymode_hide'] = 'Do not show';

// Entry view counting settings
$string['enablerecordview'] = 'Enable Database entry view counting';
$string['enablerecordview_desc'] = 'Record aggregated view counts on the native Database single-record view page.';
$string['viewdedupwindow'] = 'View deduplication window';
$string['viewdedupwindow_desc'] = 'Repeated views of the same entry by the same user within this window are counted only once. Default: 5 minutes.';
$string['queue_process_interval'] = 'Notification processing task interval';
$string['queue_process_interval_desc'] = 'Controls how often the notification queue task actually sends notifications. Default: 10 minutes. Lower it to speed up delivery at the cost of higher server load.';
$string['expert_editable_fields'] = 'Fields editable by experts';
$string['expert_editable_fields_desc'] = 'When a user who is neither the entry author nor a site admin (an expert) edits a Database entry, only the fields selected here remain editable; the others are disabled (read-only). Fields correspond to the input wrapper\'s title attribute.';
$string['field_subject'] = 'Subject';
$string['field_description'] = 'Description';
$string['field_cover_page'] = 'Cover image';
$string['field_share_file'] = 'Uploaded content';
$string['field_channels'] = 'Channel category';
$string['field_code'] = 'Code';
$string['enablerecordviewdisplay'] = 'Show the entry view counter';
$string['enablerecordviewdisplay_desc'] = 'Display the aggregated view count on the native Database single-record view page.';
$string['viewcount'] = '{$a} views';
$string['entryviewcounttarget'] = 'Counter insertion point (CSS selector)';
$string['entryviewcounttarget_desc'] = 'A CSS selector of the element after which the view counter badge is inserted (e.g. the row containing "Last edited: ##timemodified##"). Leave empty to prepend the badge to the top of the record container.';
$string['entryviewdateformat'] = 'Entry view date format';
$string['entryviewdateformat_desc'] = 'PHP strftime style format used for the ##timeadded## / ##timemodified## labels on the native Database single-record view page. Leave empty to keep the default. Example: %Y/%m/%d %H:%M produces 2026/09/30 14:30.';

// vitrinadb directory page redirect related settings.
$string['vitrinadb_instance_map'] = 'Database to vitrinadb block instance mapping';
$string['vitrinadb_instance_map_desc'] = 'When a Database entry is deleted and the user is redirected to the vitrinadb directory page, this mapping chooses the target block instance. One mapping per line in the format databaseid:blockinstanceid (e.g. 81:12). Lines starting with # are treated as comments. Activities with a mapping use the configured value; activities without one fall back to auto-resolving the vitrinadb block\'s sourcecourse rules. Leave empty to always use auto-resolution.';

// Approval menu filtering.
$string['enable_approval_filter'] = 'Hide approve/disapprove menu by reviewer';
$string['enable_approval_filter_desc'] = 'On Database activity record view pages, only show the "approve/disapprove" menu items to the current user when they are an assigned reviewer of the entry (or are configured as a fallback reviewer). Site administrators always keep approval rights.';

// Review-only permission: hide edit/delete menus for non-auto-approved activities.
$string['enable_review_only'] = 'Review-only: hide edit/delete for activities not auto-approved';
$string['enable_review_only_desc'] = 'When enabled, for Database activities that are NOT listed in the "automatic content approval" setting, all related users except system administrators (site admin or system-level administrator/manager) and the record authors themselves no longer see the "Edit" and "Delete" items in the record action menus; only approve/reject operations remain.';

// Course management default category.
$string['enable_category_default'] = 'Default course management page to a manageable category';
$string['enable_category_default_desc'] = 'When a user only holds a course management role on a sub-category, visiting /course/management.php (without a categoryid) redirects them straight to the first category they can manage. Site administrators keep the core default behaviour (first top-level child).';

// Rejection feature.
$string['reject'] = 'Reject';
$string['reject_dialogtitle'] = 'Reject entry';
$string['reject_reasonlabel'] = 'Rejection reason';
$string['reject_reasonplaceholder'] = 'Enter the rejection reason…';
$string['reject_history'] = 'Rejection history';
$string['reject_submit'] = 'Reject and notify author';
$string['reject_cancel'] = 'Cancel';
$string['reject_success'] = 'The entry has been rejected and the author notified.';
$string['reject_failed'] = 'Rejection failed: {$a}';
$string['reject_loadfailed'] = 'Failed to load rejection history';
$string['reject_norecord'] = 'Entry not found.';
$string['reject_nopermission'] = 'You are not allowed to reject this entry.';
$string['reject_noreason'] = 'Please enter a rejection reason.';
$string['reject_subject'] = 'Your entry shared in "{$a->dataname}" has been rejected. Please revise it promptly';
$string['reject_content'] = '<p>Your entry shared in "{$a->dataname}" has been rejected. Please revise it according to the reason below and resubmit</p><p>Entry subject: {$a->subject}</p><p>Rejection reason:</p><blockquote>{$a->reason}</blockquote><p><a href="{$a->url}">View entry</a></p>';

// Page element hiding feature.
$string['enable_element_hider'] = 'Enable role based page element hiding';
$string['enable_element_hider_desc'] = 'When enabled, hides the page elements defined by the rules below.';
$string['element_hider_rules'] = 'Page element hiding rules';
$string['element_hider_rules_desc'] = 'One rule per line, format: roles | CSS selector | note<br>Roles: fill in the role "Custom full name"s; separate multiple roles with English or Chinese commas. Leave empty or use ALL (case-insensitive) to apply to every user except site administrators.<br>Matching: roles are compared by level. A rule matches only when the user\'s global highest role level (computed over every role they hold in any context) is equal to or lower than the highest level among the roles listed in the rule. For instance, an administrator who merely also holds a student enrolment inside one course keeps the administrator level, so student level rules never hide their elements.<br>Site administrators are always exempt from every rule, including ALL. Roles without a built-in level (custom roles) default to the "editing teacher" level.<br>CSS selector: the selector of the element to hide, e.g. .block_xxx or #some-id.<br>Note: only for administration readability, not used in the hiding logic.<br>Examples:<pre>Reviewer,Manager | .block_vitrina | Homepage sidebar<br> | .block_totop | Hidden for everyone<br>ALL | #footer | Hide globally</pre>';

// Course summary auto-injection.
$string['coursesummary'] = 'Course summary';
$string['enable_course_summary'] = 'Show course description on course pages';
$string['enable_course_summary_desc'] = 'When enabled, the course description (summary) is automatically injected onto every course page that does not already display it. Nothing is shown when the description is empty.';

// Bulk add comments block page.
$string['add_comments_block'] = 'Add comments block';
$string['add_comments_block_desc'] = 'Batch-add the "Comments" block to courses. Leave the course id empty to process every course, or enter a single course id to test first.';
$string['comments_block_page_note'] = 'Mutating actions are protected by a sesskey and are only available to site administrators.';
$string['comments_block_course'] = 'Course ids (comma separated)';
$string['comments_block_region'] = 'Block region';
$string['comments_block_weight'] = 'Block weight';
$string['comments_block_exclude'] = 'Excluded course IDs';
$string['comments_exclude'] = 'Default excluded course IDs for Comments blocks';
$string['comments_exclude_desc'] = 'Comma separated course IDs that are skipped when batch-adding the Comments block. The last used list is written back here automatically when the batch page runs (default 33,35,36,654).';
$string['comments_block_pattern'] = 'Page type pattern';
$string['comments_block_preview'] = 'Preview finished: {$a->added} would be added, {$a->skipped} already present, {$a->showcase} skipped (Showcase), {$a->excluded} excluded, {$a->total} course(s) scanned.';
$string['comments_block_done'] = 'Done: {$a->added} added, {$a->skipped} already present, {$a->showcase} skipped (Showcase), {$a->excluded} excluded, {$a->total} course(s) scanned.';
$string['comments_block_back'] = 'Back';
$string['comments_block_added'] = 'Added Comments block to course {$a}.';
$string['comments_block_skipped'] = 'Skipped course {$a} (already has the block).';
$string['comments_block_skipped_showcase'] = 'Skipped course {$a} (already has a Showcase block).';
$string['comments_block_skipped_excluded'] = 'Skipped course {$a} (in the excluded list).';
$string['comments_block_dryrun'] = 'Would add Comments block (dry-run) to course {$a}.';
$string['comments_block_missing'] = 'The "comments" block plugin is not installed.';
$string['comments_block_disabled'] = 'The "comments" block plugin is currently disabled. Enable it in Site administration > Plugins > Blocks first.';
$string['course_not_found'] = 'Course with id "{$a}" does not exist.';
$string['sitehome_not_course'] = 'The site home page is not a real course and has been skipped.';
$string['invalidaction'] = 'Unknown action.';

// Backfill external image localization for existing Database entries.
$string['sync_external_images'] = 'Backfill external images';
$string['sync_external_images_desc'] = 'Scans existing Database entries and finds those whose textarea content still contains externally hosted images. Clicking "Queue" creates background adhoc tasks (in batches) that download those images to this site and replace the remote URLs with local @@PLUGINFILE@@ references, so the images keep working even if the original external links expire.';
$string['sync_external_images_database'] = 'Database activity ids (optional, comma separated)';
$string['sync_external_images_batchsize'] = 'Records per task';
$string['sync_external_images_batchsize_desc'] = 'How many records each queued adhoc task processes. Default: 100.';
$string['sync_external_images_recordlimit'] = 'Max records per click (0 = all)';
$string['sync_external_images_page_note'] = 'This page never downloads images by itself. Queuing writes are protected by a sesskey and only site administrators can access this page.';
$string['sync_external_images_open'] = 'Open backfill page';
$string['sync_external_images_preview'] = 'Preview finished: {$a->total} entry/entries contain <img> tags and are candidates for localization. Exact external-image checks still happen inside each task (idempotent).';
$string['sync_external_images_empty'] = 'No matching entries found. Nothing to do.';
$string['sync_external_images_queued'] = 'Done: scanned {$a->total} candidate(s), queued {$a->queued} task(s) covering {$a->covered} record(s). Cron will process them in the background.';
$string['sync_external_images_remaining'] = '{$a->remaining} record(s) not yet queued in this click (above the per-click limit). Click again to continue.';
$string['sync_external_images_back'] = 'Back';
$string['sync_external_images_pending'] = '{$a->count} backfill task(s) are still waiting in the queue. Wait for them to finish before queueing more.';
$string['sync_external_images_help_title'] = 'How it works';
$string['sync_external_images_help_1'] = 'The page only scans and queues. Actual downloads happen in background adhoc tasks executed by cron, so huge datasets do not time out your browser.';
$string['sync_external_images_help_2'] = 'Database activity ids: leave empty to scan all activities, or enter one or more ids (comma or space separated) to process only those activities (recommended for a first test).';
$string['sync_external_images_help_3'] = 'Localization reuses exactly the same logic used when saving an entry: local @@PLUGINFILE@@ images, images already hosted on this site and whitelisted CDN domains are skipped, and backfilled images are stored in the original record context.';
$string['sync_external_images_help_4'] = 'Click "Preview" first to see how many entries are candidates, then click "Queue" to enqueue the tasks. You can click repeatedly without duplicating work because every localization is idempotent.';
$string['sync_external_images_rid'] = 'Record ids (rid, optional, comma separated)';
$string['sync_external_images_preview_shown'] = '{$a->total} candidate(s) in total; only the image references of the first {$a->shown} are listed here.';
$string['sync_external_images_img_record'] = 'Record id';
$string['sync_external_images_group_tolocalize'] = 'Images to localize ({$a->count})';
$string['sync_external_images_group_skipped'] = 'Skipped images ({$a->count})';
$string['sync_external_images_img_field'] = 'Field';
$string['sync_external_images_img_url'] = 'Image URL';
$string['sync_external_images_img_status'] = 'Status';
$string['sync_external_images_status_pluginfile'] = 'Local reference (@@PLUGINFILE@@, skipped)';
$string['sync_external_images_status_site'] = 'Same-site domain (skipped)';
$string['sync_external_images_status_cdn'] = 'Whitelisted CDN domain (skipped)';
$string['sync_external_images_status_other'] = 'Non http(s) protocol (skipped)';
$string['sync_external_images_status_external'] = 'External link (to be localized)';
$string['comments_block_help_title'] = 'How it works';
$string['comments_block_help_1'] = 'Opening this page never runs a bulk operation by itself. Actions only happen when you press a button below.';
$string['comments_block_help_2'] = 'Course id: leave empty to process every course, or enter one or more ids separated by comma or space (e.g. 5,9,12) to process only those courses (recommended for testing).';
$string['comments_block_help_3'] = 'Excluded course ids: comma separated course ids that are never processed (default 33,35,36,654). Courses with a Showcase block are also skipped automatically.';
$string['comments_block_help_4'] = 'Click "Preview" first to see the affected courses, then click "Run" to actually write the blocks.';
$string['comments_block_help_5'] = 'Every write is protected by a sesskey and requires the site administrator login.';
$string['safe_iframe_domains'] = 'Safe iframe whitelist domains for Database textarea fields';
$string['safe_iframe_domains_desc'] = 'Enter one video/embedding platform domain per line, e.g. www.youtube.com, player.bilibili.com, player.vimeo.com. When saving a Database textarea field, only <iframe> tags whose src domain matches this whitelist are preserved; all other iframes are still removed by the default cleaning logic. Leave empty to keep the default behaviour (all iframes are removed). The mechanism accounts for stored XSS: only whitelisted domains pass through, while all other dangerous content is still cleaned with PARAM_CLEAN.';
$string['mm_limit_enable'] = 'Enable Database multi-select field selection limit';
$string['mm_limit_enable_desc'] = 'When enabled, fields matched by the rules below are limited on the front end to "at most N selected options". Selecting an option beyond the limit is automatically undone with a hint. No core file is modified.';
$string['mm_limit_rules'] = 'Multi-select field limit rules (one "description:max" per line)';
$string['mm_limit_rules_desc'] = 'One rule per line in the format "fielddescription:max", e.g. channels:3 limits the field whose description is "channels" to at most 3 selected options. The description must exactly match the field description defined in the Database field (case and surrounding whitespace are ignored).';
$string['multimenu_limit_hint'] = 'This field allows at most {max} selected options.';

// Link preview cards.
$string['linkcard_enable'] = 'Enable link preview cards in Database entries';
$string['linkcard_enable_desc'] = 'When enabled, standalone links that occupy their own line in a Database entry view are automatically rendered as a rich preview card: thumbnail/icon on the left, title/description/source on the right. The whole card is clickable and opens the original URL in a new tab. Links embedded inside the text are not affected.';