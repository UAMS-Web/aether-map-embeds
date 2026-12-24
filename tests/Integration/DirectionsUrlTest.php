<?php

declare(strict_types=1);

use Statamic\Facades\Addon;
use Statamic\Fields\Value;
use UAMSWeb\Aether\MapEmbeds\ServiceProvider;
use UAMSWeb\Aether\MapEmbeds\Tags\DirectionsUrl;

/**
 * The `directions_url` tag: the universal directions URL over sample coordinates, the empty
 * result a caller falls back from, the script element, and the script's publish path.
 *
 * @command  vendor/bin/pest tests/Integration/DirectionsUrlTest.php
 */
/**
 * Render a fixture template with the given context.
 *
 * The fixture goes through the view factory rather than `Antlers::parse()`, which did not
 * resolve an add-on tag when tried here, while a rendered view does.
 *
 * @param  string  $template  The fixture's name under `tests/Fixtures/views/directions`
 * @param  array<string, mixed>  $context  The variables in scope
 * @return string The rendered output
 */
function renderDirections(string $template, array $context = []): string
{
    return trim(view()->file(__DIR__.'/../Fixtures/views/directions/'.$template.'.antlers.html', $context)->render());
}

it('builds the directions URL from an augmented gps value', function (): void {
    // Render the tag over a gps value as the Gps fieldtype augments it
    $rendered = renderDirections('gps', ['map' => ['lat' => 34.7487, 'lng' => -92.3197, 'zoom' => 16]]);

    // Expect Google's universal URL to the coordinate, comma encoded
    expect($rendered)->toBe('https://www.google.com/maps/dir/?api=1&destination=34.7487%2C-92.3197');
});

it('builds the directions URL from lat and lng parameters', function (): void {
    // Render the tag over literal parameters, and over parameters bound to numbers
    $literal = renderDirections('literal');
    $bound = renderDirections('params', ['lat' => 35.0, 'lng' => -92.5]);

    // Expect the trailing zeros dropped from both
    expect($literal)->toBe('https://www.google.com/maps/dir/?api=1&destination=35%2C-92.5')
        ->and($bound)->toBe($literal);
});

it('reads a gps value wrapped in a Value', function (): void {
    // Call the tag with a Value, as a field passed through the cascade arrives; Statamic's
    // parameters unwrap it before the tag reads it
    $tag = app(DirectionsUrl::class);
    $tag->setProperties(['parser' => null, 'content' => '', 'context' => [], 'params' => ['gps' => new Value(['lat' => '34.1', 'lng' => '-92.2'])], 'tag' => 'directions_url', 'tag_method' => 'index']);

    // Expect the coordinate read through the Value
    expect($tag->index())->toBe('https://www.google.com/maps/dir/?api=1&destination=34.1%2C-92.2');
});

it('rounds to six decimal places and writes no exponent or negative zero', function (array $gps, string $destination): void {
    // Render the tag over a coordinate that a plain string cast would print badly
    $rendered = renderDirections('gps', ['map' => $gps]);

    // Expect plain decimals
    expect($rendered)->toBe('https://www.google.com/maps/dir/?api=1&destination='.$destination);
})->with([
    'a tiny value' => [['lat' => 0.00001, 'lng' => 1.0E-7], '0.00001%2C0'],
    'a negative tiny value' => [['lat' => -0.0000001, 'lng' => 10], '0%2C10'],
    'more than six places' => [['lat' => 34.12345678, 'lng' => -92.98765432], '34.123457%2C-92.987654'],
    'the limits' => [['lat' => -90, 'lng' => 180], '-90%2C180'],
]);

it('renders nothing for a missing or invalid coordinate', function (mixed $gps): void {
    // Render the tag over a value that is no usable coordinate
    $rendered = renderDirections('gps', ['map' => $gps]);

    // Expect an empty string, so the caller can fall back to its address link
    expect($rendered)->toBe('');
})->with([
    'null' => [null],
    'an empty array' => [[]],
    'lat only' => [['lat' => 34.7]],
    'lng only' => [['lng' => -92.3]],
    'empty strings' => [['lat' => '', 'lng' => '']],
    'a word' => [['lat' => 'north', 'lng' => -92.3]],
    'a latitude past 90' => [['lat' => 90.000001, 'lng' => 0]],
    'a latitude past -90' => [['lat' => -91, 'lng' => 0]],
    'a longitude past 180' => [['lat' => 0, 'lng' => 180.5]],
    'a longitude past -180' => [['lat' => 0, 'lng' => -181]],
    'an infinite value' => [['lat' => INF, 'lng' => 0]],
    'not a number' => [['lat' => NAN, 'lng' => 0]],
    'a boolean' => [['lat' => true, 'lng' => 0]],
]);

it('renders nothing without gps, lat or lng', function (): void {
    // Expect an empty string from a tag with no coordinate at all, and from a lat with no lng
    expect(renderDirections('bare'))->toBe('')
        ->and(renderDirections('params', ['lat' => 34.7, 'lng' => null]))->toBe('');
});

it('returns a module script element versioned by the script content', function (): void {
    // Render the script tag
    $rendered = renderDirections('script');

    // Expect the published path, as a module, with the first eight characters of its hash
    $version = substr((string) md5_file(DirectionsUrl::SCRIPT_SOURCE), 0, 8);
    expect($rendered)->toBe('<script type="module" src="'.asset('vendor/aether-map-embeds/js/directions.js').'?v='.$version.'"></script>');
});

it('publishes the directions script under the add-on tag', function (): void {
    // Read what the tag Statamic publishes after install, the add-on's slug, holds
    $slug = Addon::get('uams-web/aether-map-embeds')->slug();
    $paths = ServiceProvider::pathsToPublish(ServiceProvider::class, 'aether-map-embeds');

    // Expect the script copied from the package into the public vendor directory
    expect($slug)->toBe('aether-map-embeds')
        ->and(realpath(DirectionsUrl::SCRIPT_SOURCE))->toBeString()
        ->and($paths)->toHaveKey(DirectionsUrl::SCRIPT_SOURCE)
        ->and($paths[DirectionsUrl::SCRIPT_SOURCE])->toBe(public_path('vendor/aether-map-embeds/js/directions.js'));
});
