<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\View\FileViewFinder;
use Statamic\View\Cascade;
use UAMSWeb\Aether\MapEmbeds\ServiceProvider;
use UAMSWeb\Aether\MapEmbeds\Tags\MapViewer;

/**
 * The `partials/map` viewer partial served from the add-on: its markup, the empty results,
 * the zoom and height parameters, the no-JavaScript image, and a site partial's precedence
 * (UAMS-Web/aether-map-embeds#8); and the viewer's assets, loaded only with a map (#9).
 *
 * @command  vendor/bin/pest tests/Integration/MapPartialTest.php
 */
/**
 * Render a fixture that calls the partial, with the coordinate and the cascade's config.
 *
 * The fixture goes through the view factory, as a page does, so `partial:map` and the
 * `static_map_url` tag inside it resolve as they would on a site.
 *
 * @param  string  $template  The fixture's name under `tests/Fixtures/views/map`
 * @param  array<string, float|int>|null  $coordinate  The augmented `gps` value
 * @param  string|null  $label  The label the `labeled` fixture passes
 * @param  list<array<string, float|string>>  $markers  The pins the `marked` fixture passes
 * @return string The rendered output
 */
function renderMap(string $template, ?array $coordinate, ?string $label = null, array $markers = []): string
{
    return view()->file(__DIR__.'/../Fixtures/views/map/'.$template.'.antlers.html', [
        'coordinate' => $coordinate,
        'label' => $label,
        'markers' => $markers,
        'config' => Cascade::config(),
    ])->render();
}

/**
 * The coordinate most tests render: the medical center, with its own zoom.
 *
 * @return array<string, float|int> The augmented `gps` value
 */
function medicalCenter(): array
{
    return ['lat' => 34.7492719, 'lng' => -92.3198281, 'zoom' => 16];
}

it('renders the map figure with every data attribute for a populated coordinate', function (): void {
    // Render a labeled map with the shipped viewer configuration
    $html = renderMap('labeled', medicalCenter(), 'UAMS Medical Center');

    // Expect the figure, the canvas, and each attribute the viewer script reads
    expect($html)
        ->toContain('<figure class="map-viewer" aria-label="Map of UAMS Medical Center"')
        ->toContain('class="map-viewer__canvas"')
        ->toContain('style="height: 320px;"')
        ->toContain('data-map-viewer')
        ->toContain('data-lat="34.7492719"')
        ->toContain('data-lng="-92.3198281"')
        ->toContain('data-zoom="16"')
        ->toContain('data-provider="xyz"')
        ->toContain('data-tile-url="https://tile.openstreetmap.org/{z}/{x}/{y}.png"')
        ->toContain('data-attribution="&copy; &lt;a href=&quot;https://www.openstreetmap.org/copyright&quot;&gt;OpenStreetMap&lt;/a&gt; contributors"')
        ->toContain('data-max-zoom="19"')
        ->toContain('data-subdomains=""')
        ->toContain('data-label="UAMS Medical Center"');
});

it('prints the markers as escaped JSON, with the canvas id and classes and no height', function (): void {
    // Render two pins, one with a label carrying quotes, an entity and markup
    $markers = [
        ['lat' => 34.7492719, 'lng' => -92.3198281, 'label' => 'A "quoted" &quot; <b>clinic</b>', 'url' => 'https://maps.example/a?b=1&c=2'],
        ['lat' => 34.74, 'lng' => -92.32, 'label' => 'Parking'],
    ];
    $html = renderMap('marked', medicalCenter(), 'Clinic', $markers);

    // Expect the attribute to decode to the same pins, whatever the label holds
    expect(preg_match('/ data-markers="([^"]*)"/', $html, $found))->toBe(1)
        ->and(json_decode(html_entity_decode($found[1] ?? '', ENT_QUOTES), true))->toBe($markers)
        ->and($html)->toContain('id="map"')
        ->toContain('class="map-viewer__canvas embed-responsive embed-responsive-16by9"')
        ->not->toContain('style=')
        ->not->toContain('<b>clinic');
});

