/**
 * Turns each `[data-map-viewer]` element the `partials/map` partial renders into an interactive
 * Leaflet map with a marker at the coordinate (UAMS-Web/aether-map-embeds#9), or with the
 * numbered pins its caller lists (UAMS-Web/aether-map-embeds#71).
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
 * Build a pin's pop-up: its label, and a "Get Directions" link when it has an address.
 *
 * It is built from text and never from markup, so nothing in a label can run.
 *
 * @param {Document} document The document to build in
 * @param {import('./config.js').MapViewerMarker} marker The pin
 * @returns {HTMLElement} The pop-up's content
 */
export function createPopup(document, marker) {
    const content = document.createElement('div');
    content.append(marker.label);

    if (marker.url) {
        const link = document.createElement('a');
        link.href = marker.url;
        link.target = '_blank';
        link.textContent = 'Get Directions';
        if (marker.linkLabel) {
            link.setAttribute('aria-label', marker.linkLabel);
        }
        content.append(document.createElement('br'), link);
    }

    return content;
}

/**
 * Draw the numbered pins, each with its pop-up, and bring two or more into view.
 *
 * @param {object} L The Leaflet namespace
 * @param {object} map The Leaflet map
 * @param {Document} document The document to build the pop-ups in
 * @param {import('./config.js').MapViewerMarker[]} markers The pins, in order
 * @returns {void}
 */
export function addNumberedMarkers(L, map, document, markers) {
    markers.forEach((marker, index) => {
        const pin = L.marker([marker.lat, marker.lng], {
            icon: L.divIcon({
                className: 'map-viewer__pin',
                html: String(index + 1),
                iconSize: [28, 41],
                iconAnchor: [14, 41],
                popupAnchor: [0, -41],
            }),
            title: marker.label || undefined,
        });
        pin.bindPopup(createPopup(document, marker), { maxWidth: 240 });
        pin.addTo(map);

        // Name the pin by its number and what it marks; Leaflet gives a drawn pin no name
        pin.getElement()?.setAttribute('aria-label', `${index + 1}. ${marker.label}`.trim());
    });

    // One pin is already where the map opens
    if (markers.length > 1) {
        map.fitBounds(markers.map(({ lat, lng }) => [lat, lng]), { padding: [100, 75] });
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
    const center = config.markers.length === 1 ? config.markers[0] : config;
    const map = L.map(element, {
        center: [center.lat, center.lng],
        zoom: config.zoom,
        scrollWheelZoom: false,
    });

    createTileLayer(L, config).addTo(map);

    if (config.markers.length > 0) {
        addNumberedMarkers(L, map, element.ownerDocument, config.markers);
    } else {
        L.marker([config.lat, config.lng], {
            title: config.label || undefined,
        }).addTo(map);
    }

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
