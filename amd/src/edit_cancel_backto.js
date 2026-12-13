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
 * Reroute the "Cancel" button on the mod_data edit page (edit.php).
 *
 * The native edit page reads a "backto" query parameter on the server side,
 * but the value is often a double-encoded URL and the PARAM_LOCALURL filter
 * may empty it, so the sticky footer "Cancel" link falls back to the record
 * list. This module reads the raw "backto" value straight from the address
 * bar of the current page and, for same-site targets only, overrides the
 * click action of the Cancel link so the user lands back where they came
 * from (e.g. the vitrinadb directory or a single-record view).
 *
 * @module     local_mention/edit_cancel_backto
 * @copyright  2026 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Decode a possibly multi-encoded query value until it stabilises.
 *
 * @param {string} value The raw value.
 * @returns {string} The fully decoded value.
 */
const fullyDecode = (value) => {
    let decoded = value;
    let previous = null;
    while (typeof decoded === 'string' && decoded !== previous) {
        previous = decoded;
        try {
            decoded = decodeURIComponent(decoded);
        } catch (e) {
            break;
        }
    }
    return decoded;
};

/**
 * Initialise the module.
 */
export const init = () => {
    // The "backto" parameter may be absent (e.g. the edit page was reached
    // directly); keep the native behaviour in that case.
    const raw = new URLSearchParams(window.location.search).get('backto');
    if (!raw) {
        return;
    }

    const backto = fullyDecode(raw).trim();
    if (!backto) {
        return;
    }

    // Mirror the server-side PARAM_LOCALURL contract: only same-site targets.
    let target;
    try {
        target = new URL(backto, window.location.origin);
    } catch (e) {
        return;
    }
    if (target.origin !== window.location.origin) {
        return;
    }

    // The Cancel link lives in the sticky footer toolbar.
    const cancelLink = document.querySelector('#sticky-footer a.btn-secondary');
    if (!cancelLink) {
        return;
    }

    cancelLink.addEventListener('click', (event) => {
        event.preventDefault();
        window.location.href = target.href;
    });
};