it('prints no markers, id or added class on a map without them', function (): void {
    expect(renderMap('labeled', medicalCenter(), 'Clinic'))
        ->toContain('class="map-viewer__canvas"')
        ->not->toContain('data-markers')
        ->not->toContain(' id=');
});

it('names the figure "Map" when no label is given', function (): void {
    // Render without a label
    $html = renderMap('bare', medicalCenter());

    // Expect the generic name and no invented placeholder
    expect($html)->toContain('aria-label="Map"')
        ->not->toContain('Map of');
});

it('escapes the label into the accessible name and the data attribute', function (): void {
    // Render with a label carrying markup
    $html = renderMap('labeled', medicalCenter(), 'A "quoted" <b>place</b>');

    // Expect it escaped in both places, with no attribute breakout
    expect($html)
        ->toContain('aria-label="Map of A &quot;quoted&quot; &lt;b&gt;place&lt;/b&gt;"')
        ->toContain('data-label="A &quot;quoted&quot; &lt;b&gt;place&lt;/b&gt;"')
        ->not->toContain('<b>place');
});

it('bakes in no external link', function (): void {
    // Render a labeled map
    $html = renderMap('labeled', medicalCenter(), 'UAMS Medical Center');

    // Expect no anchor element and no directions URL; a caller adds its own controls. The
    // attribution's link is escaped data for the script, not markup
    expect($html)->toContain('data-map-viewer')
        ->not->toMatch('/<a\b/')
        ->not->toContain('google.com');
});

it('uses the coordinate zoom, then the configured default, when no zoom is passed', function (): void {
    // Render a coordinate with its own zoom, and one without
    $stored = renderMap('bare', ['lat' => 34.7, 'lng' => -92.3, 'zoom' => 14]);
    config(['maps.viewer.default_zoom' => 11]);
    $configured = renderMap('bare', ['lat' => 34.7, 'lng' => -92.3]);

    // Expect the stored zoom, then the configured default
    expect($stored)->toContain('data-zoom="14"')
        ->and($configured)->toContain('data-zoom="11"');
});

it('lets the height and zoom parameters override the defaults', function (): void {
    // Render with height="400" and zoom="12" over a coordinate stored at zoom 16
    $html = renderMap('sized', medicalCenter());

    // Expect both parameters to win
    expect($html)->toContain('style="height: 400px;"')
        ->toContain('data-zoom="12"')
        ->not->toContain('data-zoom="16"');
});

it('loads the viewer stylesheet and script after the figure it renders', function (): void {
    // Render a map
    $html = renderMap('bare', medicalCenter());

    // Expect the map_viewer tag's elements once, after the figure closes
    $assets = app(MapViewer::class)->index();
    $figureEnd = strpos($html, '</figure>');
    if ($figureEnd === false) {
        throw new RuntimeException('The rendered map has no closing figure tag.');
    }
    expect(substr_count($html, $assets))->toBe(1)
        ->and(strpos($html, $assets))->toBeGreaterThan($figureEnd);
});

it('renders nothing for an empty or null coordinate', function (): void {
    // Expect no markup at all for either
    expect(trim(renderMap('bare', null)))->toBe('')
        ->and(trim(renderMap('bare', [])))->toBe('');
});

it('renders nothing, not even the static image, when no tile URL is configured', function (): void {
    // Turn the tiles off while the static image is on
    config(['maps.viewer.tile_url' => '', 'maps.viewer.static_url' => 'https://static.example.test/map?center={lat},{lng}&zoom={zoom}']);

    // Expect no markup at all
    expect(trim(renderMap('labeled', medicalCenter(), 'UAMS Medical Center')))->toBe('');
});

