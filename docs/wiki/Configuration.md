The settings the add-on reads: the `viewer` group of the site's `maps` configuration. The `partials/map` partial, its viewer script and the `static_map_url` tag read it.

## Where the settings live

The add-on merges its `viewer` group into the site's `maps` configuration, so `config('maps.viewer.tile_url')` and the rest work on a site that sets nothing. It fills in only `viewer`: the other `maps` groups (`default`, `tiles`, `aerial`, `nominatim`, `census`) belong to `aether-fieldtypes` and the site (see [What belongs elsewhere](What-belongs-elsewhere.md)). A site whose own `config/maps.php` defines `viewer` keeps its group whole, so a site that defines the group sets every key it needs.

Each key reads an environment variable, so a site usually changes a setting in `.env` rather than in a published file.

The add-on also adds `maps.viewer` to `statamic.system.view_config_allowlist`, keeping Statamic's defaults when the site lists none, so a template reads the group as `config:maps:viewer`.

The add-on's own configuration file, `config/aether-map-embeds.php`, holds no settings. A site publishes it with `php artisan vendor:publish --tag=aether-map-embeds-config`, but there is nothing in it to change.

## The `maps.viewer` keys

| Key | Environment variable | Default | Read by | Effect |
| --- | --- | --- | --- | --- |
| `provider` | `MAP_VIEWER_PROVIDER` | `xyz` | partial, viewer script | The tile-layer adapter. `xyz` renders any standard `{z}/{x}/{y}` raster tile service; any other value falls back to `xyz`. |
| `tile_url` | `MAP_VIEWER_TILE_URL` | `https://tile.openstreetmap.org/{z}/{x}/{y}.png` | partial, viewer script | The tile URL template. Empty turns the interactive map off, and the partial then renders nothing. A keyed provider takes its key in the URL's query string. |
| `tile_attribution` | `MAP_VIEWER_TILE_ATTRIBUTION` | `&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors` | partial, viewer script | The attribution HTML shown with the tiles. |
| `tile_max_zoom` | `MAP_VIEWER_TILE_MAX_ZOOM` | `19` | partial, viewer script | The highest zoom the tile source serves. |
| `tile_subdomains` | `MAP_VIEWER_TILE_SUBDOMAINS` | empty | partial, viewer script | The values of a `{s}` placeholder in the tile URL, for a URL that has one. |
| `default_zoom` | `MAP_VIEWER_DEFAULT_ZOOM` | `16` | partial, `static_map_url` | The zoom for a coordinate stored without one. |
| `static_url` | `MAP_VIEWER_STATIC_URL` | empty | `static_map_url` | The no-JavaScript image template, with `{lat}`, `{lng}` and `{zoom}` placeholders. Empty turns the image off. See [Static map image](Static-map-image.md). |

**Note:** the interactive map's tile source is kept apart from the Control Panel picker's (`maps.tiles`, in `aether-fieldtypes`), so the public map can point at a licensed provider without changing the picker.

## Tiles on a high-traffic site

The default `tile_url` is OpenStreetMap's own tile server, so the map works as soon as the add-on is installed. The [OSM Tile Usage Policy](https://operations.osmfoundation.org/policies/tiles/) does not allow heavy or bulk use of those servers. A public site with real traffic points `MAP_VIEWER_TILE_URL` at a licensed or self-hosted tile service, and sets `MAP_VIEWER_TILE_ATTRIBUTION` to the credit that service asks for.

## Example

A site that uses a hosted tile service with subdomains and a static image service:

```ini
MAP_VIEWER_TILE_URL="https://{s}.tiles.example.com/{z}/{x}/{y}.png?key=YOUR_KEY"
MAP_VIEWER_TILE_SUBDOMAINS=abc
MAP_VIEWER_TILE_ATTRIBUTION="&copy; Example Maps"
MAP_VIEWER_STATIC_URL="https://static.example.com/map.png?center={lat},{lng}&zoom={zoom}&key=YOUR_KEY"
```
