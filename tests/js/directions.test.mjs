import { describe, expect, it } from 'vitest';
import { detectPlatform, platformHref, rewriteLinks } from '../../resources/frontend/directions.js';

// The rewrite of a universal directions link for each platform (UAMS-Web/aether-map-embeds#12).
const UNIVERSAL = 'https://www.google.com/maps/dir/?api=1&destination=34.7487%2C-92.3197';

describe('detectPlatform', () => {
    it('names Android, iOS, an iPad reporting itself as a Mac, and anything else', () => {
        expect(detectPlatform({ userAgent: 'Mozilla/5.0 (Linux; Android 15; Pixel 9) Mobile' })).toBe('android');
        expect(detectPlatform({ userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)' })).toBe('ios');
        expect(detectPlatform({ userAgent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)', platform: 'MacIntel', maxTouchPoints: 5 })).toBe('ios');
        expect(detectPlatform({ userAgent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)', platform: 'MacIntel', maxTouchPoints: 0 })).toBe('other');
        expect(detectPlatform({ userAgent: 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' })).toBe('other');
        expect(detectPlatform({})).toBe('other');
    });
});

describe('platformHref', () => {
    it('sends a coordinate to geo: on Android and to Apple Maps on iOS', () => {
        expect(platformHref(UNIVERSAL, 'android')).toBe('geo:34.7487,-92.3197?q=34.7487,-92.3197');
        expect(platformHref(UNIVERSAL, 'ios')).toBe('https://maps.apple.com/?daddr=34.7487,-92.3197');
    });

    it('keeps the universal link elsewhere, for an address, and for a link it cannot read', () => {
        const address = 'https://www.google.com/maps/dir/?api=1&destination=4301%20W%20Markham%20St%2C%20Little%20Rock';
        expect(platformHref(UNIVERSAL, 'other')).toBe(UNIVERSAL);
        expect(platformHref(address, 'android')).toBe(address);
        expect(platformHref('https://www.google.com/maps/dir/?api=1', 'ios')).toBe('https://www.google.com/maps/dir/?api=1');
        expect(platformHref('not a url', 'android')).toBe('not a url');
        expect(platformHref('https://www.google.com/maps/dir/?api=1&destination=34.7%2C-92.3%2C5', 'android'))
            .toBe('https://www.google.com/maps/dir/?api=1&destination=34.7%2C-92.3%2C5');
    });

    it('leaves a link it already rewrote unchanged', () => {
        expect(platformHref('geo:34.7487,-92.3197?q=34.7487,-92.3197', 'android')).toBe('geo:34.7487,-92.3197?q=34.7487,-92.3197');
        expect(platformHref('https://maps.apple.com/?daddr=34.7487,-92.3197', 'ios')).toBe('https://maps.apple.com/?daddr=34.7487,-92.3197');
    });
});

/**
 * A link stand-in with the attribute methods the rewrite calls.
 *
 * @param {Record<string, string>} attributes The link's attributes
 */
function fakeLink(attributes) {
    const attrs = new Map(Object.entries(attributes));
    return {
        attrs,
        getAttribute: (name) => (attrs.has(name) ? attrs.get(name) : null),
        setAttribute: (name, value) => attrs.set(name, value),
        removeAttribute: (name) => attrs.delete(name),
    };
}

describe('rewriteLinks', () => {
    it('rewrites only marked links, and drops a new-tab target from a geo: link', () => {
        const marked = fakeLink({ href: UNIVERSAL, target: '_blank', 'data-aether-directions': '' });
        const address = fakeLink({ href: 'https://www.google.com/maps/dir/?api=1&destination=Little%20Rock', target: '_blank' });
        const root = { querySelectorAll: (selector) => (selector === 'a[data-aether-directions]' ? [marked, address] : []) };

        expect(rewriteLinks(root, 'android')).toBe(1);
        expect(marked.attrs.get('href')).toBe('geo:34.7487,-92.3197?q=34.7487,-92.3197');
        expect(marked.attrs.has('target')).toBe(false);
        expect(address.attrs.get('target')).toBe('_blank');
    });

    it('keeps the target on iOS and changes nothing elsewhere', () => {
        const ios = fakeLink({ href: UNIVERSAL, target: '_blank' });
        const other = fakeLink({ href: UNIVERSAL });
        expect(rewriteLinks({ querySelectorAll: () => [ios] }, 'ios')).toBe(1);
        expect(ios.attrs.get('target')).toBe('_blank');
        expect(rewriteLinks({ querySelectorAll: () => [other] }, 'other')).toBe(0);
        expect(other.attrs.get('href')).toBe(UNIVERSAL);
    });
});
