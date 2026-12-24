<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Front-end map viewer
|--------------------------------------------------------------------------
|
| The add-on merges this file into the application's `maps` configuration, so
| `config('maps.viewer.tile_url')` and the rest work on a site that defines no
| `viewer` group of its own. The merge fills in only the `viewer` group: the
| other `maps` groups (`default`, `tiles`, `aerial`, `nominatim`, `census`) are
| left to `uams-web/aether-fieldtypes` and the host. A host whose own
| `config/maps.php` defines `viewer` keeps its group whole.
|
| The provider also adds `maps.viewer` to `statamic.system.view_config_allowlist`,
| so Antlers templates read the group as `config:maps:viewer`.
|
| The tile source is kept separate from the Control Panel picker's
| (`maps.tiles`), so the public map can point at a licensed provider without
| changing the picker. The default `xyz` provider renders any standard
| {z}/{x}/{y} raster tile service, hosted or self-hosted, with a keyed
| provider's API key in the URL's query string.
|
| Defaults to OpenStreetMap so the viewer works out of the box. The OSM Tile
| Usage Policy (https://operations.osmfoundation.org/policies/tiles/) prohibits
| heavy or bulk use of OpenStreetMap's own tile servers, so a high-traffic public site
| points `MAP_VIEWER_TILE_URL` at a licensed or self-hosted provider.
|
*/

return [

    'viewer' => [

        // The tile-layer adapter: `xyz` for a standard {z}/{x}/{y} raster service
        'provider' => env('MAP_VIEWER_PROVIDER', 'xyz'),

        // The tile URL template; empty turns the interactive map off
        'tile_url' => env('MAP_VIEWER_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),

        // The attribution HTML the map shows for the tile source
        'tile_attribution' => env(
            'MAP_VIEWER_TILE_ATTRIBUTION',
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        ),

        // The highest zoom level the tile source serves
        'tile_max_zoom' => (int) env('MAP_VIEWER_TILE_MAX_ZOOM', 19),

        // The values of the `{s}` placeholder, for a tile URL that has one; empty for none
        'tile_subdomains' => env('MAP_VIEWER_TILE_SUBDOMAINS', ''),

        // The street-level zoom for one known location whose stored coordinate has no zoom
        'default_zoom' => (int) env('MAP_VIEWER_DEFAULT_ZOOM', 16),

        // The no-JavaScript static image: a URL template with `{lat}`, `{lng}` and `{zoom}`
        // placeholders, filled in by the `static_map_url` tag. Empty turns the fallback image off.
        'static_url' => env('MAP_VIEWER_STATIC_URL', ''),

    ],

];
