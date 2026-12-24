<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Statamic\Facades\Addon;
use UAMSWeb\Aether\MapEmbeds\ServiceProvider;

/**
 * The add-on boots inside a minimal Statamic.
 *
 * @command  vendor/bin/pest tests/Integration/ServiceProviderTest.php
 */
it('is discovered by Statamic as an add-on', function (): void {
    // Expect the add-on among those Statamic booted
    expect(Addon::all()->map->package()->all())->toContain('uams-web/aether-map-embeds');
});

it('publishes its config file under the tag the README names', function (): void {
    // Read the paths published under the config tag
    $paths = ServiceProvider::pathsToPublish(null, 'aether-map-embeds-config');

    // Expect the package config to publish to the app's config directory
    expect(array_map(realpath(...), array_keys($paths)))->toBe([realpath(__DIR__.'/../../config/aether-map-embeds.php')])
        ->and(array_values($paths))->toBe([config_path('aether-map-embeds.php')]);
});

it('registers its service provider with the application', function (): void {
    // Expect the provider among those the application loaded
    expect(app()->getProviders(ServiceProvider::class))->toHaveCount(1)
        ->and(app()->providerIsLoaded(ServiceProvider::class))->toBeTrue();
});

it('writes its config file when the host publishes the tag', function (): void {
    // Start from no published copy, so a copy left by an earlier run cannot pass the test
    $published = config_path('aether-map-embeds.php');
    File::delete($published);

    try {
        // Publish the tag the README names
        expect(Artisan::call('vendor:publish', ['--tag' => 'aether-map-embeds-config']))->toBe(0);

        // Expect the package config copied byte for byte
        expect($published)->toBeFile()
            ->and(File::get($published))->toBe(File::get(__DIR__.'/../../config/aether-map-embeds.php'));
    } finally {
        // Remove the copy, so later boots read the package config alone
        File::delete($published);
    }
});
