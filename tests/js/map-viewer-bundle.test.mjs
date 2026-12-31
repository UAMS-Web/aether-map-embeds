// @vitest-environment jsdom
import { existsSync } from 'node:fs';
import { resolve } from 'node:path';
import { beforeAll, describe, expect, it } from 'vitest';

// The built map viewer, the file a host serves (UAMS-Web/aether-map-embeds#9): loaded into a
// page that carries the markup `partials/map` renders, it mounts a Leaflet map with the
// configured tiles, attribution and a labeled marker, and leaves the figure's accessible name
// and no-JavaScript image in place. The `Built assets` job keeps the bundle in step with its
// sources, so this checks what ships.

// Vitest runs from the repository root; under jsdom `import.meta.url` is not a file URL
const BUNDLE = resolve('resources/dist/viewer/map-viewer.js');

// The markup `partials/map` renders for one map, and a canvas with nothing to render
const PAGE = `
    <figure class="map-viewer" aria-label="Map of UAMS Medical Center">
        <div class="map-viewer__canvas" style="height: 320px;" data-map-viewer
            data-lat="34.7492719" data-lng="-92.3198281" data-zoom="15" data-provider="xyz"
            data-tile-url="https://tile.example/{z}/{x}/{y}.png"
            data-attribution="Tiles by Example" data-max-zoom="18" data-subdomains=""
            data-label="UAMS Medical Center"></div>
        <noscript><img class="map-viewer__static" src="https://static.example/map.png" alt=""></noscript>
    </figure>
    <figure class="map-viewer" aria-label="Map of parking">
        <div id="map" class="map-viewer__canvas" data-map-viewer
            data-lat="34.7492719" data-lng="-92.3198281" data-zoom="16" data-provider="xyz"
            data-tile-url="https://tile.example/{z}/{x}/{y}.png" data-max-zoom="18"
            data-markers='${JSON.stringify([
        { lat: 34.7492719, lng: -92.3198281, label: 'Clinic <img src=x onerror=alert(1)>', url: 'https://maps.example/clinic', link_label: 'Get directions to the clinic' },
        { lat: 34.7472719, lng: -92.3218281, label: 'Parking', url: 'javascript:alert(1)' },
    ])}'></div>
    </figure>
    <div id="empty" data-map-viewer data-lat="" data-lng="" data-tile-url="https://tile.example/{z}/{x}/{y}.png"></div>
`;

beforeAll(async () => {
    document.body.innerHTML = PAGE;

    // Load the bundle the way a module script would, once the document is parsed
    expect(existsSync(BUNDLE)).toBe(true);
    await import('../../resources/dist/viewer/map-viewer.js');
});

describe('the built map viewer', () => {
    it('mounts a Leaflet map on the canvas and marks it ready', () => {
        const canvas = document.querySelector('.map-viewer__canvas');

        expect(canvas.classList.contains('leaflet-container')).toBe(true);
        expect(canvas.hasAttribute('data-map-viewer')).toBe(false);
        expect(canvas.dataset.mapViewerReady).toBe('true');
    });

    it('shows the configured attribution', () => {
        expect(document.querySelector('.map-viewer__canvas .leaflet-control-attribution').textContent)
            .toContain('Tiles by Example');
    });

    it('places a marker titled with the label, using the bundled marker image', () => {
        const marker = document.querySelector('.map-viewer__canvas img.leaflet-marker-icon');

        expect(marker).not.toBeNull();
        expect(marker.getAttribute('title')).toBe('UAMS Medical Center');
        expect(marker.getAttribute('src')).toMatch(/^data:image\/png;base64,/);
    });

    it('requests tiles from the configured tile URL at the zoom', () => {
        const tiles = [...document.querySelectorAll('.map-viewer__canvas[data-zoom="15"] img.leaflet-tile')].map((tile) => tile.getAttribute('src'));

        expect(tiles.length).toBeGreaterThan(0);
        expect(tiles.every((src) => src.startsWith('https://tile.example/15/'))).toBe(true);
    });

    it('keeps the figure accessible name and the no-JavaScript image', () => {
        const figure = document.querySelector('figure.map-viewer');

        expect(figure.getAttribute('aria-label')).toBe('Map of UAMS Medical Center');
        expect(figure.querySelector('noscript')).not.toBeNull();
    });

    it('draws numbered, named pins in order, in place of the plain marker', () => {
        const pins = [...document.querySelectorAll('#map .leaflet-marker-icon')];

        expect(pins.map((pin) => [pin.textContent, pin.getAttribute('role'), pin.getAttribute('tabindex'), pin.getAttribute('aria-label')])).toEqual([
            ['1', 'button', '0', '1. Clinic <img src=x onerror=alert(1)>'],
            ['2', 'button', '0', '2. Parking'],
        ]);
        expect(document.querySelector('#map img.leaflet-marker-icon')).toBeNull();
    });

    it('opens a pin as text with its directions link, and links to no other kind of address', async () => {
        const [clinic, parking] = document.querySelectorAll('#map .leaflet-marker-icon');

        clinic.click();
        const popup = document.querySelector('#map .leaflet-popup-content');
        const link = popup.querySelector('a');
        expect(popup.textContent).toBe('Clinic <img src=x onerror=alert(1)>Get Directions');
        expect(popup.querySelector('img')).toBeNull();
        expect([link.getAttribute('href'), link.target, link.getAttribute('aria-label')])
            .toEqual(['https://maps.example/clinic', '_blank', 'Get directions to the clinic']);

        parking.click();
        const texts = [...document.querySelectorAll('#map .leaflet-popup-content')].map((element) => element.innerHTML);
        expect(texts.at(-1)).toBe('<div>Parking</div>');
    });

    it('leaves a canvas with nothing to render as it was', () => {
        const empty = document.getElementById('empty');

        expect(empty.hasAttribute('data-map-viewer')).toBe(true);
        expect(empty.classList.contains('leaflet-container')).toBe(false);
    });
});
