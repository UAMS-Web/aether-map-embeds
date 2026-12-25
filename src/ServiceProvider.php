<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\MapEmbeds;

use Illuminate\Support\Arr;
use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\MapEmbeds\Tags\DirectionsUrl;
use UAMSWeb\Aether\MapEmbeds\Tags\MapViewer;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. Statamic finds the tags in `src/Tags` and serves
 * `resources/fieldsets/` as `aether-map-embeds::<handle>`. `bootAddon()` serves the
 * views and registers the Map block and the Map Bard set with the page builder.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The add-on's views, searched after the site's own, so `partial:map` finds the add-on's
     * partial and a site's partial of the same name wins.
     */
    public const string VIEWS_PATH = __DIR__.'/../resources/views';

    /**
     * The Map block's handle in the page builder replicator, unchanged from when the page builder
     * registered it, so stored page content keeps rendering.
     */
    public const string BLOCK = 'uamsweb_block_map';

    /**
     * The Map set's handle in the Bard field, unchanged from when the page builder registered it.
     */
    public const string SET = 'map';

    /**
     * The fieldset the block and the set both import, served from `resources/fieldsets`.
     */
    public const string FIELDSET = 'aether-map-embeds::uamsweb_common_map';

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
     * them from `public/` with no build step. The Map block and set are then registered with the
     * page builder, whose own provider binds the registry.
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

        // Offer the Map block and the Map Bard set in the page builder
        self::registerWithPageBuilder($this->app->make(BlockRegistry::class));
    }

    /**
     * Register the Map block and the Map Bard set on the page builder's registry.
     *
     * The page builder releases `composer.json` allows ship neither (it dropped them in v0.10.0),
     * so both handles are this add-on's to register. The display name, instructions, icon, group
     * and order are the ones the page builder used, so the pickers list Map where they did. An
     * option equal to the registry's default is left out: the `interactive` group for both, the
     * block's order of 100, and the set's display name, which the registry derives from `map`.
     *
     * @param  BlockRegistry  $registry  The registry the page builder binds.
     */
    public static function registerWithPageBuilder(BlockRegistry $registry): void
    {
        // The Map block, in the Interactive group of the page builder replicator at the default order
        $registry->registerBlock(self::BLOCK, self::FIELDSET, [
            'display' => 'Map',
            'instructions' => 'Embed an interactive map at a coordinate.',
            'icon' => 'globe-world-wide-web',
        ]);

        // The Map set, last in the Interactive group of the Bard field
        $registry->registerSet(self::SET, self::FIELDSET, [
            'instructions' => 'Embed an interactive map at a coordinate.',
            'icon' => 'globe-world-wide-web',
            'order' => 50,
        ]);
    }
}
