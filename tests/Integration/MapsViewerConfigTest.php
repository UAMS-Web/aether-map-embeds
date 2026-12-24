<?php

declare(strict_types=1);

use Statamic\Facades\Antlers;
use Statamic\View\Cascade;
use UAMSWeb\Aether\Fieldtypes\ServiceProvider as FieldtypesServiceProvider;
use UAMSWeb\Aether\MapEmbeds\ServiceProvider;

/**
 * The `maps.viewer` group: the defaults and environment variables the host's
 * `config/maps.php` uses, a host group that wins, the other `maps` groups left
 * alone, and the group readable from Antlers.
 *
 * @command  vendor/bin/pest tests/Integration/MapsViewerConfigTest.php
 */

/**
 * The viewer group as `UAMS-Web/uams-statamic`'s `config/maps.php` defines it with no
 * `MAP_VIEWER_*` variable set.
 *
 * @return array<string, int|string> Each viewer key and its default.
 */
function hostViewerDefaults(): array
{
    return [
        'provider' => 'xyz',
        'tile_url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        'tile_attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        'tile_max_zoom' => 19,
        'tile_subdomains' => '',
        'default_zoom' => 16,
        'static_url' => '',
    ];
}

it('returns the host defaults for every viewer key', function (): void {
    // Expect the whole group, keys and values, to match the host's
    expect(config('maps.viewer'))->toBe(hostViewerDefaults());
});

it('reads each viewer key from its MAP_VIEWER_ variable', function (string $key, string $variable, string $value, int|string $expected): void {
    // Set the variable for this process only, and read the add-on's file afresh
    $_SERVER[$variable] = $value;

    try {
        /** @var array{viewer: array<string, int|string>} $maps */
        $maps = require __DIR__.'/../../config/maps.php';
    } finally {
        unset($_SERVER[$variable]);
    }

    // Expect the variable's value, cast as the key casts it
    expect($maps['viewer'][$key])->toBe($expected);
})->with([
    'provider' => ['provider', 'MAP_VIEWER_PROVIDER', 'bing', 'bing'],
    'tile_url' => ['tile_url', 'MAP_VIEWER_TILE_URL', 'https://tiles.example.test/{z}/{x}/{y}.png', 'https://tiles.example.test/{z}/{x}/{y}.png'],
    'tile_attribution' => ['tile_attribution', 'MAP_VIEWER_TILE_ATTRIBUTION', 'Example tiles', 'Example tiles'],
    'tile_max_zoom' => ['tile_max_zoom', 'MAP_VIEWER_TILE_MAX_ZOOM', '17', 17],
    'tile_subdomains' => ['tile_subdomains', 'MAP_VIEWER_TILE_SUBDOMAINS', 'abc', 'abc'],
    'default_zoom' => ['default_zoom', 'MAP_VIEWER_DEFAULT_ZOOM', '12', 12],
    'static_url' => ['static_url', 'MAP_VIEWER_STATIC_URL', 'https://static.example.test/{lat},{lng},{zoom}.png', 'https://static.example.test/{lat},{lng},{zoom}.png'],
]);

it('keeps a viewer group the host defines whole', function (): void {
    // A host config/maps.php that sets only part of the viewer group
    config(['maps' => ['viewer' => ['tile_url' => 'https://host.example.test/{z}/{x}/{y}.png']]]);

    // Register the add-on's defaults again, as a boot with that host config would
    new ServiceProvider(app())->register();

    // Expect the host's group unchanged, with none of the add-on's keys merged in
    expect(config('maps.viewer'))->toBe(['tile_url' => 'https://host.example.test/{z}/{x}/{y}.png']);
});

it('leaves the other maps groups as the host defines them', function (): void {
    // A host config/maps.php with the groups this add-on does not carry
    $host = [
        'default' => ['zoom' => 9],
        'tiles' => ['url' => 'https://picker.example.test/{z}/{x}/{y}.png'],
        'aerial' => ['url' => 'https://aerial.example.test/{z}/{y}/{x}'],
        'nominatim' => ['enabled' => false],
        'census' => ['enabled' => false],
    ];
    config(['maps' => $host]);

    // Register the add-on's defaults again
    new ServiceProvider(app())->register();

    // Expect every host group unchanged, and the viewer group filled in
    expect(config('maps'))->toBe(['viewer' => hostViewerDefaults(), ...$host]);
});

it('leaves the picker tiles that aether-fieldtypes sets, in either boot order', function (bool $fieldtypesFirst): void {
    // The groups aether-fieldtypes ships, read from its own file
    /** @var array{tiles: array{url: string}, aerial: array{url: string}} $fieldtypes */
    $fieldtypes = require dirname((string) new ReflectionClass(FieldtypesServiceProvider::class)->getFileName(), 2).'/config/maps.php';

    // Start from no maps config, then register both add-ons in the order under test
    config(['maps' => []]);
    $providers = [new FieldtypesServiceProvider(app()), new ServiceProvider(app())];
    foreach ($fieldtypesFirst ? $providers : array_reverse($providers) as $provider) {
        $provider->register();
    }

    // Expect the picker and aerial tiles as aether-fieldtypes sets them, and the viewer group present
    expect(config('maps.tiles.url'))->toBe($fieldtypes['tiles']['url'])
        ->and(config('maps.aerial.url'))->toBe($fieldtypes['aerial']['url'])
        ->and(config('maps.viewer'))->toBe(hostViewerDefaults());
})->with(['aether-fieldtypes first' => [true], 'this add-on first' => [false]]);

it('adds maps.viewer to the view config allowlist and keeps Statamic defaults', function (): void {
    // Expect Statamic's default set and the viewer group
    expect(config('statamic.system.view_config_allowlist'))->toBe(['@default', 'maps.viewer']);
});

it('adds maps.viewer to an allowlist the host sets, once', function (): void {
    // A host allowlist that already names other keys, then a second registration
    config(['statamic.system.view_config_allowlist' => ['@default', 'app.name']]);
    new ServiceProvider(app())->register();
    new ServiceProvider(app())->register();

    // Expect the host's keys kept and the viewer group added once
    expect(config('statamic.system.view_config_allowlist'))->toBe(['@default', 'app.name', 'maps.viewer']);
});

it('reads the viewer group as config:maps:viewer in an Antlers template', function (): void {
    // A non-default viewer value, so the template cannot pass on a value it did not read, and a
    // picker value the allowlist does not name
    config(['maps.viewer.tile_url' => 'https://antlers.example.test/{z}/{x}/{y}.png', 'maps.tiles.url' => 'https://picker.example.test/{z}/{x}/{y}.png']);

    // Render the template with the config variable the cascade gives every view
    $rendered = (string) Antlers::parse('{{ config:maps:viewer:tile_url }}|{{ config:maps:tiles:url }}', ['config' => Cascade::config()]);

    // Expect the viewer key, and nothing for a maps group the allowlist does not name
    expect($rendered)->toBe('https://antlers.example.test/{z}/{x}/{y}.png|');
});
