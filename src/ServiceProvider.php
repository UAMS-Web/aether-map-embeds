<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\MapEmbeds;

use Illuminate\Support\Arr;
use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\MapEmbeds\Tags\DirectionsUrl;
use UAMSWeb\Aether\MapEmbeds\Tags\MapViewer;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. Register the add-on's tags, fieldtypes, listeners, routes and
 * the like here, using the properties `AddonServiceProvider` documents, or in
 * `bootAddon()` for anything that needs Statamic booted first.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The add-on's views, searched after the site's own, so `partial:map` finds the add-on's
     * partial and a site's partial of the same name wins.
     */
    public const string VIEWS_PATH = __DIR__.'/../resources/views';

    /**
     * The Vite build of the Control Panel assets. `input` and `publicDirectory`
     * must match `vite.config.js`; the built files are committed under
     * `resources/dist`.
     *
     * @var array{input: list<string>, publicDirectory: string}
     */
    // A property default holds no executable line, so coverage reports each item as uncovered
    // although tests/Unit/ViteBuildTest.php pins the whole array against vite.config.js.
    // The one marker below removes all four item mutants, for that one reason.
    // check-mutate-ignore-breadth reports a marker that removes more than one, so it is recorded
    // in tests/mutate-ignore-breadth.baseline.json; remove that entry when the marker goes.
    // @pest-mutate-ignore: RemoveArrayItem
    protected $vite = [
        'input' => [
            'resources/js/cp.js',
            'resources/css/cp.css',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    /**
     * Merge the viewer's defaults into the `maps` configuration, and let Antlers read them.
     *
     * The merge is by top-level group, so a host's own `maps.viewer` group wins whole, and the
     * `maps` groups this add-on does not carry are left as the host and other add-ons set them.
     * The allowlist entry is added on every boot, outside the merge, so a cached configuration
     * still exposes `config:maps:viewer` to Antlers.
     */
    #[\Override]
    public function register(): void
    {
        // Fill in the viewer group under the maps key
        $this->mergeConfigFrom(__DIR__.'/../config/maps.php', 'maps');

        // Expose the viewer group to Antlers, keeping Statamic's defaults when the host lists none
        $allowlist = collect(Arr::wrap(config('statamic.system.view_config_allowlist', ['@default'])));
        config(['statamic.system.view_config_allowlist' => $allowlist->push('maps.viewer')->unique()->all()]);
    }

    /**
     * Boot the add-on once Statamic has booted.
     *
     * The add-on's views are added as the last view location rather than only under its
     * namespace, because Statamic's `partial` tag looks a partial up by its bare name: the
     * site's `resources/views` comes first, so a site partial of the same name overrides the
     * add-on's. The directions script and the built map viewer are published under the add-on's
     * own tag, its slug, which Statamic publishes after `statamic:install` runs, so a host serves
     * them from `public/` with no build step.
     */
    public function bootAddon(): void
    {
        // Let partial:map resolve to the add-on's partial, after every location the site has
        $this->app->make('view')->addLocation(self::VIEWS_PATH);

        // Publish the directions script and the built map viewer with the add-on's other public files
        $this->publishes(
            [
                DirectionsUrl::SCRIPT_SOURCE => public_path(DirectionsUrl::SCRIPT_PATH),
                MapViewer::DIST_SOURCE => public_path(MapViewer::PUBLIC_PATH),
            ],
            'aether-map-embeds',
        );
    }
}
