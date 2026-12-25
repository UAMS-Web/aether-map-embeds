The `static_map_url` tag builds the URL of a static map image for a coordinate, the image a page shows when JavaScript is off. The image is off until a site gives it a URL template.

## The tag

Since v0.2.0.

```antlers
{{ static_map_url :lat="coordinate:lat" :lng="coordinate:lng" :zoom="map_zoom" }}
```

| Parameter | Values | Default | Effect |
| --- | --- | --- | --- |
| `lat`, `lng` | numbers, or numeric strings | none | Required. The coordinate put into `{lat}` and `{lng}`. |
| `zoom` | a number | `default_zoom`, then `16` | The zoom put into `{zoom}`. |

The tag fills the `{lat}`, `{lng}` and `{zoom}` placeholders of the `static_url` template. It returns an empty string when `static_url` is empty, which is its default, or when the latitude or longitude is missing or not a number, so a template renders no image rather than a broken one.

## Turn on the no-JavaScript image

1. Choose a static map service that takes a coordinate and a zoom in its URL, and is licensed for the site's traffic.
2. Set `MAP_VIEWER_STATIC_URL` in the site's `.env` to its URL, with `{lat}`, `{lng}` and `{zoom}` where the values go:

   ```ini
   MAP_VIEWER_STATIC_URL="https://static.example.com/map.png?center={lat},{lng}&zoom={zoom}&key=YOUR_KEY"
   ```

3. Clear the configuration cache if the site caches it (`php artisan config:clear`).
4. Load a page with a map and view its source. Inside the `<figure class="map-viewer">` there is now a `<noscript><img class="map-viewer__static" ...></noscript>` whose `src` carries the coordinate.

The [map viewer partial](Map-viewer-partial.md) calls the tag itself, so nothing else changes in the site's templates. Empty `MAP_VIEWER_STATIC_URL` again turns the image off.

## Using the tag in a template of your own

The tag also works outside the partial. Check its result first, so a missing coordinate or an unset template renders nothing:

```antlers
{{ if {static_map_url :lat="coordinate:lat" :lng="coordinate:lng"} }}
    <noscript><img src="{{ static_map_url :lat="coordinate:lat" :lng="coordinate:lng" }}" alt="Map"></noscript>
{{ /if }}
```

## Reference

- [Configuration](Configuration.md): `static_url` and `default_zoom`.
- [Map viewer partial](Map-viewer-partial.md): where the partial puts the image.
