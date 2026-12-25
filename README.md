# Aether Map Embeds

A Statamic add-on for the map embeds of the UAMS Statamic sites: a purpose-neutral viewer that shows a map of one point, and the editor entry points that place it on a page.

It holds the `maps.viewer` configuration group (see [Configuration](#configuration)), the `partials/map` viewer partial and its interactive viewer (see [Map viewer partial](#map-viewer-partial)), the `directions_url` tag (see [Directions links](#directions-links)), the `static_map_url` tag (see [Static map image](#static-map-image)), and the Map Page Builder block and Map Bard set (see [Map block and Bard set](#map-block-and-bard-set)).

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later
- [`uams-web/aether-page-builder`](https://github.com/UAMS-Web/aether-page-builder) 0.10.0 or later (below 1.0), for the Page Builder the Map block and Map Bard set register with
- [`uams-web/aether-fieldtypes`](https://github.com/UAMS-Web/aether-fieldtypes) 0.8.0 or later (below 1.0), for the `gps` value a map shows

Composer installs both with the add-on.

## What belongs elsewhere

This add-on shows a stored point on the public site. It stores no places and defines no data of its own:

- **`aether-fieldtypes`** keeps the `gps` fieldtype: the Control Panel picker, its address search and the `maps.tiles` settings the picker uses. This add-on reads the value that fieldtype saves.
- **`aether-geography`** keeps the blueprint of the `geographic_locations` collection. A geographic location is data; this add-on only draws a point an entry already holds.
- **`aether-campus`** keeps facilities, buildings and parking, and resolves their addresses. Finding a building's location is its job; showing that location on a map is this one's.
- **`aether-schema`** keeps structured data. This add-on emits no JSON-LD, so a map adds no coordinates to a page's schema.

## Installation

```bash
composer require uams-web/aether-map-embeds
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. To change the add-on's settings, publish its configuration to the host's `config/` directory:

```bash
php artisan vendor:publish --tag=aether-map-embeds-config
```

## Configuration

The add-on merges a `viewer` group into the application's `maps` configuration, with the same keys, defaults and environment variables as the `config/maps.php` of `UAMS-Web/uams-statamic`. It fills in only that group: the other `maps` groups belong to `aether-fieldtypes` and the host, and a host whose own `config/maps.php` defines `viewer` keeps its group whole. The add-on also adds `maps.viewer` to `statamic.system.view_config_allowlist`, so a template reads it as `config:maps:viewer`.

| Key | Environment variable | Default | What it does |
| --- | --- | --- | --- |
| `provider` | `MAP_VIEWER_PROVIDER` | `xyz` | The tile-layer adapter; `xyz` renders any standard {z}/{x}/{y} raster tile service. |
| `tile_url` | `MAP_VIEWER_TILE_URL` | OpenStreetMap's tile URL | The tile URL template. Empty turns the interactive map off. A high-traffic site points it at a licensed or self-hosted provider, per the [OSM Tile Usage Policy](https://operations.osmfoundation.org/policies/tiles/). |
| `tile_attribution` | `MAP_VIEWER_TILE_ATTRIBUTION` | OpenStreetMap's credit | The attribution HTML shown with the tiles. |
| `tile_max_zoom` | `MAP_VIEWER_TILE_MAX_ZOOM` | `19` | The highest zoom the tile source serves. |
| `tile_subdomains` | `MAP_VIEWER_TILE_SUBDOMAINS` | empty | The values of a `{s}` placeholder in the tile URL. |
| `default_zoom` | `MAP_VIEWER_DEFAULT_ZOOM` | `16` | The zoom for a location whose stored coordinate has none. |
| `static_url` | `MAP_VIEWER_STATIC_URL` | empty | The no-JavaScript static image template, with `{lat}`, `{lng}` and `{zoom}` placeholders. Empty turns the image off. |

## Map viewer partial

`{{ partial:map :coordinate="map" :label="title" height="360" }}` renders a `gps` coordinate as a `<figure class="map-viewer">` whose canvas carries the coordinate and the `maps.viewer` tile settings in `data-` attributes for the viewer script. It takes `coordinate` (required), `label` (the figure is named "Map of {label}", or "Map" without one), `height` in pixels (default 320) and `zoom` (default: the coordinate's own zoom, then `default_zoom`). It renders nothing when the coordinate is empty or `tile_url` is empty, and adds the `static_map_url` image inside `<noscript>` when `static_url` is set. The partial is purpose-neutral: a caller adds its own controls, such as a directions link.

The add-on's views are searched after the site's own, so a site's `resources/views/partials/map.antlers.html` replaces the add-on's partial.

When the partial renders a map it also calls `{{ map_viewer }}`, which returns the viewer's stylesheet link and module script. The script turns each canvas into an interactive Leaflet map centered on the coordinate at its zoom, with the configured tile layer and attribution, a marker titled with the label, and scroll-wheel zoom off so the page still scrolls; a `provider` other than `xyz` uses the `xyz` adapter. Leaflet is bundled into the script, so a page without a map loads neither, and a host needs no build step: Statamic publishes the built files to `public/vendor/aether-map-embeds/viewer` when `statamic:install` runs, and `php artisan vendor:publish --tag=aether-map-embeds --force` publishes them by hand. If the script does not run, the figure keeps its accessible name and the `<noscript>` image. A site partial that replaces the add-on's calls `{{ map_viewer }}` itself.

The viewer's sources are in `resources/frontend/map-viewer`. `npm run build` rebuilds `resources/dist/viewer` with `vite.viewer.config.js`; commit the output with any change to the sources or to Leaflet's version, which the `Built assets` job checks.

## Directions links

`{{ directions_url :gps="map" }}` returns Google's universal directions URL to a coordinate, which works on every platform and without JavaScript. It takes the value a `gps` field augments to, or `lat` and `lng` parameters, and returns an empty string when the coordinate is missing, not a number, or out of range, so a template can fall back to an address link. `{{ directions_url:script }}` returns a module script that rewrites each link marked `data-aether-directions`: on Android to a `geo:` URI, which opens the default maps app or the system chooser, and on iOS to an Apple Maps URL. Elsewhere, and for a link whose destination is an address, the link stays as it is.

```antlers
{{ if {directions_url :gps="map"} }}
    <a href="{{ directions_url :gps="map" }}" data-aether-directions target="_blank" rel="noopener noreferrer">Get Directions</a>
    {{ directions_url:script }}
{{ /if }}
```

The script element can appear more than once on a page: a link already rewritten is left alone. Statamic publishes the script to `public/vendor/aether-map-embeds/js/directions.js` when `statamic:install` runs, as a host's `composer install` does; `php artisan vendor:publish --tag=aether-map-embeds --force` publishes it by hand.

## Static map image

`{{ static_map_url :lat="coordinate:lat" :lng="coordinate:lng" :zoom="map_zoom" }}` fills the `{lat}`, `{lng}` and `{zoom}` placeholders of the `static_url` template with a coordinate, for an image a page shows when JavaScript is off. The zoom is optional and falls back to `default_zoom`, then to 16. The tag returns an empty string when `static_url` is empty, its default, or when the latitude or longitude is missing or not a number, so a template renders no image rather than a broken one.

```antlers
{{ if {static_map_url :lat="coordinate:lat" :lng="coordinate:lng"} }}
    <noscript><img src="{{ static_map_url :lat="coordinate:lat" :lng="coordinate:lng" }}" alt="Map"></noscript>
{{ /if }}
```

## Map block and Bard set

The add-on registers a Map block (`uamsweb_block_map`) in the Interactive group of the Page Builder replicator, and a Map set (`map`) in the Interactive group of the Bard field, through the page builder's block registry. Both import the add-on's `aether-map-embeds::uamsweb_common_map` fieldset: a `map` coordinate (`gps`), an optional `caption` that names the map, an optional `height` in pixels (at least 120) and an optional `zoom` override (1 to 19). The handles are the ones the page builder used before v0.10.0, so stored page content keeps rendering.

The block's view, `page_builder/_uamsweb_block_map`, renders the viewer partial inside the page builder's block wrapper; the set's view, `sets/_map`, renders it inside a `bard-set-map` element. Both render nothing when the coordinate is empty. A site's own view of the same name wins, and `aether-page-builder.blocks.disabled` or `aether-page-builder.sets.disabled` turns either off by handle. A site that installs the page builder without this add-on has no Map block or set.

## License

MIT. See [`LICENSE`](LICENSE).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest. `npm run test:scripts` runs the tests of the guards in `scripts/`.
