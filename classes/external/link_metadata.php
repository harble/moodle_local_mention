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

namespace local_mention\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

defined('MOODLE_INTERNAL') || die();

/**
 * Web service that fetches metadata for a given URL so the client can render
 * a rich link preview card inside Database textarea fields.
 *
 * The fetched URL is classified into one of:
 *   - course   : a course page of this very Moodle site
 *   - database : a database activity record of this very Moodle site
 *   - forum    : a forum-style activity page (mod/forum, mod/hsuforum ...)
 *   - user     : a user profile page of this very Moodle site
 *   - web      : another HTML page (title/description/image from Open Graph)
 *   - image    : a direct image file
 *   - video    : an embeddable video platform (oEmbed endpoint known)
 *   - document : a downloadable document (PDF / PPT / DOC / XLS ...)
 *   - link     : everything else, rendered as a plain link capsule
 *
 * Security:
 *   - Only http(s) URLs with the standard ports (80/443) are accepted.
 *   - The hostname/IP is validated against private, loopback, link-local and
 *     reserved ranges before any request is attempted (SSRF protection).
 *   - Requests are made through PHP's native cURL extension (curl_init() and
 *     friends) which is bundled with PHP, so no Moodle helper class is needed.
 *     Redirects are followed manually and every hop is re-validated. Timeouts
 *     keep the call short.
 *
 * @package    local_mention
 * @copyright  2026 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class link_metadata extends external_api {

    /** Maximum bytes of HTML body we are willing to download for parsing. */
    const MAX_HTML_BYTES = 512000;

    /** Connection timeout in seconds. */
    const CONNECT_TIMEOUT = 5;

    /** Overall request timeout in seconds. */
    const REQUEST_TIMEOUT = 10;

    /** Maximum number of redirects that are followed manually. */
    const MAX_REDIRECTS = 5;

    /**
     * Returns the parameters of the external function.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'url' => new external_value(PARAM_URL, 'The URL to fetch metadata for'),
        ]);
    }

    /**
     * Returns the structure of the external function result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether a preview could be built', VALUE_REQUIRED),
            'error' => new external_value(PARAM_TEXT, 'Human readable error message when success is false'),
            'type' => new external_value(
                PARAM_ALPHA,
                'preview type: web, image, video, document, link, course, database, forum or user',
                VALUE_DEFAULT,
                'link'
            ),
            'url' => new external_value(PARAM_URL, 'The public URL to open', VALUE_DEFAULT, ''),
            'title' => new external_value(PARAM_TEXT, 'Page/file title', VALUE_DEFAULT, ''),
            'description' => new external_value(PARAM_TEXT, 'Page description', VALUE_DEFAULT, ''),
            'image' => new external_value(PARAM_URL, 'Preview thumbnail URL', VALUE_DEFAULT, ''),
            'sitename' => new external_value(PARAM_TEXT, 'Site name from og:site_name', VALUE_DEFAULT, ''),
            'domain' => new external_value(PARAM_TEXT, 'Human friendly domain', VALUE_DEFAULT, ''),
            'filename' => new external_value(PARAM_TEXT, 'File name for document type', VALUE_DEFAULT, ''),
            'filesize' => new external_value(PARAM_INT, 'File size in bytes (0 when unknown)', VALUE_DEFAULT, 0),
            'filesize_formatted' => new external_value(PARAM_TEXT, 'Human readable file size', VALUE_DEFAULT, ''),
            'mimetype' => new external_value(PARAM_TEXT, 'Detected content type', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Fetch metadata for the given URL.
     *
     * @param string $url
     * @return array Standardised preview data.
     */
    public static function execute(string $url): array {
        $params = self::validate_parameters(self::execute_parameters(), ['url' => $url]);
        self::validate_context(\context_system::instance());

        $url = trim($params['url']);
        $result = [
            'success' => false,
            'error' => '',
            'type' => 'link',
            'url' => $url,
            'title' => '',
            'description' => '',
            'image' => '',
            'sitename' => '',
            'domain' => '',
            'filename' => '',
            'filesize' => 0,
            'filesize_formatted' => '',
            'mimetype' => '',
        ];

        // Same-site course links are resolved straight from the database: an
        // unauthenticated fetch would only get Moodle's login redirect, and we
        // never forward the user's session cookie, so short-circuit here.
        // Done before the SSRF check because no network request is involved.
        $coursemeta = self::make_course_metadata($url);
        if ($coursemeta !== null) {
            return $coursemeta;
        }

        // Same-site database (mod/data) record pages are handled the same way.
        $datameta = self::make_data_metadata($url);
        if ($datameta !== null) {
            return $datameta;
        }

        // Same-site forum-style activities (mod/forum, mod/hsuforum ...).
        $forummeta = self::make_forum_metadata($url);
        if ($forummeta !== null) {
            return $forummeta;
        }

        // Same-site user profile pages.
        $usermeta = self::make_user_metadata($url);
        if ($usermeta !== null) {
            return $usermeta;
        }

        if (!self::is_allowed_url($url)) {
            $result['error'] = 'blocked';
            return $result;
        }

        $parsed = parse_url($url);
        $domain = strtolower((string)($parsed['host'] ?? ''));

        // 1. Cheap HEAD request to learn the content type before downloading anything.
        $head = self::request($url, true);
        $status = (int)($head['status'] ?? 0);
        $headtype = strtolower((string)($head['headers']['Content-Type'] ?? ''));
        $headtype = self::clean_mimetype($headtype);

        $result['mimetype'] = $headtype;

        // 2. Early classification for documents / images / videos.
        switch (true) {
            case self::is_document_mimetype($headtype) || self::is_document_extension($url):
                $result['type'] = 'document';
                $result['success'] = true;
                $result['url'] = self::final_url((string)($head['effective'] ?? ''), $url);
                $result['filename'] = self::document_filename($url);
                $contentlength = (int)($head['contentlength'] ?? 0);
                if ($contentlength > 0) {
                    $result['filesize'] = $contentlength;
                    $result['filesize_formatted'] = self::format_bytes($contentlength);
                }
                return $result;

            case $headtype !== '' && strpos($headtype, 'image/') === 0:
                $result['type'] = 'image';
                $result['success'] = true;
                $result['url'] = self::final_url((string)($head['effective'] ?? ''), $url);
                $result['title'] = self::document_filename($url);
                $contentlength = (int)($head['contentlength'] ?? 0);
                if ($contentlength > 0) {
                    $result['filesize'] = $contentlength;
                    $result['filesize_formatted'] = self::format_bytes($contentlength);
                }
                return $result;

            case in_array($domain, [
                'www.youtube.com', 'youtu.be', 'youtube.com',
                'vimeo.com', 'www.vimeo.com',
            ], true):
                if ($status === 200 || $status === 0) {
                    return self::fetch_oembed($url, $result);
                }
        }

        // 3. Anything left is treated as a potential HTML page – download a
        //    bounded body and parse Open Graph tags.
        if ($headtype === '' || $headtype === 'text/html' || strpos($headtype, 'html') !== false) {
            $get = self::request($url, false);
            $body = (string)($get['body'] ?? '');
            $status = (int)($get['status'] ?? 0);
            $finaltype = strtolower((string)($get['headers']['Content-Type'] ?? ''));
            $finaltype = self::clean_mimetype($finaltype);

            if ($status >= 200 && $status < 300) {
                // The URL turned out to be a binary asset after all.
                if (self::is_document_mimetype($finaltype) || self::is_document_extension($url)) {
                    $result['type'] = 'document';
                    $result['success'] = true;
                    $result['mimetype'] = $finaltype;
                    $result['filename'] = self::document_filename($url);
                    return $result;
                }
                if (strpos($finaltype, 'image/') === 0) {
                    $result['type'] = 'image';
                    $result['success'] = true;
                    $result['mimetype'] = $finaltype;
                    $result['title'] = self::document_filename($url);
                    return $result;
                }

                $finalurl = self::final_url((string)($get['effective'] ?? ''), $url);

                // Logged-in-only Moodle pages redirect anonymous requests to
                // the site login screen. When that happens the parsed HTML is
                // the login page itself ("Log in to the site | Sitename"), so
                // try to rebuild the metadata for the original same-site URL
                // from the database; if that fails, ignore the login HTML and
                // fall back to a plain link card instead of the login title.
                $loginpage = self::is_login_page($finalurl);
                if ($loginpage) {
                    $sitemeta = self::make_same_site_page_metadata($url);
                    if ($sitemeta !== null) {
                        return $sitemeta;
                    }
                }

                $meta = $loginpage ? [] : self::parse_html($body, $finalurl);
                if (!empty($meta['title']) || !empty($meta['description']) || !empty($meta['image'])) {
                    $result['success'] = true;
                    $result['type'] = 'web';
                    $result['url'] = $finalurl;
                    $result['title'] = $meta['title'];
                    $result['description'] = $meta['description'];
                    $result['image'] = $meta['image'];
                    $result['sitename'] = $meta['sitename'];
                    $result['domain'] = self::display_domain($finalurl);
                    return $result;
                }
            }

            $result['success'] = true;
            $result['type'] = 'link';
            // When the anonymous fetch was redirected to the site login screen
            // keep the original pasted URL instead of pointing the card at the
            // login page itself.
            $result['url'] = $loginpage ? $url : self::final_url((string)($get['effective'] ?? ''), $url);
            $result['domain'] = self::display_domain($result['url']);
            return $result;
        }

        // 4. Fallback: keep the plain link.
        $result['success'] = true;
        $result['type'] = 'link';
        $result['url'] = self::final_url((string)($head['effective'] ?? ''), $url);
        $result['domain'] = self::display_domain($result['url']);
        return $result;
    }

    /**
     * Perform an HTTP request using PHP's native cURL extension.
     *
     * We deliberately do NOT use Moodle's curl helper class here: its class
     * name and namespace differ across releases (global \curl in some versions,
     * \core\curl in others), so depending on it makes this plugin fragile.
     * curl_init() exists on every PHP build that has the cURL extension.
     *
     * Redirects are followed manually, one hop at a time, and every hop is
     * re-validated with is_allowed_url() so the SSRF protections stay in force
     * and no request ever runs with leftover HEAD/NOBODY options.
     *
     * @param string $url
     * @param bool $head If true, issue a HEAD request instead of a GET.
     * @return array Keys: body, status, headers, effective, contentlength.
     */
    protected static function request(string $url, bool $head = false): array {
        $result = [
            'body' => '',
            'status' => 0,
            'headers' => [],
            'effective' => $url,
            'contentlength' => 0,
        ];

        if (!function_exists('curl_init')) {
            // cURL extension not available – degrade to a plain link upstream.
            return $result;
        }

        $current = $url;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            if (!self::is_allowed_url($current)) {
                break;
            }

            $responseheaders = [];
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $current,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_NOBODY => $head,
                CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
                CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; Moodle local_mention/1.0)',
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_HEADERFUNCTION => function ($ch, $header) use (&$responseheaders) {
                    $parts = explode(':', $header, 2);
                    if (count($parts) === 2) {
                        $responseheaders[trim($parts[0])] = trim($parts[1]);
                    }
                    return strlen($header);
                },
            ]);

            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $info = curl_getinfo($ch);
            curl_close($ch);

            if ($errno !== 0) {
                break;
            }

            $status = (int)($info['http_code'] ?? 0);
            $effective = (string)($info['url'] ?? $current);

            // Follow redirects manually so the next hop can be validated too.
            $location = $responseheaders['Location'] ?? ($responseheaders['location'] ?? '');
            if (in_array($status, [301, 302, 303, 307, 308], true) && $location !== '') {
                $next = self::to_absolute_url($location, $effective);
                if ($next === '' || $next === $current) {
                    break;
                }
                $current = $next;
                if ($status === 303) {
                    // 303 See Other: the follow-up must always be a GET.
                    $head = false;
                }
                continue;
            }

            $result = [
                'body' => is_string($body) ? $body : '',
                'status' => $status,
                'headers' => $responseheaders,
                'effective' => $effective,
                'contentlength' => (int)($info['download_content_length'] ?? 0),
            ];
            return $result;
        }

        return $result;
    }

    /**
     * Resolve a Moodle-internal course URL directly from the database.
     *
     * When the link points at the local Moodle site (course/view.php) we must
     * not fetch it with an unauthenticated HTTP request - Moodle would just
     * redirect to the login page. Instead we build the card data from the
     * course record, after checking that the current user may actually access
     * the course. Returns null when the URL is not a reachable course page.
     *
     * @param string $url
     * @return array|null The standardised preview data, or null if not handled.
     */
    protected static function make_course_metadata(string $url): ?array {
        global $CFG;

        $parsed = parse_url($url);
        if ($parsed === false || empty($parsed['host']) || empty($parsed['path'])) {
            return null;
        }

        // Only URLs of this very Moodle site are matched.
        $sitehost = strtolower((string)parse_url((string)$CFG->wwwroot, PHP_URL_HOST));
        if ($sitehost === '' || strtolower($parsed['host']) !== $sitehost) {
            return null;
        }
        // Ignore the default ports so http(s) mixed links still match.
        $sitepath = strtolower(rtrim((string)parse_url((string)$CFG->wwwroot, PHP_URL_PATH), '/'));
        $path = rtrim(strtolower($parsed['path']), '/');
        if ($path !== $sitepath . '/course/view.php') {
            return null;
        }

        $id = 0;
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            $id = (int)($query['id'] ?? 0);
        }
        if ($id <= 0) {
            return null;
        }

        try {
            $course = get_course($id);
        } catch (\dml_missing_record_exception $e) {
            return null;
        }

        // Never leak info about courses the current user cannot see.
        $context = \context_course::instance($course->id);
        if (!has_capability('moodle/course:view', $context)) {
            return null;
        }
        if (!can_access_course($course)) {
            return null;
        }

        $result = [
            'success' => true,
            'error' => '',
            'type' => 'course',
            'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'title' => format_string($course->fullname, true, ['context' => $context]),
            'description' => '',
            'image' => '',
            'sitename' => self::site_name(),
            'domain' => self::display_domain($url),
            'filename' => '',
            'filesize' => 0,
            'filesize_formatted' => '',
            'mimetype' => 'text/html',
        ];

        // Course summary, converted to plain text and bounded.
        $summary = trim((string)($course->summary ?? ''));
        if ($summary !== '') {
            $plain = content_to_text($summary, (int)($course->summaryformat ?? FORMAT_MOODLE));
            $plain = preg_replace('/\s+/u', ' ', (string)$plain);
            $plain = trim($plain);
            if ($plain !== '') {
                $result['description'] = shorten_text($plain, 300);
            }
        }

        // Course image (set in Course settings > Course image).
        $courseimage = \core_course\external\course_summary_exporter::get_course_image($course);
        if ($courseimage) {
            $result['image'] = (string)$courseimage;
        }

        return $result;
    }

    /**
     * Resolve a record page of the local Database activity (mod/data) directly
     * from the database.
     *
     * Like course links, a mod/data/view.php page cannot be fetched by an
     * unauthenticated request - Moodle redirects anonymous visitors to the
     * login page. We therefore build the card data straight from the record
     * row, using the value of the first text field as the title, and only when
     * the current user may actually see the record. Returns null when the URL
     * is not such a reachable record page.
     *
     * @param string $url
     * @return array|null The standardised preview data, or null if not handled.
     */
    protected static function make_data_metadata(string $url): ?array {
        global $CFG, $DB;

        $parsed = parse_url($url);
        if ($parsed === false || empty($parsed['host']) || empty($parsed['path'])) {
            return null;
        }

        // Only URLs of this very Moodle site are matched.
        $sitehost = strtolower((string)parse_url((string)$CFG->wwwroot, PHP_URL_HOST));
        if ($sitehost === '' || strtolower($parsed['host']) !== $sitehost) {
            return null;
        }
        $sitepath = strtolower(rtrim((string)parse_url((string)$CFG->wwwroot, PHP_URL_PATH), '/'));
        $path = rtrim(strtolower($parsed['path']), '/');
        if ($path !== $sitepath . '/mod/data/view.php') {
            return null;
        }

        $d = 0;
        $rid = 0;
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            $d = (int)($query['d'] ?? 0);
            $rid = (int)($query['rid'] ?? 0);
        }
        // A record page must reference both the database instance and a record.
        if ($d <= 0 || $rid <= 0) {
            return null;
        }

        // The requested record must belong to the given database.
        $record = $DB->get_record('data_records', ['id' => $rid]);
        if ($record === false || (int)$record->dataid !== $d) {
            return null;
        }

        // Only fetchable when the activity itself is on a course we can see.
        $data = $DB->get_record('data', ['id' => $d]);
        if ($data === false) {
            return null;
        }
        $cm = get_coursemodule_from_instance('data', $data->id);
        if ($cm === false) {
            return null;
        }
        $course = get_course((int)$cm->course);
        $context = \context_module::instance((int)$cm->id);

        // Mirror mod/data/view.php access checks (except full login flow).
        if (!has_capability('mod/data:viewentry', $context)) {
            return null;
        }
        if (!can_access_course($course)) {
            return null;
        }

        // Record-level visibility: approval, groups, own entries.
        require_once($CFG->dirroot . '/mod/data/locallib.php');
        $currentgroup = groups_get_activity_group($cm, true);
        $canmanageentries = has_capability('mod/data:manageentries', $context);
        if (!data_can_view_record($data, $record, $currentgroup, $canmanageentries)) {
            return null;
        }

        $result = [
            'success' => true,
            'error' => '',
            'type' => 'database',
            'url' => (new \moodle_url('/mod/data/view.php', ['d' => $data->id, 'rid' => $record->id]))->out(false),
            'title' => $data->name,
            'description' => '',
            'image' => '',
            'sitename' => self::site_name(),
            'domain' => self::display_domain($url),
            'filename' => '',
            'filesize' => 0,
            'filesize_formatted' => '',
            'mimetype' => 'text/html',
        ];

        // Title: the value of the first text field of the record, ordered by
        // field creation. Fall back to the database activity name when missing.
        $fields = $DB->get_records('data_fields', ['dataid' => $data->id], 'id ASC', 'id, type');
        foreach ($fields as $field) {
            if (($field->type ?? '') !== 'text') {
                continue;
            }
            $content = $DB->get_field('data_content', 'content', [
                'fieldid' => (int)$field->id,
                'recordid' => (int)$record->id,
            ]);
            $content = trim((string)$content);
            if ($content !== '') {
                $plain = content_to_text($content, FORMAT_HTML);
                $plain = preg_replace('/\s+/u', ' ', (string)$plain);
                $plain = trim($plain);
                if ($plain !== '') {
                    $result['title'] = shorten_text($plain, 300);
                }
                break;
            }
        }

        // Description: database activity intro, as plain text.
        $intro = trim((string)($data->intro ?? ''));
        if ($intro !== '') {
            $plain = content_to_text($intro, (int)($data->introformat ?? FORMAT_MOODLE));
            $plain = preg_replace('/\s+/u', ' ', (string)$plain);
            $plain = trim($plain);
            if ($plain !== '') {
                $result['description'] = shorten_text($plain, 300);
            }
        }

        return $result;
    }

    /**
     * Resolve a forum-style activity page (mod/forum, mod/hsuforum ...) directly
     * from the database.
     *
     * Forum pages funnel anonymous visitors to the login screen, so they are
     * treated like course and database links: the card data is built from the
     * course module, using the discussion subject (when the URL includes one)
     * or the activity name as the title. Both URL shapes are accepted:
     * view.php?id=X[&d=Y] listing pages and discuss.php?d=X discussion pages.
     * Returns null when the URL is not a reachable forum page.
     *
     * @param string $url
     * @return array|null The standardised preview data, or null if not handled.
     */
    protected static function make_forum_metadata(string $url): ?array {
        global $CFG, $DB;

        $parsed = parse_url($url);
        if ($parsed === false || empty($parsed['host']) || empty($parsed['path'])) {
            return null;
        }

        // Only URLs of this very Moodle site are matched.
        $sitehost = strtolower((string)parse_url((string)$CFG->wwwroot, PHP_URL_HOST));
        if ($sitehost === '' || strtolower($parsed['host']) !== $sitehost) {
            return null;
        }
        $sitepath = strtolower(rtrim((string)parse_url((string)$CFG->wwwroot, PHP_URL_PATH), '/'));
        $path = rtrim(strtolower($parsed['path']), '/');

        $modname = '';
        $script = '';
        if ($path === $sitepath . '/mod/forum/view.php') {
            $modname = 'forum';
            $script = 'view';
        } else if ($path === $sitepath . '/mod/hsuforum/view.php') {
            $modname = 'hsuforum';
            $script = 'view';
        } else if ($path === $sitepath . '/mod/forum/discuss.php') {
            $modname = 'forum';
            $script = 'discuss';
        } else if ($path === $sitepath . '/mod/hsuforum/discuss.php') {
            $modname = 'hsuforum';
            $script = 'discuss';
        } else {
            return null;
        }

        $id = 0;
        $discid = 0;
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            $id = (int)($query['id'] ?? 0);
            $discid = (int)($query['d'] ?? 0);
        }

        // A discussion page resolves through the discussion id, a listing page
        // through the course module id.
        try {
            if ($script === 'discuss') {
                if ($discid <= 0) {
                    return null;
                }
                $discussion = $DB->get_record($modname . '_discussions', ['id' => $discid]);
                if ($discussion === false) {
                    return null;
                }
                $forumid = (int)($discussion->forum ?? 0);
                if ($forumid <= 0) {
                    return null;
                }
                $cm = get_coursemodule_from_instance($modname, $forumid, (int)($discussion->course ?? 0));
                if ($cm === false) {
                    return null;
                }
            } else {
                if ($id <= 0) {
                    return null;
                }
                $cm = get_coursemodule_from_id($modname, $id);
                if ($cm === false) {
                    return null;
                }
                $discussion = false;
                if ($discid > 0) {
                    $discussion = $DB->get_record($modname . '_discussions', ['id' => $discid]);
                }
            }
        } catch (\dml_exception $e) {
            return null;
        }
        if ($cm === null) {
            return null;
        }

        $context = \context_module::instance((int)$cm->id);
        $course = get_course((int)$cm->course);

        // Mirror view.php access checks (except full login flow).
        if (!has_capability("mod/$modname:viewdiscussion", $context)) {
            return null;
        }
        if (!can_access_course($course)) {
            return null;
        }

        try {
            $instance = $DB->get_record($modname, ['id' => (int)$cm->instance]);
        } catch (\dml_exception $e) {
            $instance = false;
        }
        if ($instance === false) {
            return null;
        }

        // Discussion subject when the URL targets a specific discussion.
        $subject = '';
        if ($discussion !== false && $discussion !== null) {
            $subject = trim((string)($discussion->name ?? ''));
        }

        $result = [
            'success' => true,
            'error' => '',
            'type' => 'forum',
            'url' => $script === 'discuss'
                ? (new \moodle_url('/mod/' . $modname . '/discuss.php', ['d' => $discid]))->out(false)
                : (new \moodle_url('/mod/' . $modname . '/view.php', ['id' => $cm->id]))->out(false),
            'title' => $subject !== ''
                ? shorten_text($subject, 300)
                : format_string($instance->name, true, ['context' => $context]),
            'description' => '',
            'image' => '',
            'sitename' => self::site_name(),
            'domain' => self::display_domain($url),
            'filename' => '',
            'filesize' => 0,
            'filesize_formatted' => '',
            'mimetype' => 'text/html',
        ];

        // A listing page URL that points at a discussion keeps both parameters.
        if ($subject !== '' && $script !== 'discuss') {
            $result['url'] = (new \moodle_url('/mod/' . $modname . '/view.php', [
                'id' => $cm->id,
                'd' => (int)$discid,
            ]))->out(false);
        }

        // Forum intro as description, converted to plain text and bounded.
        $intro = trim((string)($instance->intro ?? ''));
        if ($intro !== '') {
            $plain = content_to_text($intro, (int)($instance->introformat ?? FORMAT_MOODLE));
            $plain = preg_replace('/\s+/u', ' ', (string)$plain);
            $plain = trim($plain);
            if ($plain !== '') {
                $result['description'] = shorten_text($plain, 300);
            }
        }

        return $result;
    }

    /**
     * Resolve a user profile page (user/profile.php, user/view.php) directly
     * from the database.
     *
     * Profile pages too bounce anonymous visitors to the login screen, so the
     * card is built from the user record - avatar as the thumbnail - and only
     * when the current user is allowed to view that profile. Returns null when
     * the URL is not a reachable profile page.
     *
     * @param string $url
     * @return array|null The standardised preview data, or null if not handled.
     */
    protected static function make_user_metadata(string $url): ?array {
        global $CFG;

        $parsed = parse_url($url);
        if ($parsed === false || empty($parsed['host']) || empty($parsed['path'])) {
            return null;
        }

        // Only URLs of this very Moodle site are matched.
        $sitehost = strtolower((string)parse_url((string)$CFG->wwwroot, PHP_URL_HOST));
        if ($sitehost === '' || strtolower($parsed['host']) !== $sitehost) {
            return null;
        }
        $sitepath = strtolower(rtrim((string)parse_url((string)$CFG->wwwroot, PHP_URL_PATH), '/'));
        $path = rtrim(strtolower($parsed['path']), '/');
        if ($path !== $sitepath . '/user/profile.php' && $path !== $sitepath . '/user/view.php') {
            return null;
        }

        $id = 0;
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
            $id = (int)($query['id'] ?? 0);
        }
        if ($id <= 0) {
            return null;
        }

        // Profile pages reject missing, deleted or suspended users.
        $user = \core_user::get_user($id);
        if ($user === false) {
            return null;
        }
        if ((int)$user->deleted !== 0 || (int)$user->suspended !== 0) {
            return null;
        }

        require_once($CFG->dirroot . '/user/lib.php');
        if (!user_can_view_profile($user)) {
            return null;
        }

        $result = [
            'success' => true,
            'error' => '',
            'type' => 'user',
            'url' => (new \moodle_url('/user/profile.php', ['id' => $user->id]))->out(false),
            'title' => fullname($user),
            'description' => '',
            'image' => '',
            'sitename' => self::site_name(),
            'domain' => self::display_domain($url),
            'filename' => '',
            'filesize' => 0,
            'filesize_formatted' => '',
            'mimetype' => 'text/html',
        ];

        // Profile description, converted to plain text and bounded.
        $description = trim((string)($user->description ?? ''));
        if ($description !== '') {
            $plain = content_to_text($description, (int)($user->descriptionformat ?? FORMAT_MOODLE));
            $plain = preg_replace('/\s+/u', ' ', (string)$plain);
            $plain = trim($plain);
            if ($plain !== '') {
                $result['description'] = shorten_text($plain, 300);
            }
        }

        // Avatar thumbnail. The user/icon pluginfile handler always answers,
        // falling back to the theme silhouette when no picture is set.
        $usercontext = \context_user::instance($user->id);
        $result['image'] = (string)new \moodle_url('/pluginfile.php', [
            $usercontext->id,
            'user',
            'icon',
            'boost',
            'f2',
        ]);

        return $result;
    }

    /**
     * Human readable site name (the Moodle site fullname), falling back to
     * the bare domain when it cannot be determined.
     *
     * @return string
     */
    protected static function site_name(): string {
        global $SITE;
        if (isset($SITE) && !empty($SITE->fullname)) {
            $name = trim((string)$SITE->fullname);
            if ($name !== '') {
                return format_string($name);
            }
        }
        global $CFG;
        return self::display_domain((string)$CFG->wwwroot);
    }

    /**
     * Whether a URL (after following redirects) is the site login page.
     *
     * Moodle sends anonymous visitors of protected pages to /login/index.php.
     * The detached HTTP fetch used by this service never carries the user's
     * session, so every same-site page that requires authentication lands
     * here - which is why the plain fetch would otherwise return the generic
     * "Log in to the site | Sitename" title.
     *
     * @param string $finalurl The effective URL a request ended up at.
     * @return bool
     */
    protected static function is_login_page(string $finalurl): bool {
        $parsed = parse_url($finalurl);
        if ($parsed === false) {
            return false;
        }
        global $CFG;
        $sitepath = strtolower(rtrim((string)parse_url((string)$CFG->wwwroot, PHP_URL_PATH), '/'));
        $path = rtrim(strtolower((string)($parsed['path'] ?? '')), '/');

        // Standard login page, both with a wwwroot subdirectory and at root.
        return $path === $sitepath . '/login/index.php'
            || $path === $sitepath . '/login'
            || strpos($path, '/login/index.php') !== false;
    }

    /**
     * Resolve common same-site pages that are hidden behind the login screen
     * directly from the database.
     *
     * Only invoked when the current user IS logged in (the card is rendered in
     * their session); it covers the generic layouts of private Moodle pages:
     * activity pages mod/{modname}/view.php?id=N, activity indexes
     * mod/{modname}/index.php?id=N and course enrolment pages
     * enrol/index.php?id=N. Returns null when the URL is not one of these, so
     * the caller falls back to the plain anonymous fetch.
     *
     * @param string $url
     * @return array|null The standardised preview data, or null if not handled.
     */
    protected static function make_same_site_page_metadata(string $url): ?array {
        global $CFG, $DB;

        if (!isloggedin() || isguestuser()) {
            return null;
        }

        $parsed = parse_url($url);
        if ($parsed === false || empty($parsed['host']) || empty($parsed['path'])) {
            return null;
        }

        // Only URLs of this very Moodle site are matched.
        $sitehost = strtolower((string)parse_url((string)$CFG->wwwroot, PHP_URL_HOST));
        if ($sitehost === '' || strtolower($parsed['host']) !== $sitehost) {
            return null;
        }
        $sitepath = strtolower(rtrim((string)parse_url((string)$CFG->wwwroot, PHP_URL_PATH), '/'));
        $path = rtrim(strtolower($parsed['path']), '/');

        $query = [];
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $query);
        }

        // Course enrolment pages: /enrol/index.php?id=N.
        if ($path === $sitepath . '/enrol/index.php') {
            $courseid = (int)($query['id'] ?? 0);
            if ($courseid <= 0) {
                return null;
            }
            try {
                $course = get_course($courseid);
            } catch (\dml_missing_record_exception $e) {
                return null;
            }
            // Mirror the checks of enrol/index.php itself: visible courses are
            // shown to every logged-in user, hidden ones only to those allowed.
            $context = \context_course::instance($course->id);
            if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
                return null;
            }
            $description = '';
            $summary = trim((string)($course->summary ?? ''));
            if ($summary !== '') {
                $plain = content_to_text($summary, (int)($course->summaryformat ?? FORMAT_MOODLE));
                $plain = preg_replace('/\s+/u', ' ', (string)$plain);
                $plain = trim($plain);
                if ($plain !== '') {
                    $description = shorten_text($plain, 300);
                }
            }
            return self::same_site_page_result($url, $path, $query, format_string(
                $course->fullname,
                true,
                ['context' => $context]
            ), $description);
        }

        // Course showcase detail pages of the vitrina family
        // /blocks/{block}/detail.php?id=N (the id is a course id). Like course
        // links these pages send anonymous visitors to the login screen, so
        // rebuild the data from the course record. If the id is not a course
        // (a block detail page with different semantics) get_course() throws
        // and the URL falls back to the plain link card.
        if (preg_match('#^' . preg_quote($sitepath, '#') . '/blocks/[a-z0-9_]+/detail\.php$#', $path) === 1) {
            $courseid = (int)($query['id'] ?? 0);
            if ($courseid <= 0) {
                return null;
            }
            try {
                $course = get_course($courseid);
            } catch (\dml_missing_record_exception $e) {
                return null;
            }
            $context = \context_course::instance($course->id);
            if (!has_capability('moodle/course:view', $context) || !can_access_course($course)) {
                return null;
            }
            $description = '';
            $summary = trim((string)($course->summary ?? ''));
            if ($summary !== '') {
                $plain = content_to_text($summary, (int)($course->summaryformat ?? FORMAT_MOODLE));
                $plain = preg_replace('/\s+/u', ' ', (string)$plain);
                $plain = trim($plain);
                if ($plain !== '') {
                    $description = shorten_text($plain, 300);
                }
            }
            return self::same_site_page_result($url, $path, $query, format_string(
                $course->fullname,
                true,
                ['context' => $context]
            ), $description, 'course');
        }

        // Activity module pages; the module name in the first path segment is
        // the plugin shortname, not the module fullname. Covers view.php,
        // index.php, review.php, attempt.php and other protected action pages
        // of the activity plugins.
        if (preg_match('#^' . preg_quote($sitepath, '#') . '/mod/([a-z0-9_]+)/[a-z0-9_]+\.php$#', $path, $m)) {
            $modname = $m[1];
            if (!\core_component::is_valid_plugin_name('mod', $modname)) {
                return null;
            }

            // An activity "index" page /mod/x/index.php?id=N takes a course id,
            // while a "view" page /mod/x/view.php?id=N takes a course module id.
            // Other action pages identify the course module through cmid= or,
            // less commonly, attempt=/id= for the instance itself.
            $instanceid = (int)($query['id'] ?? 0);
            if (preg_match('#/mod/[^/]+/index\.php$#', $path) === 1) {
                if ($instanceid <= 0) {
                    return null;
                }
                try {
                    $course = get_course($instanceid);
                } catch (\dml_missing_record_exception $e) {
                    return null;
                }
                $context = \context_course::instance($course->id);
                if (!has_capability('moodle/course:view', $context) || !can_access_course($course)) {
                    return null;
                }
                $description = '';
                $summary = trim((string)($course->summary ?? ''));
                if ($summary !== '') {
                    $plain = content_to_text($summary, (int)($course->summaryformat ?? FORMAT_MOODLE));
                    $plain = preg_replace('/\s+/u', ' ', (string)$plain);
                    $plain = trim($plain);
                    if ($plain !== '') {
                        $description = shorten_text($plain, 300);
                    }
                }
                return self::same_site_page_result($url, $path, $query, format_string(
                    $course->fullname,
                    true,
                    ['context' => $context]
                ), $description);
            }

            // Resolve the course module id. Most pages use cmid= directly;
            // older view.php style uses id=. A few pages pass neither and only
            // reference the instance through attempt=, but that is plugin
            // specific, so such URLs simply fall through to a plain link card.
            $cmid = (int)($query['cmid'] ?? 0);
            if ($cmid <= 0 && $instanceid > 0) {
                $cmid = $instanceid;
            }
            if ($cmid <= 0) {
                return null;
            }
            $cm = get_coursemodule_from_id($modname, $cmid);
            if ($cm === false) {
                return null;
            }
            $context = \context_module::instance((int)$cm->id);
            if ((int)$cm->visible === 0) {
                return null;
            }
            try {
                $course = get_course((int)$cm->course);
            } catch (\dml_missing_record_exception $e) {
                return null;
            }
            if (!can_access_course($course)) {
                return null;
            }

            $title = (string)($cm->name ?? '');
            $description = '';
            try {
                $instance = $DB->get_record($modname, ['id' => (int)$cm->instance]);
            } catch (\dml_exception $e) {
                $instance = false;
            }
            if ($instance !== false) {
                $name = trim((string)($instance->name ?? ''));
                if ($name !== '') {
                    $title = $name;
                }
                $intro = trim((string)($instance->intro ?? ''));
                if ($intro !== '') {
                    $plain = content_to_text($intro, (int)($instance->introformat ?? FORMAT_MOODLE));
                    $plain = preg_replace('/\s+/u', ' ', (string)$plain);
                    $plain = trim($plain);
                    if ($plain !== '') {
                        $description = shorten_text($plain, 300);
                    }
                }
            }
            if ($title === '') {
                $title = get_string('modulename', 'mod_' . $modname);
            }

            return self::same_site_page_result($url, $path, $query, format_string(
                $title,
                true,
                ['context' => $context]
            ), $description);
        }

        return null;
    }

    /**
     * Layout helper for the generic same-site page resolver.
     *
     * @param string $url     The original pasted URL.
     * @param string $path    The canonical path kept for the card link.
     * @param array  $query   Query params kept for the card link.
     * @param string $title
     * @param string $description
     * @param string $type    Card type, defaults to 'web' (globe icon).
     * @return array
     */
    protected static function same_site_page_result(string $url, string $path, array $query, string $title,
            string $description, string $type = 'web'): array {
        return [
            'success' => true,
            'error' => '',
            'type' => $type,
            'url' => $path . (!empty($query) ? '?' . http_build_query($query) : ''),
            'title' => $title,
            'description' => $description,
            'image' => '',
            'sitename' => self::site_name(),
            'domain' => self::display_domain($url),
            'filename' => '',
            'filesize' => 0,
            'filesize_formatted' => '',
            'mimetype' => 'text/html',
        ];
    }

    /**
     * SSRF protection: only public http(s) ressources may be fetched.
     *
     * @param string $url
     * @return bool
     */
    protected static function is_allowed_url(string $url): bool {
        $parsed = parse_url($url);
        if ($parsed === false || empty($parsed['host'])) {
            return false;
        }

        $scheme = strtolower((string)($parsed['scheme'] ?? ''));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return false;
        }

        // Only standard web ports.
        $port = $parsed['port'] ?? null;
        if ($port !== null && (int)$port !== 80 && (int)$port !== 443) {
            $ports = $scheme === 'https' ? [443] : [80];
            if (!in_array((int)$port, $ports, true)) {
                return false;
            }
        }

        $host = strtolower($parsed['host']);

        // Never allow obvious private hostnames regardless of DNS records.
        if ($host === 'localhost'
            || $host === 'localhost.localdomain'
            || $host === 'ip6-localhost'
            || strpos($host, '.localhost') !== false
            || strpos($host, '.local') !== false
            || strpos($host, '.home.arpa') !== false
            || substr_count($host, '.') === 0) {
            return false;
        }

        // Raw IP literals are checked directly; hostnames are resolved first.
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return self::is_public_ip($host);
        }

        $resolved = self::resolve_host_ips($host);
        if (empty($resolved)) {
            return false;
        }
        foreach ($resolved as $ip) {
            if (!self::is_public_ip($ip)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Resolve a hostname to all its IP addresses (IPv4 and IPv6).
     *
     * @param string $host
     * @return array
     */
    protected static function resolve_host_ips(string $host): array {
        $ips = [];

        $dns4 = dns_get_record($host, DNS_A);
        foreach ($dns4 as $record) {
            if (!empty($record['ip'])) {
                $ips[] = $record['ip'];
            }
        }
        $dns6 = dns_get_record($host, DNS_AAAA);
        foreach ($dns6 as $record) {
            if (!empty($record['ipv6'])) {
                $ips[] = $record['ipv6'];
            }
        }

        // Fall back to gethostbyname() when the DNS extension did not answer.
        if (empty($ips)) {
            $ip4 = gethostbyname($host);
            if ($ip4 !== '' && filter_var($ip4, FILTER_VALIDATE_IP)) {
                $ips[] = $ip4;
            }
        }

        return array_values(array_unique($ips));
    }

    /**
     * Whether an IP is a globally routable public address.
     *
     * Blocks loopback, private, link-local, CGNAT, multicast, reserved and
     * documentation ranges for both IPv4 and IPv6.
     *
     * @param string $ip
     * @return bool
     */
    protected static function is_public_ip(string $ip): bool {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $a = (int)$parts[0];
            $b = (int)$parts[1];

            // 0.0.0.0/8 "this network".
            if ($a === 0) {
                return false;
            }
            // 10.0.0.0/8.
            if ($a === 10) {
                return false;
            }
            // 100.64.0.0/10 CGNAT.
            if ($a === 100 && $b >= 64 && $b <= 127) {
                return false;
            }
            // 127.0.0.0/8 loopback.
            if ($a === 127) {
                return false;
            }
            // 169.254.0.0/16 link-local.
            if ($a === 169 && $b === 254) {
                return false;
            }
            // 172.16.0.0/12.
            if ($a === 172 && $b >= 16 && $b <= 31) {
                return false;
            }
            // 192.0.0.0/24 IETF protocol assignments, 192.0.2.0/24 TEST-NET-1.
            if ($a === 192 && $b === 0 && (int)$parts[2] <= 2) {
                return false;
            }
            // 192.168.0.0/16.
            if ($a === 192 && $b === 168) {
                return false;
            }
            // 198.18.0.0/15 benchmarking.
            if ($a === 198 && ($b === 18 || $b === 19)) {
                return false;
            }
            // 198.51.100.0/24 TEST-NET-2.
            if ($a === 198 && $b === 51 && (int)$parts[2] === 100) {
                return false;
            }
            // 203.0.113.0/24 TEST-NET-3.
            if ($a === 203 && $b === 0 && (int)$parts[2] === 113) {
                return false;
            }
            // 224.0.0.0/4 multicast, 240.0.0.0/4 reserved.
            if ($a >= 224) {
                return false;
            }
            return true;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $binary = inet_pton($ip);
            if ($binary === false) {
                return false;
            }
            $first = $binary[0];
            $second = $binary[1];

            // ::1 loopback.
            if ($ip === '::1') {
                return false;
            }
            // :: unspecified.
            if (trim($ip, ':') === '0') {
                return false;
            }
            // fe80::/10 link-local.
            if ($first === "\xfe" && (ord($second) & 0xC0) === 0x80) {
                return false;
            }
            // fc00::/7 unique local.
            if ((ord($first) & 0xFE) === 0xFC) {
                return false;
            }
            // ff00::/8 multicast.
            if ($first === "\xff") {
                return false;
            }
            // 2001:db8::/32 documentation.
            $bytes = unpack('n', $binary);
            if (($bytes[1] ?? 0) === 0x2001 && (ord($binary[2]) & 0xFF) === 0xDB && $binary[3] === "\x08") {
                return false;
            }
            return true;
        }

        return false;
    }

    /**
     * Try the oEmbed endpoint of a known video platform.
     *
     * @param string $url
     * @param array $result
     * @return array
     */
    protected static function fetch_oembed(string $url, array $result): array {
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));

        $endpoint = '';
        if ($host === 'www.youtube.com' || $host === 'youtube.com' || $host === 'youtu.be') {
            $endpoint = 'https://www.youtube.com/oembed?url=' . urlencode($url) . '&format=json';
        } else if ($host === 'vimeo.com' || $host === 'www.vimeo.com') {
            $endpoint = 'https://vimeo.com/api/oembed.json?url=' . urlencode($url);
        }

        if ($endpoint === '') {
            $result['success'] = true;
            $result['type'] = 'link';
            $result['url'] = $url;
            $result['domain'] = self::display_domain($url);
            return $result;
        }

        $resp = self::request($endpoint, false);
        $status = (int)($resp['status'] ?? 0);
        $json = (string)($resp['body'] ?? '');
        if ($status >= 200 && $status < 300 && $json !== '') {
            $data = json_decode($json, true);
            if (is_array($data)) {
                $result['success'] = true;
                $result['type'] = 'video';
                $result['url'] = $url;
                $result['title'] = (string)($data['title'] ?? '');
                $result['sitename'] = (string)($data['provider_name'] ?? '');
                $result['image'] = (string)($data['thumbnail_url'] ?? '');
                $result['domain'] = self::display_domain($url);
                return $result;
            }
        }

        // oEmbed failed – degrade to a plain link instead of a broken card.
        $result['success'] = true;
        $result['type'] = 'link';
        $result['url'] = $url;
        $result['domain'] = self::display_domain($url);
        return $result;
    }

    /**
     * Parse a HTML document for title / description / image / site name.
     *
     * @param string $html
     * @param string $baseurl
     * @return array
     */
    protected static function parse_html(string $html, string $baseurl): array {
        $meta = [
            'title' => '',
            'description' => '',
            'image' => '',
            'sitename' => '',
        ];

        if (strlen($html) > self::MAX_HTML_BYTES * 2) {
            // Never feed a huge document into DOMDocument.
            $html = substr($html, 0, self::MAX_HTML_BYTES * 2);
        }

        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$loaded) {
            return $meta;
        }

        $xpath = new \DOMXPath($dom);

        // og:title == <title> fallback.
        $metas = $xpath->query('//meta');
        if ($metas !== false) {
            foreach ($metas as $node) {
                $prop = strtolower(trim((string)$node->getAttribute('property')));
                $name = strtolower(trim((string)$node->getAttribute('name')));
                $content = trim((string)$node->getAttribute('content'));
                if ($content === '') {
                    continue;
                }
                switch ($prop) {
                    case 'og:title':
                    case 'twitter:title':
                        if ($meta['title'] === '') {
                            $meta['title'] = $content;
                        }
                        break;
                    case 'og:description':
                    case 'twitter:description':
                        if ($meta['description'] === '') {
                            $meta['description'] = $content;
                        }
                        break;
                    case 'og:image':
                    case 'twitter:image':
                        if ($meta['image'] === '') {
                            $meta['image'] = self::to_absolute_url($content, $baseurl);
                        }
                        break;
                    case 'og:site_name':
                        if ($meta['sitename'] === '') {
                            $meta['sitename'] = $content;
                        }
                        break;
                }
            }
        }

        // <meta name="description"> fallback.
        if ($meta['description'] === '') {
            $metaname = $xpath->query('//meta[@name]');
            if ($metaname !== false) {
                foreach ($metaname as $node) {
                    $name = strtolower(trim((string)$node->getAttribute('name')));
                    if ($name === 'description' && trim((string)$node->getAttribute('content')) !== '') {
                        $meta['description'] = trim((string)$node->getAttribute('content'));
                        break;
                    }
                }
            }
        }

        // <title> tag.
        if ($meta['title'] === '') {
            $titles = $xpath->query('//title');
            if ($titles && $titles->length > 0) {
                $meta['title'] = trim($titles->item(0)->textContent);
            }
        }

        // Truncate excessively long values so the card stays tidy.
        if (\core_text::strlen($meta['title']) > 120) {
            $meta['title'] = \core_text::substr($meta['title'], 0, 117) . '…';
        }
        if (\core_text::strlen($meta['description']) > 240) {
            $meta['description'] = \core_text::substr($meta['description'], 0, 237) . '…';
        }

        return $meta;
    }

    /**
     * Normalise a header mimetype (split parameters such as "; charset=utf-8").
     *
     * @param string $type
     * @return string
     */
    protected static function clean_mimetype(string $type): string {
        $type = trim($type);
        $semi = strpos($type, ';');
        if ($semi !== false) {
            $type = trim(substr($type, 0, $semi));
        }
        return strtolower($type);
    }

    /**
     * Whether a mimetype is a known office/document type.
     *
     * @param string $type
     * @return bool
     */
    protected static function is_document_mimetype(string $type): bool {
        if ($type === '') {
            return false;
        }
        return in_array($type, [
            'application/pdf',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/vnd.openxmlformats-officedocument.presentationml.slideshow',
            'application/vnd.openxmlformats-officedocument.presentationml.template',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.oasis.opendocument.text',
            'application/vnd.oasis.opendocument.presentation',
            'application/vnd.oasis.opendocument.spreadsheet',
            'application/zip',
            'application/x-zip-compressed',
            'application/x-rar-compressed',
            'application/x-7z-compressed',
        ], true);
    }

    /**
     * Whether a URL path looks like a document based on its extension.
     *
     * @param string $url
     * @return bool
     */
    protected static function is_document_extension(string $url): bool {
        $path = (string)parse_url($url, PHP_URL_PATH);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === '') {
            return false;
        }
        return in_array($ext, [
            'pdf', 'ppt', 'pptx', 'pps', 'pptm', 'pot', 'potx',
            'xls', 'xlsx', 'xlsm', 'csv',
            'doc', 'docx', 'docm', 'odt', 'rtf',
            'zip', 'rar', '7z', 'tar', 'gz',
        ], true);
    }

    /**
     * Derive the file name from a URL path.
     *
     * @param string $url
     * @return string
     */
    protected static function document_filename(string $url): string {
        $path = (string)parse_url($url, PHP_URL_PATH);
        $name = basename($path);
        $name = urldecode($name);
        $name = str_replace('_', ' ', $name);
        if ($name === '' || $name === '/' || $name === '.') {
            $name = (string)parse_url($url, PHP_URL_HOST);
        }
        return \core_text::substr($name, 0, 120);
    }

    /**
     * Resolve a possibly relative URL against a base.
     *
     * @param string $url
     * @param string $base
     * @return string
     */
    protected static function to_absolute_url(string $url, string $base): string {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('|^https?://|i', $url)) {
            return $url;
        }
        if (preg_match('|^//|', $url)) {
            $scheme = parse_url($base, PHP_URL_SCHEME);
            return $scheme . ':' . $url;
        }
        if (strpos($url, '#') === 0) {
            return $url;
        }
        $pieces = parse_url($base);
        $port = '';
        if (!empty($pieces['port'])) {
            $port = ':' . $pieces['port'];
        }
        $path = $pieces['path'] ?? '';
        if (isset($pieces['query']) && $url === '') {
            $url = $pieces['path'] . '?' . $pieces['query'];
        }
        if (strpos($url, '/') === 0) {
            return $pieces['scheme'] . '://' . $pieces['host'] . $port . $url;
        }
        $dir = dirname($path);
        if ($dir === '\\') {
            $dir = '/';
        }
        if (substr($dir, -1) !== '/') {
            $dir .= '/';
        }
        return $pieces['scheme'] . '://' . $pieces['host'] . $port . $dir . $url;
    }

    /**
     * The final URL after redirects (or the original when unknown).
     *
     * @param string $effective The effective URL reported by the request.
     * @param string $url The original URL.
     * @return string
     */
    protected static function final_url(string $effective, string $url): string {
        $effective = (string)$effective;
        if ($effective === '' || !preg_match('|^https?://|i', $effective)) {
            $effective = $url;
        }
        // Strip fragment (never included in HTTP requests anyway).
        $clean = explode('#', $effective, 2)[0];
        return $clean === '' ? $url : $clean;
    }

    /**
     * A human friendly domain label (strips leading www.).
     *
     * @param string $url
     * @return string
     */
    protected static function display_domain(string $url): string {
        $host = (string)parse_url($url, PHP_URL_HOST);
        $host = strtolower($host);
        if (strpos($host, 'www.') === 0) {
            $host = substr($host, 4);
        }
        return $host;
    }

    /**
     * Format a byte count into a readable size.
     *
     * @param int $bytes
     * @return string
     */
    protected static function format_bytes(int $bytes): string {
        if ($bytes <= 0) {
            return '';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $value = (float)$bytes;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }
        if ($i === 0) {
            return (string)round($value) . ' B';
        }
        return number_format($value, 1) . ' ' . $units[$i];
    }
}