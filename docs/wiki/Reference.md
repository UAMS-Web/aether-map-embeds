The `directions_url` tag, the script it loads, and the `maps.viewer` configuration group.

## The `directions_url` tag

`{{ directions_url }}` returns Google's universal directions URL to a coordinate: `https://www.google.com/maps/dir/?api=1&destination=<lat>%2C<lng>`. It works on every platform, with or without JavaScript.

| Parameter | Values | Effect |
| --- | --- | --- |
| `gps` | the value of a `gps` field: an array with `lat` and `lng` | The coordinate. Pass it bound, as `:gps="map"`. |
| `lat`, `lng` | numbers, or numeric strings | The coordinate, when there is no `gps` value. |

The degrees are written with at most six decimal places and no trailing zeros. The tag returns an empty string when either member is missing, is not a number, or is outside -90 to 90 (latitude) or -180 to 180 (longitude).

`{{ directions_url:script }}` returns `<script type="module" src=".../vendor/aether-map-embeds/js/directions.js?v=<hash>">`. The `v` value changes when the script changes, so a browser fetches the new copy after an update. The element can appear more than once on a page.

## The script

On load, the script finds each `a[data-aether-directions]` whose destination is a coordinate and rewrites it:

| Platform | The link becomes |
| --- | --- |
| Android | `geo:<lat>,<lng>?q=<lat>,<lng>`, with any `target` removed |
| iPhone, iPad | `https://maps.apple.com/?daddr=<lat>,<lng>` |
| anything else | unchanged |

A link whose destination is an address is never changed. The add-on publishes the script to `public/vendor/aether-map-embeds/js/directions.js` under the `aether-map-embeds` tag, which `statamic:install` publishes.

## The `maps.viewer` settings

The add-on merges a `viewer` group into the site's `maps` configuration and lets templates read it as `config:maps:viewer`. Nothing in this release reads it yet: the map viewer that uses it arrives in a later release. A site whose own `config/maps.php` defines `viewer` keeps its group whole.

| Key | Environment variable | Default | Effect |
| --- | --- | --- | --- |
| `provider` | `MAP_VIEWER_PROVIDER` | `xyz` | The tile-layer adapter; `xyz` renders any standard {z}/{x}/{y} raster tile service. |
| `tile_url` | `MAP_VIEWER_TILE_URL` | OpenStreetMap's tile URL | The tile URL template. Empty turns the interactive map off. |
| `tile_attribution` | `MAP_VIEWER_TILE_ATTRIBUTION` | OpenStreetMap's credit | The attribution HTML shown with the tiles. |
| `tile_max_zoom` | `MAP_VIEWER_TILE_MAX_ZOOM` | `19` | The highest zoom the tile source serves. |
| `tile_subdomains` | `MAP_VIEWER_TILE_SUBDOMAINS` | empty | The values of a `{s}` placeholder in the tile URL. |
| `default_zoom` | `MAP_VIEWER_DEFAULT_ZOOM` | `16` | The zoom for a coordinate stored without one. |
| `static_url` | `MAP_VIEWER_STATIC_URL` | empty | The no-JavaScript static image template, with `{lat}`, `{lng}` and `{zoom}` placeholders. |

## Example

```antlers
{{ directions_url lat="34.7487" lng="-92.3197" }}
```

renders `https://www.google.com/maps/dir/?api=1&destination=34.7487%2C-92.3197`.
