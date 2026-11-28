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
 * Link preview cards for Database textarea fields.
 *
 * On the native Database single-record view page (/mod/data/view.php?rid=X),
 * the module scans the record content for standalone links that occupy their
 * own line (typically a <p> whose only child is an <a>). For each such link it
 * asks the local_mention_link_metadata web service for metadata and renders a
 * compact card: thumbnail (or type icon) on the left, title / description /
 * source on the right. The whole card is clickable and opens the original URL
 * in a new tab.
 *
 * Degradation rules:
 *  - The web service is unreachable or returns an error → the original link
 *    is left untouched.
 *  - No thumbnail is available → the card falls back to a type icon.
 *  - The thumbnail fails to load after several attempts → it is removed and
 *    the type icon is shown instead.
 *
 * @module     local_mention/link_card
 * @copyright  2026 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import * as Ajax from 'core/ajax';

const DONE_ATTR = 'data-lm-card';
const TARGET_SELECTOR = '#data-singleview-content';

/**
 * Whether the given <a> element is a candidate for a preview card.
 *
 * @param {HTMLElement} a The anchor element.
 * @returns {Boolean} True when the link is a plain external hyperlink.
 */
const isStandaloneLink = (a) => {
    const href = a.getAttribute('href') || '';
    if (!/^https?:\/\//i.test(href)) {
        return false;
    }
    // Skip UI links (menus, buttons, ratings, actions …).
    if (a.className && /btn|action|dropdown|menu|close|iconlink/i.test(a.className)) {
        return false;
    }
    // Skip links nested inside blockquote/iframe/nav/page nav.
    if (a.closest('blockquote, iframe, nav, .pagination, .actions, .menu, #data-actionbar, .btn-toolbar')) {
        return false;
    }
    // The link must not contain images/videos/iframes itself (those get their
    // own rich rendering from the editor).
    if (a.querySelector('img, video, iframe, embed, object')) {
        return false;
    }
    return true;
};

/**
 * Whether the <a> is the only meaningful content on its own line.
 *
 * The record template stores each pasted URL on its own line, which in HTML
 * means a <p> containing "url1<br>url2" (soft line breaks). A link only needs
 * to be the only content of its line - neighbours may be <br> elements or
 * whitespace. This accepts both "one link per paragraph" and "links joined
 * by <br>" layouts.
 *
 * @param {HTMLElement} a The anchor element.
 * @returns {Boolean} True when the link owns its line.
 */
const isAloneOnLine = (a) => {
    const parent = a.parentNode;
    if (!parent) {
        return false;
    }
    const tag = parent.tagName;
    if (tag !== 'P' && tag !== 'DIV' && tag !== 'TD' && tag !== 'LI' && tag !== 'BLOCKQUOTE') {
        return false;
    }
    // Left side may only contain <br> and whitespace.
    let node = a.previousSibling;
    while (node) {
        if ((node.nodeType === 1 && node.tagName !== 'BR') ||
            (node.nodeType === 3 && node.textContent.trim() !== '')) {
            return false;
        }
        node = node.previousSibling;
    }
    // Right side may only contain <br> and whitespace.
    node = a.nextSibling;
    while (node) {
        if ((node.nodeType === 1 && node.tagName !== 'BR') ||
            (node.nodeType === 3 && node.textContent.trim() !== '')) {
            return false;
        }
        node = node.nextSibling;
    }
    return true;
};

/**
 * Escape a string for safe HTML injection.
 *
 * @param {String} text
 * @returns {String}
 */
const escapeHtml = (text) => {
    if (!text) {
        return '';
    }
    return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').
        replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
};

/**
 * Build the left-side media block of the card: a thumbnail when available,
 * otherwise a type-specific icon.
 *
 * @param {String} type    Card type (course/database/forum/user/web/video/image/document/link).
 * @param {Object} meta    Metadata returned by the web service.
 * @returns {String} HTML fragment.
 */
const cardIconForType = (type, meta) => {
    const icons = {
        course: 'fa-graduation-cap',
        database: 'fa-database',
        forum: 'fa-comments',
        user: 'fa-user',
        web: 'fa-globe',
        video: 'fa-circle-play',
        image: 'fa-image',
        document: 'fa-file-arrow-down',
        audio: 'fa-file-audio',
        link: 'fa-arrow-up-right-from-square'
    };
    const icon = icons[type] || 'fa-arrow-up-right-from-square';
    const cls = 'lm-card-icon lm-card-icon-' + type;
    const html = '<div class="' + cls + '"><i class="fa ' + icon + '" aria-hidden="true"></i></div>';

    // Video cards get a play badge over the thumbnail.
    if (type === 'video' && meta && meta.image) {
        const play = '<div class="lm-card-play"><i class="fa fa-play" aria-hidden="true"></i></div>';
        return '<div class="lm-card-media"><img src="' + escapeHtml(meta.image) +
            '" alt="" loading="lazy">' + play + '</div>';
    }
    // Image/document/user cards show the thumbnail when available.
    if ((type === 'image' || type === 'user') && meta && meta.image) {
        return '<div class="lm-card-media"><img src="' + escapeHtml(meta.image) + '" alt="" loading="lazy"></div>';
    }
    return html;
};

/**
 * Build the full card markup.
 *
 * @param {String} type Card type.
 * @param {Object} meta Metadata returned by the web service.
 * @param {String} url  Final public URL the card opens.
 * @returns {String} HTML fragment.
 */
