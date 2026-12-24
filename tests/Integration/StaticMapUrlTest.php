<?php

declare(strict_types=1);

use UAMSWeb\Aether\MapEmbeds\Tags\StaticMapUrl;

/**
 * The `static_map_url` tag: the substituted URL, the empty result when the image is off or the
 * coordinate is not valid, and the zoom fallbacks (UAMS-Web/aether-map-embeds#7).
 *
 * @command  vendor/bin/pest tests/Integration/StaticMapUrlTest.php
 */
/**
 * Render a fixture template with the given context.
 *
 * The fixture goes through the view factory rather than `Antlers::parse()`, which does not
 * resolve an add-on tag, while a rendered view does.
 *
 * @param  string  $template  The fixture's name under `tests/Fixtures/views/static-map`
 * @param  array<string, mixed>  $context  The variables in scope
 * @return string The rendered output
 */
function renderStaticMap(string $template, array $context = []): string
{
    return trim(view()->file(__DIR__.'/../Fixtures/views/static-map/'.$template.'.antlers.html', $context)->render());
}

beforeEach(function (): void {
    // Configure a template with every placeholder
    config(['maps.viewer.static_url' => 'https://static.example.test/?c={lat},{lng}&z={zoom}']);
});

it('substitutes the coordinate and zoom into the configured template', function (): void {
    // Render the tag over bound values, and over the literal parameters of the README example
    $bound = renderStaticMap('bound', ['lat' => '34.7492719', 'lng' => '-92.3198281', 'zoom' => '16']);
    $literal = renderStaticMap('literal');

    // Expect each placeholder filled in
    expect($bound)->toBe('https://static.example.test/?c=34.7492719,-92.3198281&z=16')
        ->and($literal)->toBe('https://static.example.test/?c=34.7,-92.3&z=16');
});

it('returns an empty string when the template is empty or only whitespace', function (mixed $template): void {
    // Turn the image off
    config(['maps.viewer.static_url' => $template]);

    // Expect no URL for a valid coordinate
    expect(renderStaticMap('bound', ['lat' => '34.7', 'lng' => '-92.3', 'zoom' => '16']))->toBe('');
})->with([
    'empty' => [''],
    'whitespace' => ['   '],
    'unset' => [null],
]);

it('returns an empty string, not the whitespace, for a whitespace-only template', function (): void {
    // Call the tag directly, since a rendered view's trim would hide whitespace the tag returned
    config(['maps.viewer.static_url' => "  \t "]);
    $tag = app(StaticMapUrl::class);
    $tag->setProperties(['parser' => null, 'content' => '', 'context' => [], 'params' => ['lat' => '34.7', 'lng' => '-92.3'], 'tag' => 'static_map_url', 'tag_method' => 'index']);

    // Expect exactly an empty string
    expect($tag->index())->toBe('');
});

it('returns an empty string for a non-numeric coordinate', function (mixed $lat, mixed $lng): void {
    // Expect no URL, so no broken image is rendered
    expect(renderStaticMap('bound', ['lat' => $lat, 'lng' => $lng, 'zoom' => '16']))->toBe('');
})->with([
    'non-numeric latitude' => ['not-a-number', '-92.3'],
    'empty longitude' => ['34.7', ''],
    'null latitude' => [null, '-92.3'],
]);

it('returns an empty string when the latitude is not passed', function (): void {
    // Render a tag call with no lat parameter at all
    expect(renderStaticMap('no-lat', ['lng' => '-92.3', 'zoom' => '16']))->toBe('');
});

it('writes an exponent or padded coordinate as a plain number', function (): void {
    // Render the tag over numeric strings that is_numeric accepts but a URL should not carry
    $rendered = renderStaticMap('bound', ['lat' => '3.4e1', 'lng' => ' -9.23e1', 'zoom' => '16']);

    // Expect plain decimals
    expect($rendered)->toBe('https://static.example.test/?c=34,-92.3&z=16');
});

it('truncates a fractional zoom to an integer', function (): void {
    // Expect the zoom's integer part
    expect(renderStaticMap('bound', ['lat' => '34.7', 'lng' => '-92.3', 'zoom' => '15.8']))
        ->toBe('https://static.example.test/?c=34.7,-92.3&z=15');
});

it('falls back to the configured default zoom when the zoom is missing or not a number', function (?string $zoom, mixed $default, string $expected): void {
    // Set the configured default
    config(['maps.viewer.default_zoom' => $default]);

    // Render without a zoom parameter, or with a non-numeric one
    $rendered = $zoom === null
        ? renderStaticMap('no-zoom', ['lat' => '34.7', 'lng' => '-92.3'])
        : renderStaticMap('bound', ['lat' => '34.7', 'lng' => '-92.3', 'zoom' => $zoom]);

    // Expect the default, or street level when the default is not a number either
    expect($rendered)->toBe('https://static.example.test/?c=34.7,-92.3&z='.$expected);
})->with([
    'no zoom, integer default' => [null, 13, '13'],
    'no zoom, numeric-string default' => [null, '12', '12'],
    'non-numeric zoom' => ['close', 11, '11'],
    'no zoom, no numeric default' => [null, null, '16'],
]);

it('uses the shipped default zoom when the host sets none', function (): void {
    // Expect the add-on's default_zoom of 16
    expect(config('maps.viewer.default_zoom'))->toBe(16)
        ->and(renderStaticMap('no-zoom', ['lat' => '34.7', 'lng' => '-92.3']))->toBe('https://static.example.test/?c=34.7,-92.3&z=16');
});
