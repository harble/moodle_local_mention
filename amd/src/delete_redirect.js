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
 * Reroute the mod_data delete-confirmation page buttons to the vitrinadb
 * directory page.
 *
 * On /mod/data/view.php?d=X&delete=Y the confirmation modal is rendered by
 * core $OUTPUT->confirm() as two single_button forms:
 *   - a GET form (Cancel, .btn-secondary, action view.php?d=X) and
 *   - a POST form (Delete, .btn-danger, action view.php?d=X&delete=Y&confirm=1).
 * Both previously landed back on the record list page. This module sends the
 * user to the vitrinadb directory that hosts the entries instead.
 *
 * The Cancel button simply navigates away. The Delete form must still perform
 * the actual removal server-side, so the submission is replayed with fetch()
 * using the exact same form payload (including the sesskey). The page is only
 * redirected once the operation has completed; if the replay fails the native
 * submission is restored so the core error handling still applies.
 *
 * @module     local_mention/delete_redirect
 * @copyright  2026 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise the module.
 *
 * @param {string} vitrinadbUrl The absolute URL of the vitrinadb directory
 *                              page to send the user to after a deletion.
 * @param {string|null} cancelUrl The absolute URL the user came from before
 *                                opening this confirmation page (same-site
 *                                HTTP Referer). The Cancel button goes back
 *                                here; when empty the vitrinadb URL is used.
 */
export const init = (vitrinadbUrl, cancelUrl) => {
    if (!vitrinadbUrl) {
        return;
    }

    // Same-origin restriction for the "back" target handed to the browser.
    let backTarget = null;
    if (cancelUrl) {
        try {
            const candidate = new URL(cancelUrl, window.location.origin);
            if (candidate.origin === window.location.origin) {
                backTarget = candidate.href;
            }
        } catch (e) {
            backTarget = null;
        }
    }

    // The confirmation modal rendered by core $OUTPUT->confirm().
    const modal = document.getElementById('notice');
    if (!modal) {
        return;
    }

    const forms = modal.querySelectorAll('form');
    forms.forEach((form) => {
        if (!form.querySelector('button[type="submit"]')) {
            return;
        }

        const method = (form.getAttribute('method') || 'get').toLowerCase();

        if (method === 'post') {
            // Delete button: replay the submission, then leave the page.
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: {'Accept': 'text/html'},
                }).then((response) => {
                    if (response.ok) {
                        window.location.href = vitrinadbUrl;
                    } else {
                        // Restore the native behaviour so core handles the error.
                        form.submit();
                    }
                }).catch(() => {
                    form.submit();
                });
            });
        } else {
            // Cancel button: go back to the page the user came from, falling
            // back to the vitrinadb directory page.
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                window.location.href = backTarget || vitrinadbUrl;
            });
        }
    });
};