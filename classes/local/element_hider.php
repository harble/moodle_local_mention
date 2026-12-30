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

namespace local_mention\local;

defined('MOODLE_INTERNAL') || die();

/**
 * Parses the "hide page elements" rules and computes which CSS selectors
 * should be hidden for the current user.
 *
 * Rule format (one per line):
 *   <roles> | <css selector> | <note>
 *
 * - <roles> is a comma separated (Chinese or English) list of role local
 *   names (the "Custom full name" configured when editing a role). The
 *   keyword ALL (case-insensitive) or an empty value hides the element for
 *   every user except site administrators.
 * - When roles are given, the rule matches only when the user's global
 *   highest archetype level is equal to or lower than the highest archetype
 *   level of the listed roles. The user level is computed over every role
 *   they hold anywhere (ANYCONTEXT semantics, mirroring Boost Union smart
 *   menus), which stops a higher ranking user (e.g. an administrator) from
 *   being hidden merely because they also hold a lower role somewhere (e.g.
 *   a student enrolment inside one single course).
 * - Site administrators are always exempt from every rule, including ALL.
 * - Roles without a known archetype (custom roles) default to the
 *   editingteacher level.
 * - The trailing <note> is only for administration readability and takes no
 *   part in the hiding decision.
 *
 * @package    local_mention
 * @copyright  2026 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class element_hider {

    /** Configuration key holding the rule textarea content. */
    const CONFIG_KEY = 'element_hider_rules';

    /**
     * Ranked weight of each role archetype, used to compare the level of the
     * roles in a rule against the level of the current user.
     *
     * @var array<string,int>
     */
    const ARCHETYPE_WEIGHTS = [
        'guest' => 0,
        'student' => 10,
        'teacher' => 20,
        'editingteacher' => 30,
        'coursecreator' => 40,
        'manager' => 50,
    ];

    /**
     * Default weight for roles whose archetype is empty or not covered by
     * ARCHETYPE_WEIGHTS (usually custom roles). Use the editingteacher level
     * as a neutral fallback so an unknown role is never silently treated as
     * stronger than a manager.
     *
     * @var int
     */
    const DEFAULT_ARCHETYPE_WEIGHT = 30;

    /** In-process cache of the parsed rules for this user. */
    private static $rules = null;

    /** In-process cache of the role display-name to id map. */
    private static $rolelookup = null;

    /** In-process cache of role id => archetype weight. */
    private static $roleweights = null;

    /** In-process cache of user id => highest archetype weight. */
    private static $userlevels = [];

    /**
     * Return the CSS selectors that should be hidden for the current user.
     *
     * @return string[] List of CSS selectors to hide, already trimmed.
     */
    public static function get_matching_selectors(): array {
        $rules = self::get_rules();
        if (empty($rules)) {
            return [];
        }

        $selectors = [];
        foreach ($rules as $rule) {
            $matches = self::rule_matches($rule);
            if ($matches) {
                $selectors[] = $rule['selector'];
            }
        }

        return array_values(array_unique($selectors));
    }

    /**
     * Build a CSS snippet that hides every selector matching the current user.
     *
     * Injected into <head> so the elements never flash on first render.
     *
     * @return string CSS declarations to apply (empty string when nothing matches).
     */
    public static function get_matching_css(): string {
        $selectors = self::get_matching_selectors();
        if (empty($selectors)) {
            return '';
        }

        $safe = [];
        foreach ($selectors as $selector) {
            $clean = trim($selector);
            // Keep only characters that are valid in a CSS selector, dropping
            // quotes, angle brackets and anything that could break the rule.
            // (Relaxed enough for classes, ids, attributes, combinators.)
            if (!preg_match('/^[A-Za-z0-9_#.\[\]="\'~^$*|:(),\s\->]+$/', $clean)) {
                continue;
            }
            if (strpos($clean, '</style') !== false) {
                continue;
            }
            $safe[] = $clean;
        }
        if (empty($safe)) {
            return '';
        }

        return implode(',', $safe) . '{ display: none !important; }';
    }

    /**
     * Parse and cache the configured rules for the lifetime of the request.
     *
     * @return array[] List of normalised rules, each with keys: roles, selector, notes.
     */
    public static function get_rules(): array {
        if (self::$rules === null) {
            $raw = (string) get_config('local_mention', self::CONFIG_KEY);
            self::$rules = self::parse($raw);
        }
        return self::$rules;
    }

    /**
     * Map of user supplied role name (lowercased) to role id lookup.
     *
     * The display name comes from role_get_name(), which yields the effective
     * "Custom full name" shown on the role editing page (and falls back to the
     * translated default full name when no custom full name is configured).
     * Note the role table has no "localname" column - role_get_name() derives
     * the display name at runtime from the name/shortname fields. The shortname
     * is also mapped as an extra fall-back so rules keep working even when no
     * custom full name has ever been set.
     *
     * @return array<string,int> normalised display name (lowercased) => role id.
     */
    private static function get_all_roles_by_localname(): array {
        global $DB;
        if (self::$rolelookup !== null) {
            return self::$rolelookup;
        }

        // role_get_name() only needs ->name and ->shortname when invoked without
        // a course context, so a lean row is sufficient.
        $roles = $DB->get_records('role', null, '', 'id,shortname,name');
        $map = [];
        foreach ($roles as $role) {
            $displayname = trim((string) role_get_name($role));
            $shortname = trim((string) $role->shortname);

            $normalised = self::normalise($displayname);
            if ($normalised !== '') {
                $map[$normalised] = (int) $role->id;
            }
            if ($shortname !== '' && self::normalise($shortname) !== $normalised) {
                $map[self::normalise($shortname)] = (int) $role->id;
            }
        }

        self::$rolelookup = $map;
        return $map;
    }

    /**
     * Determine whether a single parsed rule applies to the current user.
     *
     * @param array $rule A parsed rule: keys 'roles' (list), 'selector'.
     * @return bool
     */
    private static function rule_matches(array $rule): bool {
        global $USER;

        // Site administrators are always exempt, including from ALL rules.
        if (is_siteadmin()) {
            return false;
        }

        if (empty($rule['roles'])) {
            // No roles restriction -> apply to everybody else.
            return true;
        }

        if (empty($rule['selector'])) {
            return false;
        }

        if (!isloggedin() || isguestuser() || empty($USER->id)) {
            return false;
        }

        return self::user_role_level_matches((int) $USER->id, $rule['roles']);
    }

    /**
     * Returns true when the user's highest archetype level (computed over every
     * role assigned to them in ANY context) is equal to or lower than the
     * highest archetype level among the roles listed in the rule.
     *
     * A rule such as "学生,达人" therefore only matches users whose global
     * level does not exceed the highest level among 学生 (student) and 达人
     * (coursecreator). An administrator who merely holds a student enrolment
     * inside a single course has a much higher global level and is not hidden.
     *
     * @param int $userid
     * @param string[] $rolenames Role local names to test (as supplied).
     * @return bool
     */
    private static function user_role_level_matches(int $userid, array $rolenames): bool {
        $bynamelookup = self::get_all_roles_by_localname();

        $rulelevel = -1;
        foreach ($rolenames as $name) {
            $normalised = self::normalise($name);
            if ($normalised !== '' && isset($bynamelookup[$normalised])) {
                $weight = self::role_archetype_weight((int) $bynamelookup[$normalised]);
                if ($weight > $rulelevel) {
                    $rulelevel = $weight;
                }
            }
        }

        // None of the configured role names could be resolved.
        if ($rulelevel < 0) {
            return false;
        }

        $userlevel = self::user_highest_archetype_weight($userid);

        return $userlevel <= $rulelevel;
    }

    /**
     * Archetype weight of a single role (by id), cached for the request.
     *
     * Roles whose archetype is empty or unknown (custom roles) fall back to
     * the default editingteacher weight.
     *
     * @param int $roleid
     * @return int
     */
    private static function role_archetype_weight(int $roleid): int {
        global $DB;

        if (self::$roleweights === null) {
            self::$roleweights = [];
            $roles = $DB->get_records('role', null, '', 'id,archetype');
            foreach ($roles as $role) {
                $archetype = trim((string) $role->archetype);
                self::$roleweights[(int) $role->id] =
                    self::ARCHETYPE_WEIGHTS[$archetype] ?? self::DEFAULT_ARCHETYPE_WEIGHT;
            }
        }

        return self::$roleweights[$roleid] ?? self::DEFAULT_ARCHETYPE_WEIGHT;
    }

    /**
     * Highest archetype weight among every role assigned to the user anywhere.
     * Users without any assignment weigh the least (-1).
     *
     * @param int $userid
     * @return int
     */
    private static function user_highest_archetype_weight(int $userid): int {
        global $DB;

        if (array_key_exists($userid, self::$userlevels)) {
            return self::$userlevels[$userid];
        }

        $roleids = $DB->get_fieldset_sql(
            'SELECT DISTINCT roleid FROM {role_assignments} WHERE userid = :uid',
            ['uid' => $userid]
        );

        $highest = -1;
        foreach ($roleids as $roleid) {
            $weight = self::role_archetype_weight((int) $roleid);
            if ($weight > $highest) {
                $highest = $weight;
            }
        }

        self::$userlevels[$userid] = $highest;
        return $highest;
    }

    /**
     * Parse the raw configuration text into normalised rules.
     *
     * @param string $raw
     * @return array[]
     */
    private static function parse(string $raw): array {
        if (trim($raw) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw);
        $rules = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rule = self::parse_line($line);
            if ($rule !== null && $rule['selector'] !== '') {
                $rules[] = $rule;
            }
        }
        return $rules;
    }

    /**
     * Parse a single rule line.
     *
     * @param string $line
     * @return array|null Normalised rule keys: roles (array), selector, notes.
     */
    private static function parse_line(string $line): ?array {
        // Split on the pipe separator into at most three parts.
        $parts = explode('|', $line);
        $rolespart = isset($parts[0]) ? trim($parts[0]) : '';
        $selector  = isset($parts[1]) ? trim($parts[1]) : '';
        $notes     = isset($parts[2]) ? trim($parts[2]) : '';

        // "ALL" (case-insensitive) or an empty roles part means every user.
        if (strcasecmp($rolespart, 'ALL') === 0 || $rolespart === '') {
            $roles = [];
        } else {
            // Split by both Chinese and English commas.
            $rawroles = preg_split('/[,，]/', $rolespart);
            $roles = [];
            foreach ($rawroles as $name) {
                $name = trim($name);
                if ($name !== '') {
                    $roles[] = $name;
                }
            }
        }

        return [
            'roles' => $roles,
            'selector' => $selector,
            'notes' => $notes,
        ];
    }

    /**
     * Normalise a role name for lookup: collapse whitespace and lowercase.
     *
     * @param string $value
     * @return string
     */
    private static function normalise(string $value): string {
        return mb_strtolower(trim((string) $value), 'UTF-8');
    }
}