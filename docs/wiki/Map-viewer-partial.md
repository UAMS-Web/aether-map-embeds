The `partials/map` partial renders one stored coordinate as a map with a marker, and the `map_viewer` tag loads the script that makes it interactive. The partial is purpose-neutral: it draws a point and nothing about why the visitor is looking at it, so a caller adds its own controls, such as a [directions link](Reference.md#the-directions_url-tag).

## The partial

Since v0.2.0.

```antlers
{{ partial:map :coordinate="map" :label="title" height="360" }}
```

| Parameter | Values | Default | Effect |
| --- | --- | --- | --- |
| `coordinate` | the value of a `gps` field, bound | none | Required. The point the map centers on and marks. |
| `label` | text | none | Names the figure "Map of {label}" and titles the marker; without it the figure is named "Map". |
| `height` | pixels | `320` | The canvas height. |
| `zoom` | a number | the coordinate's own zoom, then `default_zoom`, then `16` | The zoom the map opens at. |
| `markers` | a list, bound | none | Numbered pins to draw in place of the one marker; see [Several pins on one map](#several-pins-on-one-map). |
| `canvas_id` | text | none | The canvas element's `id`. |
| `canvas_class` | class names | none | More classes for the canvas. They size it, so the inline `height` is left out. |

`markers`, `canvas_id` and `canvas_class` are available since v0.4.0.

The partial renders nothing when the coordinate is empty, or when `tile_url` is empty (see [Configuration](Configuration.md)).

## Several pins on one map

Pass `markers`, a list of arrays, to draw one numbered pin for each, in order:

| Key | Effect |
| --- | --- |
| `lat`, `lng` | The pin's position. A marker without both is left out. |
| `label` | What the pin marks, as plain text: its accessible name and its pop-up. |
| `url` | Optional. An `http` or `https` address the pop-up links to as "Get Directions", in a new tab. Any other address gives no link. |
| `link_label` | Optional. The link's accessible name, such as "Get directions to the parking area". |

A visitor opens a pop-up by choosing the pin with a pointer, or with the Enter key when the pin has focus. Two or more pins are all brought into view; a single one is centered at the map's zoom. `coordinate` is still required: it is the point the `<noscript>` image shows.

## What it renders

A `<figure class="map-viewer">` with an `aria-label`, holding a canvas `<div class="map-viewer__canvas">` with an inline `height` and these attributes, which the viewer script reads:

| Attribute | Value |
| --- | --- |
| `data-map-viewer` | Present on every canvas; the script finds canvases by it. |
| `data-lat`, `data-lng` | The coordinate. |
| `data-zoom` | The zoom the map opens at. |
| `data-provider` | `maps.viewer.provider`, or `xyz` when it is empty. |
| `data-tile-url` | `maps.viewer.tile_url`. |
| `data-attribution` | `maps.viewer.tile_attribution`, escaped. |
| `data-max-zoom` | `maps.viewer.tile_max_zoom`, or `19` when it is empty. |
| `data-subdomains` | `maps.viewer.tile_subdomains`. |
| `data-label` | The `label` parameter, escaped; empty without one. |
| `data-markers` | The `markers` parameter as JSON, escaped; absent without one. |

When `static_url` is set, the figure also holds `<noscript><img class="map-viewer__static" src="..." alt=""></noscript>`, the image the [`static_map_url` tag](Static-map-image.md) builds. The image is decorative because the figure already carries the accessible name.

For example, `{{ partial:map :coordinate="map" label="UAMS Medical Center" }}` with the default settings renders:

```html
<figure class="map-viewer" aria-label="Map of UAMS Medical Center">
    <div
        class="map-viewer__canvas"
        style="height: 320px;"
        data-map-viewer
        data-lat="34.7492719"
        data-lng="-92.3198281"
        data-zoom="16"
        data-provider="xyz"
        data-tile-url="https://tile.openstreetmap.org/{z}/{x}/{y}.png"
        data-attribution="&copy; &lt;a href=&quot;https://www.openstreetmap.org/copyright&quot;&gt;OpenStreetMap&lt;/a&gt; contributors"
        data-max-zoom="19"
        data-subdomains=""
        data-label="UAMS Medical Center"
    ></div>
</figure>
```

followed by the `map_viewer` tag's output.

## The `map_viewer` tag and the viewer script

Since v0.2.0. `{{ map_viewer }}` returns the viewer's stylesheet link and module script, each with a `v` value that changes with the file, so a browser fetches the new copy after an update. The partial calls it only when it renders a map, so a page without a map loads neither.

The script turns each canvas into an interactive Leaflet map centered on the coordinate, with the configured tile layer and attribution, a marker titled with the label (or the numbered pins of `markers`), and scroll-wheel zoom off so the page still scrolls. Leaflet is bundled into the script, so a site needs no build step. The add-on publishes the files to `public/vendor/aether-map-embeds/viewer` under the `aether-map-embeds` tag, which `statamic:install` publishes; `php artisan vendor:publish --tag=aether-map-embeds --force` publishes them by hand. If the script does not run, the figure keeps its accessible name and the `<noscript>` image.

## Replacing the partial

The add-on's views are searched after the site's own, so a site's `resources/views/partials/map.antlers.html` replaces the partial everywhere it is used, the Map block and Bard set included. A replacement that wants the interactive map keeps the `data-` attributes above on its canvas and calls `{{ map_viewer }}` itself.