it('puts a decorative static image inside noscript when static_url is configured', function (): void {
    // Configure the static image
    config(['maps.viewer.static_url' => 'https://static.example.test/map?center={lat},{lng}&zoom={zoom}&size=600x360']);

    // Render a labeled map
    $html = renderMap('labeled', medicalCenter(), 'UAMS Medical Center');

    // Expect one image, inside noscript, with an empty alt and the substituted coordinate and zoom
    expect($html)
        ->toMatch('/<noscript><img class="map-viewer__static" src="[^"]*" alt=""><\/noscript>/')
        ->toContain('center=34.7492719,-92.3198281')
        ->toContain('zoom=16')
        ->toContain('aria-label="Map of UAMS Medical Center"')
        ->and(substr_count($html, '<img'))->toBe(1);
});

it('frames the configured default zoom into the static image when the coordinate has none', function (): void {
    // Configure the static image and a default zoom
    config(['maps.viewer.static_url' => 'https://static.example.test/map?center={lat},{lng}&zoom={zoom}', 'maps.viewer.default_zoom' => 13]);

    // Render a coordinate with no zoom
    $html = renderMap('bare', ['lat' => 34.7492719, 'lng' => -92.3198281]);

    // Expect the default in both the canvas and the image URL
    expect($html)->toContain('data-zoom="13"')
        ->toContain('zoom=13');
});

it('renders no static image while static_url is unset', function (): void {
    // Expect the shipped default to leave the image off
    expect(config('maps.viewer.static_url'))->toBe('');
    $html = renderMap('labeled', medicalCenter(), 'UAMS Medical Center');

    // Expect the map without any image
    expect($html)->toContain('data-map-viewer')
        ->not->toContain('<noscript>')
        ->not->toContain('map-viewer__static')
        ->not->toContain('<img');
});

it('escapes a hostile static_url template into the image source', function (): void {
    // Configure a template that tries to break out of the attribute
    config(['maps.viewer.static_url' => 'https://s.test/?c={lat},{lng}"><script>alert(1)</script>']);

    // Render a map
    $html = renderMap('bare', medicalCenter());

    // Expect the markup escaped
    expect($html)->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;');
});

it('searches the add-on views after the site views', function (): void {
    // Read the view finder's locations
    $finder = view()->getFinder();
    if (! $finder instanceof FileViewFinder) {
        throw new RuntimeException('The view finder is not a FileViewFinder, so its locations cannot be read.');
    }
    $paths = array_map(realpath(...), $finder->getPaths());

    // Expect the site's views before the add-on's, and the add-on's present
    $site = array_search(realpath(resource_path('views')), $paths, true);
    $addon = array_search(realpath(ServiceProvider::VIEWS_PATH), $paths, true);
    if (! is_int($site) || ! is_int($addon)) {
        throw new RuntimeException('The site views or the add-on views are not a view location.');
    }
    expect($site)->toBeLessThan($addon);
});

it('lets a site partial of the same name override the add-on partial', function (): void {
    // Give this worker its own site views directory holding a partials/map of its own
    $site = sys_get_temp_dir().'/aether-map-embeds-site-views-'.(ParallelTesting::token() ?: 'serial').'-'.uniqid();
    File::ensureDirectoryExists($site.'/partials');
    File::put($site.'/partials/map.antlers.html', 'SITE MAP PARTIAL');

    // Put it where the site's views sit in the search order, ahead of the add-on's
    $finder = view()->getFinder();
    if (! $finder instanceof FileViewFinder) {
        throw new RuntimeException('The view finder is not a FileViewFinder, so its locations cannot be read.');
    }
    $paths = $finder->getPaths();
    $position = array_search(realpath(resource_path('views')), array_map(realpath(...), $paths), true);
    if (! is_int($position)) {
        throw new RuntimeException('The site views are not a view location.');
    }
    array_splice($paths, $position, 1, [$site]);
    $finder->setPaths($paths);
    $finder->flush();

    // Expect the site's partial, not the add-on's
    try {
        expect(trim(renderMap('bare', medicalCenter())))->toBe('SITE MAP PARTIAL');
    } finally {
        File::deleteDirectory($site);
    }
});
