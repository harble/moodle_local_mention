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
 * Hook listener callbacks for local_mention.
 *
 * @package    local_mention
 * @copyright  2026 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_rating_label'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_tiny_image_decorative'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_tiny_image_compress'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_section_display'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_expert_editable'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_approval_menu_filter'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_draft_save'],
    ],
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_standard_head_html_generation'],
    ],
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_standard_head_html_generation_entry_view'],
    ],
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_http_headers'],
    ],
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_http_headers_content_region'],
    ],
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_standard_head_html_generation_element_hider'],
    ],
    [
        'hook' => \core\hook\output\after_standard_main_region_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'after_main_region_course_summary'],
    ],
    [
        'hook' => \core\hook\output\after_standard_main_region_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'after_main_region_content_blocks'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_multimenu_limit'],
    ],
    [
        'hook' => \core\hook\output\before_standard_head_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_standard_head_html_generation_link_card'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_edit_cancel_backto'],
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_footer_html_generation_delete_redirect'],
    ],
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\local_mention\hook_callbacks::class, 'before_http_headers_data_entry_redirect'],
    ],
];