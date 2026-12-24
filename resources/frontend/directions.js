/**
 * Sends each "get directions" link to the platform's maps app (UAMS-Web/aether-map-embeds#12).
 *
 * A link marked `data-aether-directions` carries Google's universal directions URL, which the
 * `directions_url` tag builds and which works everywhere without this script. On Android the
 * link becomes a `geo:` URI, which opens the user's default maps app or the system chooser; on
 * iOS it becomes an Apple Maps URL. Anywhere else, and for a link whose destination is not a
 * coordinate (an address), the link is left as it is.
 */

const COORDINATE = /^(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)$/;

/**
 * Name the platform from what the browser reports.
 *
 * @param {{userAgent?: string, platform?: string, maxTouchPoints?: number}} nav The navigator
 * @returns {'android'|'ios'|'other'} The platform
 */
export function detectPlatform(nav) {
    const ua = nav.userAgent || '';
    if (/Android/i.test(ua)) {
        return 'android';
    }
    // iPadOS reports itself as a Mac, so a Mac with a touch screen is an iPad
    if (/iPhone|iPad|iPod/.test(ua) || (nav.platform === 'MacIntel' && (nav.maxTouchPoints || 0) > 1)) {
        return 'ios';
    }

    return 'other';
}

/**
 * Return the platform's directions URL for a universal directions URL to a coordinate.
 *
 * @param {string} href The link's universal directions URL
 * @param {'android'|'ios'|'other'} platform The platform
 * @returns {string} The platform URL, or the href unchanged
 */
export function platformHref(href, platform) {
    let destination;
    try {
        destination = new URL(href).searchParams.get('destination') || '';
    } catch {
        return href;
    }
    const match = COORDINATE.exec(destination);
    if (!match) {
        return href;
    }
    const point = `${match[1]},${match[2]}`;
    if (platform === 'android') {
        // The query pins the point, so the app shows the destination rather than only centering on it
        return `geo:${point}?q=${point}`;
    }
    if (platform === 'ios') {
        return `https://maps.apple.com/?daddr=${point}`;
    }

    return href;
}

/**
 * Rewrite every marked link under the root for the platform.
 *
 * @param {ParentNode} root The document or element to search
 * @param {'android'|'ios'|'other'} platform The platform
 * @returns {number} How many links changed
 */
export function rewriteLinks(root, platform) {
    let changed = 0;
    for (const link of root.querySelectorAll('a[data-aether-directions]')) {
        const href = link.getAttribute('href') || '';
        const next = platformHref(href, platform);
        if (next === href) {
            continue;
        }
        link.setAttribute('href', next);
        // A geo: link opened in a new tab leaves an empty tab behind on Android browsers
        if (next.startsWith('geo:')) {
            link.removeAttribute('target');
        }
        changed++;
    }

    return changed;
}

if (typeof document !== 'undefined' && typeof navigator !== 'undefined') {
    rewriteLinks(document, detectPlatform(navigator));
}
