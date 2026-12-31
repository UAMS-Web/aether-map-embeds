/**
 * Reads a `[data-map-viewer]` element's `data-*` attributes into a map viewer configuration
 * (UAMS-Web/aether-map-embeds#9).
 *
 * It uses neither the DOM nor Leaflet, so it is tested on its own. The values arrive as strings
 * from the dataset; this parses and checks them, and returns `null` when there is nothing to
 * render (a missing or non-finite coordinate, or no tile URL), so the caller leaves the figure as
 * the partial rendered it.
 */

/**
 * @typedef {Object} MapViewerConfig
 * @property {number}            lat          Marker latitude in decimal degrees.
 * @property {number}            lng          Marker longitude in decimal degrees.
 * @property {number}            zoom         Initial zoom level.
 * @property {string}            provider     Tile layer adapter key, such as `xyz`.
 * @property {string}            tileUrl      Tile URL template ({z}/{x}/{y}).
 * @property {string}            attribution  Tile attribution markup, always shown.
 * @property {number}            maxZoom      Deepest zoom the layer allows.
 * @property {string|undefined}  subdomains   `{s}` subdomains, or undefined.
 * @property {string}            label        Accessible name for the marker.
 * @property {MapViewerMarker[]} markers      The numbered pins; empty for the one plain marker.
 */

/**
 * @typedef {Object} MapViewerMarker
 * @property {number} lat        Pin latitude in decimal degrees.
 * @property {number} lng        Pin longitude in decimal degrees.
 * @property {string} label      What the pin marks.
 * @property {string} url        The pop-up link's `http` or `https` address, or an empty string.
 * @property {string} linkLabel  The pop-up link's accessible name, or an empty string.
 */

/**
 * Return an address when it is an absolute `http` or `https` URL, otherwise an empty string.
 *
 * @param {unknown} value The address as given
 * @returns {string} The address, or an empty string
 */
function webAddress(value) {
    try {
        return ['http:', 'https:'].includes(new URL(value).protocol) ? String(value) : '';
    } catch {
        return '';
    }
}

/**
 * Read the `data-markers` JSON into pins, leaving out any without a finite coordinate.
 *
 * @param {string|undefined} json The attribute's value
 * @returns {MapViewerMarker[]} The pins; empty when there are none or the JSON cannot be read
 */
export function parseMarkers(json) {
    let entries;
    try {
        entries = Object.values(JSON.parse(json || '[]') ?? {});
    } catch {
        return [];
    }

    return entries
        .map((entry) => ({
            lat: Number.parseFloat(entry?.lat),
            lng: Number.parseFloat(entry?.lng),
            label: String(entry?.label ?? ''),
            url: webAddress(entry?.url),
            linkLabel: String(entry?.link_label ?? ''),
        }))
        .filter(({ lat, lng }) => Number.isFinite(lat) && Number.isFinite(lng));
}

/**
 * Parse a dataset (or any plain object with the same keys) into a map viewer configuration.
 *
 * @param {DOMStringMap|Object} dataset The element's `dataset`
 * @returns {MapViewerConfig|null} The configuration, or null when nothing can be rendered
 */
export function parseMapViewerConfig(dataset) {
    const lat = Number.parseFloat(dataset.lat);
    const lng = Number.parseFloat(dataset.lng);

    // Without a finite coordinate there is nothing to place
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
        return null;
    }

    // Without a tile URL the interactive map is switched off
    const tileUrl = (dataset.tileUrl || '').trim();
    if (tileUrl === '') {
        return null;
    }

    const zoom = Number.parseInt(dataset.zoom, 10);
    const maxZoom = Number.parseInt(dataset.maxZoom, 10);
    const subdomains = (dataset.subdomains || '').trim();

    return {
        lat,
        lng,
        zoom: Number.isFinite(zoom) ? zoom : 16,
        provider: (dataset.provider || '').trim() || 'xyz',
        tileUrl,
        attribution: dataset.attribution || '',
        maxZoom: Number.isFinite(maxZoom) ? maxZoom : 19,
        subdomains: subdomains === '' ? undefined : subdomains,
        label: dataset.label || '',
        markers: parseMarkers(dataset.markers),
    };
}
