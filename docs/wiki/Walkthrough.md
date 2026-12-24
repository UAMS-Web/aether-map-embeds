By the end of this page a template shows a "Get Directions" link to an entry's stored coordinate. On Android it opens the default maps app, on an iPhone or iPad Apple Maps, and everywhere else Google Maps.

It assumes the add-on is installed (see [Installation (README)](https://github.com/UAMS-Web/aether-map-embeds#installation)) in a Statamic site, and that the entry has a `gps` field (from `uams-web/aether-fieldtypes`) with the handle `map`.

## 1. Check that the script is published

The add-on's script is published to `public/vendor/aether-map-embeds/js/directions.js` when `php please statamic:install` runs, which a site's `composer install` does. Open `/vendor/aether-map-embeds/js/directions.js` on the site: you see the script's source. If the page is missing, run `php artisan vendor:publish --tag=aether-map-embeds --force`.

## 2. Add the link to the template

In the entry's template, add:

```antlers
{{ if {directions_url :gps="map"} }}
    <a href="{{ directions_url :gps="map" }}" data-aether-directions target="_blank" rel="noopener noreferrer">Get Directions</a>
    {{ directions_url:script }}
{{ /if }}
```

Open an entry whose `map` field holds a coordinate. The page shows the link, and its address is `https://www.google.com/maps/dir/?api=1&destination=<lat>%2C<lng>`. On an entry with no coordinate, nothing renders.

## 3. Try it on a phone

Open the same page on an Android phone and tap the link: it opens the default maps app, or asks which one to use. On an iPhone it opens Apple Maps with directions to the point.

**Note:** the `data-aether-directions` attribute is what the script looks for. A link without it always stays a Google Maps link.

## Go further

- [Task guide](Task-guide.md): show an address link when the entry has no coordinate.
- [Reference](Reference.md): every parameter of the tag.
