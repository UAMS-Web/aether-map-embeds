/**
 * Turns each `[data-map-viewer]` element the `partials/map` partial renders into an interactive
 * Leaflet map with a marker at the coordinate (UAMS-Web/aether-map-embeds#9).
 *
 * Leaflet is passed in rather than imported, so the entry (`viewer.js`) owns the bundled copy and
 * a test can pass a stand-in. The figure around the element keeps its accessible name and its
 * no-JavaScript image whatever happens here: this changes only the canvas element.
 */

import { parseMapViewerConfig } from './config.js';

/**
 * Build the tile layer for a parsed configuration.
 *
 * The `xyz` adapter covers any standard {z}/{x}/{y} raster service, hosted or self-hosted; a
 * keyed provider puts its key in the tile URL.
 * A provider key with no adapter of its own falls back to `xyz`.
 *
 * @param {object} L The Leaflet namespace
 * @param {import('./config.js').MapViewerConfig} config The parsed configuration
 * @returns {object} The tile layer
 */
export function createTileLayer(L, config) {
    const options = {
        attribution: config.attribution,
        maxZoom: config.maxZoom,
    };

    // Only a URL with the {s} placeholder needs subdomains
    if (config.subdomains) {
        options.subdomains = config.subdomains;
    }

    switch (config.provider) {
        case 'xyz':
        default:
            return L.tileLayer(config.tileUrl, options);
    }
}

/**
 * Turn one `[data-map-viewer]` element into an interactive map.
 *
 * @param {object} L The Leaflet namespace
 * @param {HTMLElement} element The map canvas element
 * @returns {boolean} Whether a map was mounted
 */
export function mountMapViewer(L, element) {
    const config = parseMapViewerConfig(element.dataset);

    // Nothing to render: leave the element as the partial rendered it
    if (config === null) {
        return false;
    }

    // Scroll-wheel zoom would take over page scrolling; dragging, the zoom buttons and the
    // keyboard still work
    const map = L.map(element, {
        center: [config.lat, config.lng],
        zoom: config.zoom,
        scrollWheelZoom: false,
    });

    createTileLayer(L, config).addTo(map);

    L.marker([config.lat, config.lng], {
        title: config.label || undefined,
    }).addTo(map);

    // Mark the element as mounted, so a second scan skips it
    element.removeAttribute('data-map-viewer');
    element.dataset.mapViewerReady = 'true';

    return true;
}

/**
 * Find and mount every map viewer within `root`.
 *
 * @param {object} L The Leaflet namespace
 * @param {Document|HTMLElement} root The subtree to scan
 * @returns {void}
 */
export function initMapViewers(L, root) {
    root.querySelectorAll('[data-map-viewer]').forEach((element) => {
        try {
            mountMapViewer(L, element);
        } catch (error) {
            // One map failing leaves its figure as rendered and does not stop the others
            console.error('Map viewer failed to initialize.', error);
        }
    });
}