const buildCard = (type, meta, url) => {
    const iconHtml = cardIconForType(type, meta);

    let source = escapeHtml(meta.domain || '');
    if (meta.sitename) {
        source = escapeHtml(meta.sitename) + ' · ' + source;
    }
    if (source) {
        source = ' · ' + source;
    }

    const title = escapeHtml(meta.title || url);
    const desc = meta.description ? escapeHtml(meta.description) : '';
    let subtitle = '';
    let footer = '';
    if (type === 'document') {
        const fname = escapeHtml(meta.filename || url);
        const fsize = meta.filesize_formatted ? escapeHtml(meta.filesize_formatted) : '';
        footer = '<div class="lm-card-footer">' + fname + (fsize ? ' (' + fsize + ')' : '') + '</div>';
    } else if (desc) {
        subtitle = '<div class="lm-card-desc">' + desc + '</div>';
    }

    let siteline = '';
    if (source) {
        siteline = '<div class="lm-card-site">' + source + '</div>';
    }

    return '<a class="lm-card" href="' + escapeHtml(url) + '" target="_blank" rel="noopener noreferrer">' +
        iconHtml +
        '<div class="lm-card-body">' +
            '<div class="lm-card-title">' + title + '</div>' +
            subtitle +
            footer +
            siteline +
        '</div>' +
    '</a>';
};

/**
 * Attach a fallback handler that removes a broken thumbnail and swaps in the
 * type icon after a single cache-busted retry.
 *
 * @param {HTMLElement} card The rendered card container.
 */
const listenForImageFallback = (card) => {
    const img = card.querySelector('.lm-card-media img');
    if (!img) {
        return;
    }
    let count = 0;
    img.addEventListener('error', () => {
        count++;
        if (count > 1) {
            // Give up: replace the media area with the type icon.
            const media = card.querySelector('.lm-card-media');
            if (media) {
                const cardType = card.classList.contains('lm-card-type-video') ? 'video' :
                    (card.classList.contains('lm-card-type-user') ? 'user' : 'image');
                media.outerHTML = cardIconForType(cardType, null);
            }
            return;
        }
        // One retry with a cache-buster.
        const src = img.getAttribute('src') || '';
        img.setAttribute('src', src + (src.indexOf('?') === -1 ? '?' : '&') + 'lmretry=1');
    });
};

/**
 * Remove <br> and blank text nodes directly around a rendered card.
 *
 * When several links share one parent ("url1<br>url2") they are replaced one
 * by one; the <br> that separated them is no longer needed once both sides
 * are block-level cards. Removing it also avoids stray blank lines.
 *
 * @param {HTMLElement} wrapper The rendered card wrapper.
 */
const cleanupBreaks = (wrapper) => {
    let node = wrapper.previousSibling;
    while (node && ((node.nodeType === 3 && node.textContent.trim() === '') ||
            (node.nodeType === 1 && node.tagName === 'BR'))) {
        const prev = node.previousSibling;
        wrapper.parentNode.removeChild(node);
        node = prev;
    }
    node = wrapper.nextSibling;
    while (node && ((node.nodeType === 3 && node.textContent.trim() === '') ||
            (node.nodeType === 1 && node.tagName === 'BR'))) {
        const next = node.nextSibling;
        wrapper.parentNode.removeChild(node);
        node = next;
    }
};

/**
 * Replace a standalone link with the rendered card.
 *
 * @param {HTMLElement} a    The anchor to replace.
 * @param {Object} meta      Metadata returned by the web service.
 */
const renderCard = (a, meta) => {
    if (a.hasAttribute(DONE_ATTR)) {
        return;
    }
    a.setAttribute(DONE_ATTR, 'done');

    const type = meta.success === false ? 'link' : (meta.type || 'link');
    let url = a.getAttribute('href') || meta.url || '';
    if (!/^https?:\/\//i.test(url)) {
        url = meta.url || '';
    }

    const container = a.parentNode;
    if (!container) {
        a.removeAttribute(DONE_ATTR);
        return;
    }

    const wrapper = document.createElement('div');
    wrapper.className = 'lm-linkcard lm-card-type-' + type;
    wrapper.innerHTML = buildCard(type, meta, url);

    container.replaceChild(wrapper, a);

    cleanupBreaks(wrapper);
    wrapper.classList.add('lm-linkcard-rendered');
    listenForImageFallback(wrapper);
};

/**
 * Collect all standalone single-line links inside the record content.
 *
 * @param {HTMLElement} root The container to scan.
 * @returns {Array} Anchor elements.
 */
const collectLinks = (root) => {
    const links = root.querySelectorAll('a[href]');
    const out = [];
    const seen = new Set();
    for (let i = 0; i < links.length; i++) {
        const a = links[i];
        if (!isStandaloneLink(a) || !isAloneOnLine(a)) {
            continue;
        }
        const key = (a.getAttribute('href') || '') + '@' + (a.textContent || '').trim();
        if (seen.has(key)) {
            continue;
        }
        seen.add(key);
        out.push(a);
    }
    return out;
};

/**
 * Main entry point: scan the record content and upgrade standalone links.
 */
export const init = () => {
    let root = document.querySelector(TARGET_SELECTOR);
    if (!root) {
        // Some templates may not use #data-singleview-content; fall back to
        // the whole document body but only touch links inside the record
        // template region (their parent chain ends in the page content area).
        root = document.querySelector('#region-main') || document;
    }

    const links = collectLinks(root);
    if (links.length === 0) {
        return;
    }

    links.forEach((a) => {
        const url = a.getAttribute('href');
        Ajax.call([{
            methodname: 'local_mention_link_metadata',
            args: {
                url: url,
            }
        }])[0]
            .done((meta) => {
                if (!meta || meta.success === false || !meta.type || meta.type === 'link') {
                    // No preview to show; keep the plain link untouched.
                    return;
                }
                if (a.isConnected) {
                    renderCard(a, meta);
                }
            })
            .fail(() => {
                // Silent degradation: keep the original link.
                a.removeAttribute(DONE_ATTR);
            });
    });
};