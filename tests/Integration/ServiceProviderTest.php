<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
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

it('copies its config file to the app config directory when the host publishes the tag', function (): void {
    // A filesystem that records each copy instead of writing it. The destination is the shared
    // Testbench skeleton's config/, which every parallel worker lists and loads as it boots, so a
    // real copy there, deleted afterwards, failed whichever worker was booting (#24)
    $files = new class extends Filesystem
    {
        /** @var array<string, string> Each destination the command copied to, and its source. */
        public array $copies = [];

        #[Override]
        public function exists($path): bool
        {
            // Report no published copy, so a file at the destination cannot make the command skip it
            return $path === config_path('aether-map-embeds.php') ? false : parent::exists($path);
        }

        #[Override]
        public function copy($path, $target): bool
        {
            // Record the copy and write nothing
            $this->copies[$target] = (string) realpath($path);

            return true;
        }
    };
    app()->instance('files', $files);

    // Publish the tag the README names
    expect(Artisan::call('vendor:publish', ['--tag' => 'aether-map-embeds-config']))->toBe(0);

    // Expect one copy, from the package config to the app's config directory
    expect($files->copies)->toBe([config_path('aether-map-embeds.php') => realpath(__DIR__.'/../../config/aether-map-embeds.php')]);
});
