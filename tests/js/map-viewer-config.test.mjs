import { describe, expect, it } from 'vitest';
import { parseMapViewerConfig } from '../../resources/frontend/map-viewer/config.js';

// The map viewer's dataset parser (UAMS-Web/aether-map-embeds#9), with the cases the site's own
// test carried before the viewer moved here.

// A fully populated dataset, matching what `partials/map.antlers.html` emits
const FULL = {
    lat: '34.7492719',
    lng: '-92.3198281',
    zoom: '16',
    provider: 'xyz',
    tileUrl: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: '19',
    subdomains: '',
    label: 'UAMS Medical Center',
};

describe('parseMapViewerConfig', () => {
    it('parses a populated dataset into typed values', () => {
        expect(parseMapViewerConfig(FULL)).toEqual({
            lat: 34.7492719,
            lng: -92.3198281,
            zoom: 16,
            provider: 'xyz',
            tileUrl: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19,
            subdomains: undefined,
            label: 'UAMS Medical Center',
        });
    });

    it.each([
        ['missing lat', { ...FULL, lat: '' }],
        ['missing lng', { ...FULL, lng: undefined }],
        ['non-numeric lat', { ...FULL, lat: 'abc' }],
        ['infinite lng', { ...FULL, lng: 'Infinity' }],
    ])('returns null when the coordinate is unusable (%s)', (_label, dataset) => {
        expect(parseMapViewerConfig(dataset)).toBeNull();
    });

    it.each([
        ['empty tile URL', { ...FULL, tileUrl: '' }],
        ['whitespace tile URL', { ...FULL, tileUrl: '   ' }],
        ['absent tile URL', { ...FULL, tileUrl: undefined }],
    ])('returns null when no tile URL is configured (%s)', (_label, dataset) => {
        expect(parseMapViewerConfig(dataset)).toBeNull();
    });

    it('trims the tile URL', () => {
        expect(parseMapViewerConfig({ ...FULL, tileUrl: ' https://t.example/{z}/{x}/{y}.png ' }).tileUrl)
            .toBe('https://t.example/{z}/{x}/{y}.png');
    });

    it('falls back to a default zoom when zoom is absent or non-numeric', () => {
        expect(parseMapViewerConfig({ ...FULL, zoom: '' }).zoom).toBe(16);
        expect(parseMapViewerConfig({ ...FULL, zoom: 'soon' }).zoom).toBe(16);
        expect(parseMapViewerConfig({ ...FULL, zoom: '12' }).zoom).toBe(12);
    });

    it('falls back to a default max zoom and the xyz provider', () => {
        const config = parseMapViewerConfig({ ...FULL, maxZoom: '', provider: '' });

        expect(config.maxZoom).toBe(19);
        expect(config.provider).toBe('xyz');
        expect(parseMapViewerConfig({ ...FULL, provider: '  ' }).provider).toBe('xyz');
        expect(parseMapViewerConfig({ ...FULL, maxZoom: '18' }).maxZoom).toBe(18);
    });

    it('passes through configured subdomains and treats blank ones as none', () => {
        expect(parseMapViewerConfig({ ...FULL, subdomains: 'abc' }).subdomains).toBe('abc');
        expect(parseMapViewerConfig({ ...FULL, subdomains: '   ' }).subdomains).toBeUndefined();
        expect(parseMapViewerConfig({ ...FULL, subdomains: undefined }).subdomains).toBeUndefined();
    });

    it('defaults a missing attribution and label to empty strings', () => {
        const config = parseMapViewerConfig({ ...FULL, attribution: undefined, label: undefined });

        expect(config.attribution).toBe('');
        expect(config.label).toBe('');
    });
});
