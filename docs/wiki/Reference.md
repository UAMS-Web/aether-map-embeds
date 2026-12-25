One page per area of the add-on:

- [Configuration](Configuration.md): the `maps.viewer` settings, their environment variables and defaults.
- [Map viewer partial](Map-viewer-partial.md): the `partials/map` partial, the attributes it renders, the `map_viewer` tag and the viewer script.
- [Static map image](Static-map-image.md): the `static_map_url` tag and the no-JavaScript image.
- [Map block and Bard set](Map-block-and-Bard-set.md): the Page Builder block and the Bard set.
- [What belongs elsewhere](What-belongs-elsewhere.md): what the neighboring add-ons keep.

This page holds the directions link: the `directions_url` tag and its script.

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

## Example

```antlers
{{ directions_url lat="34.7487" lng="-92.3197" }}
```

renders `https://www.google.com/maps/dir/?api=1&destination=34.7487%2C-92.3197`.
