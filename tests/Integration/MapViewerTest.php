<?php

declare(strict_types=1);

use UAMSWeb\Aether\MapEmbeds\ServiceProvider;
use UAMSWeb\Aether\MapEmbeds\Tags\MapViewer;

/**
 * The `map_viewer` tag: the stylesheet and module script elements of the built viewer, and
 * the publish path of the built directory (UAMS-Web/aether-map-embeds#9).
 *
 * @command  vendor/bin/pest tests/Integration/MapViewerTest.php
 */
/**
 * The elements the tag is expected to return, versioned by the committed build.
 *
 * @return string The link and script elements
 */
function expectedMapViewerAssets(): string
{
    $css = substr((string) md5_file(MapViewer::DIST_SOURCE.'/map-viewer.css'), 0, 8);
    $js = substr((string) md5_file(MapViewer::DIST_SOURCE.'/map-viewer.js'), 0, 8);

    return '<link rel="stylesheet" href="'.asset('vendor/aether-map-embeds/viewer/map-viewer.css').'?v='.$css.'">'
        .'<script type="module" src="'.asset('vendor/aether-map-embeds/viewer/map-viewer.js').'?v='.$js.'"></script>';
}

it('ships a built script and stylesheet', function (): void {
    // Expect both built files in the committed directory, each with content
    expect(MapViewer::DIST_SOURCE.'/map-viewer.js')->toBeFile()
        ->and(MapViewer::DIST_SOURCE.'/map-viewer.css')->toBeFile()
        ->and(filesize(MapViewer::DIST_SOURCE.'/map-viewer.js'))->toBeGreaterThan(0)
        ->and(filesize(MapViewer::DIST_SOURCE.'/map-viewer.css'))->toBeGreaterThan(0);
});

it('returns the stylesheet link and module script versioned by each file', function (): void {
    // Render the tag
    $rendered = trim(view()->file(__DIR__.'/../Fixtures/views/map-viewer/assets.antlers.html')->render());

    // Expect the published paths, with the first eight characters of each file's hash
    expect($rendered)->toBe(expectedMapViewerAssets());
});

it('versions the stylesheet and the script separately', function (): void {
    // Read the two versions the tag puts on the URLs
    preg_match_all('/\?v=([0-9a-f]{8})/', app(MapViewer::class)->index(), $matches);

    // Expect one version per file, and the two to differ, as the files do
    expect($matches[1])->toHaveCount(2)
        ->and($matches[1][0])->not->toBe($matches[1][1]);
});

it('publishes the built viewer directory under the add-on tag', function (): void {
    // Read what the add-on tag publishes
    $paths = ServiceProvider::pathsToPublish(ServiceProvider::class, 'aether-map-embeds');

    // Expect the built directory copied into the public vendor directory
    expect(realpath(MapViewer::DIST_SOURCE))->toBeString()
        ->and($paths)->toHaveKey(MapViewer::DIST_SOURCE)
        ->and($paths[MapViewer::DIST_SOURCE])->toBe(public_path('vendor/aether-map-embeds/viewer'));
});
