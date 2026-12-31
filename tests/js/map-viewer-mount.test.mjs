import { describe, expect, it, vi } from 'vitest';
import { addNumberedMarkers, createTileLayer, initMapViewers, mountMapViewer } from '../../resources/frontend/map-viewer/mount.js';

// The map viewer's mount logic (UAMS-Web/aether-map-embeds#9), against a stand-in for Leaflet that
// records each call, so each decision the viewer makes is checked on its own.

/**
 * A stand-in for the Leaflet namespace that records the calls the viewer makes.
 *
 * @returns {{L: object, calls: Array<Array<unknown>>}} The stand-in and its call log
 */
function fakeLeaflet() {
    const calls = [];
    const layer = (kind) => (...args) => {
        calls.push([kind, ...args]);
        return { addTo: (map) => calls.push([`${kind}.addTo`, map]) };
    };
    const L = {
        map: (element, options) => {
            calls.push(['map', element, options]);
            return { id: 'map' };
        },
        tileLayer: layer('tileLayer'),
        marker: layer('marker'),
    };

    return { L, calls };
}

/**
 * A minimal element with a dataset and the attribute calls the viewer uses.
 *
 * @param {object} dataset The element's `data-*` values
 * @returns {object} The element
 */
function fakeElement(dataset) {
    const attributes = new Set(['data-map-viewer']);

    return {
        dataset: { ...dataset },
        removeAttribute: (name) => attributes.delete(name),
        hasAttribute: (name) => attributes.has(name),
    };
}

const DATASET = {
    lat: '34.75',
    lng: '-92.32',
    zoom: '15',
    provider: 'xyz',
    tileUrl: 'https://tile.example/{z}/{x}/{y}.png',
    attribution: 'Tiles by Example',
    maxZoom: '18',
    subdomains: '',
    label: 'UAMS Medical Center',
};

describe('createTileLayer', () => {
    it('builds an xyz layer with the attribution and max zoom, and subdomains only when set', () => {
        const { L, calls } = fakeLeaflet();

        createTileLayer(L, { provider: 'xyz', tileUrl: 'u', attribution: 'a', maxZoom: 18, subdomains: undefined });
        createTileLayer(L, { provider: 'xyz', tileUrl: 'u', attribution: 'a', maxZoom: 18, subdomains: 'abc' });

        expect(calls[0]).toEqual(['tileLayer', 'u', { attribution: 'a', maxZoom: 18 }]);
        expect(calls[1]).toEqual(['tileLayer', 'u', { attribution: 'a', maxZoom: 18, subdomains: 'abc' }]);
    });

    it('falls back to the xyz adapter for a provider key it does not know', () => {
        const { L, calls } = fakeLeaflet();

        createTileLayer(L, { provider: 'bing', tileUrl: 'u', attribution: 'a', maxZoom: 19, subdomains: undefined });

        expect(calls).toEqual([['tileLayer', 'u', { attribution: 'a', maxZoom: 19 }]]);
    });
});

describe('mountMapViewer', () => {
    it('centers a map on the coordinate at the zoom, without scroll-wheel zoom, with the layer and a labeled marker', () => {
        const { L, calls } = fakeLeaflet();
        const element = fakeElement(DATASET);

        expect(mountMapViewer(L, element)).toBe(true);

        expect(calls).toEqual([
            ['map', element, { center: [34.75, -92.32], zoom: 15, scrollWheelZoom: false }],
            ['tileLayer', 'https://tile.example/{z}/{x}/{y}.png', { attribution: 'Tiles by Example', maxZoom: 18 }],
            ['tileLayer.addTo', { id: 'map' }],
            ['marker', [34.75, -92.32], { title: 'UAMS Medical Center' }],
            ['marker.addTo', { id: 'map' }],
        ]);
        expect(element.hasAttribute('data-map-viewer')).toBe(false);
        expect(element.dataset.mapViewerReady).toBe('true');
    });

    it('gives an unlabeled marker no title', () => {
        const { L, calls } = fakeLeaflet();

        mountMapViewer(L, fakeElement({ ...DATASET, label: '' }));

        expect(calls.find((call) => call[0] === 'marker')).toEqual(['marker', [34.75, -92.32], { title: undefined }]);
    });

    it('leaves an element it cannot render untouched', () => {
        const { L, calls } = fakeLeaflet();
        const element = fakeElement({ ...DATASET, tileUrl: '' });

        expect(mountMapViewer(L, element)).toBe(false);

        expect(calls).toEqual([]);
        expect(element.hasAttribute('data-map-viewer')).toBe(true);
        expect(element.dataset.mapViewerReady).toBeUndefined();
    });
});

describe('initMapViewers', () => {
    it('mounts every map viewer under the root and logs a failure without stopping the others', () => {
        const { L, calls } = fakeLeaflet();
        const broken = fakeElement(DATASET);
        const working = fakeElement(DATASET);
        const map = L.map;
        L.map = (element, options) => {
            if (element === broken) {
                throw new Error('no container size');
            }

            return map(element, options);
        };
        const error = vi.spyOn(console, 'error').mockImplementation(() => {});
        const root = {
            querySelectorAll: (selector) => (selector === '[data-map-viewer]' ? [broken, working] : []),
        };

        initMapViewers(L, root);

        expect(error).toHaveBeenCalledWith('Map viewer failed to initialize.', expect.any(Error));
        expect(broken.hasAttribute('data-map-viewer')).toBe(true);
        expect(working.dataset.mapViewerReady).toBe('true');
        expect(calls.filter((call) => call[0] === 'map')).toHaveLength(1);
        error.mockRestore();
    });
});

describe('addNumberedMarkers', () => {
    /**
     * A stand-in map and Leaflet namespace for the pins, recording the fit.
     */
    function pins(markers) {
        const fits = [];
        const L = {
            divIcon: (options) => options,
            marker: () => ({ bindPopup: () => {}, addTo: () => {}, getElement: () => undefined }),
        };
        const element = () => ({ append: () => {}, setAttribute: () => {} });

        addNumberedMarkers(L, { fitBounds: (...args) => fits.push(args) }, { createElement: element }, markers);

        return fits;
    }

    const clinic = { lat: 1, lng: 2, label: 'Clinic', url: '', linkLabel: '' };

    it('brings two pins into view, and leaves the map as it opened for one', () => {
        expect(pins([clinic, { ...clinic, lat: 3, lng: 4 }])).toEqual([[[[1, 2], [3, 4]], { padding: [100, 75] }]]);
        expect(pins([clinic])).toEqual([]);
    });
});

describe('mountMapViewer with one listed marker', () => {
    it('opens the map at that marker', () => {
        const { L, calls } = fakeLeaflet();
        L.divIcon = (options) => options;
        L.marker = () => ({ bindPopup: () => {}, addTo: () => {}, getElement: () => undefined });
        const element = fakeElement({ ...DATASET, markers: '[{"lat":1,"lng":2,"label":"Parking"}]' });
        element.ownerDocument = { createElement: () => ({ append: () => {} }) };

        mountMapViewer(L, element);

        expect(calls[0][2].center).toEqual([1, 2]);
    });
});
