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
 */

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
    };
}
