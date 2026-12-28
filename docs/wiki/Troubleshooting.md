One entry per symptom, as you meet it: the behavior, its cause, and the fix.

- [The directions link does not appear](#the-directions-link-does-not-appear)
- [The link opens Google Maps on a phone](#the-link-opens-google-maps-on-a-phone)
- [The map does not appear](#the-map-does-not-appear)
- [The map is an empty box](#the-map-is-an-empty-box)
- [The map is gray](#the-map-is-gray)
- [Fixed](#fixed)

## The directions link does not appear

The template wraps the link in `{{ if {directions_url :gps="map"} }}`, and the page shows nothing where it should be.

**Cause:** the tag returns an empty string when the coordinate is missing, is not a number, or is out of range, so the condition is false. A `gps` field left empty has no coordinate.

**Fix:** fill in the entry's `map` field, or fall back to an address link as the [Task guide](Task-guide.md) shows.

## The link opens Google Maps on a phone

On an Android phone or an iPhone, tapping the link opens Google Maps in the browser instead of the phone's maps app.

**Cause:** the script did not run, or did not see the link. Either the link has no `data-aether-directions` attribute, the page does not include `{{ directions_url:script }}`, or the script is not published, so its address returns 404.

**Fix:** add the attribute and the script tag as the [Walkthrough](Walkthrough.md) shows. If `/vendor/aether-map-embeds/js/directions.js` returns 404, run `php artisan vendor:publish --tag=aether-map-embeds --force`.

## The map does not appear

The page holds no map and no space for one: its source has no `<figure class="map-viewer">`.

**Cause:** the partial renders nothing without a coordinate or without a tile URL. Either the entry's `map` field is empty, or `maps.viewer.tile_url` is empty. The tile URL is empty when `MAP_VIEWER_TILE_URL` is set to nothing, and it is missing when the site's own `config/maps.php` defines a `viewer` group without `tile_url`: that group replaces the add-on's whole, so no default fills the gap.

**Fix:** set the location in the `map` field. For the tile URL, either set every key the site needs in its `viewer` group, as [Configuration](Configuration.md) lists them, or remove the group so the defaults apply. On a site with cached configuration, run `php artisan config:clear` or cache it again.

## The map is an empty box

The page leaves room for the map, but the box has no tiles, marker or zoom buttons.

**Cause:** the viewer script did not run. Most often its files are not published, so `/vendor/aether-map-embeds/viewer/map-viewer.js` and `map-viewer.css` return 404. A browser with JavaScript off shows the same box, plus the static image when [`static_url`](Static-map-image.md) is set.

**Fix:** run `php artisan vendor:publish --tag=aether-map-embeds --force`. If both files load and the box stays empty, read the browser console: the script reports a map it cannot start as `Map viewer failed to initialize.`

## The map is gray

The zoom buttons and the marker appear, but the background stays gray where the streets should be.

**Cause:** the browser did not get the tiles. The tile service refused the requests (a wrong or expired key, or a usage limit, including OpenStreetMap's [Tile Usage Policy](https://operations.osmfoundation.org/policies/tiles/)), the site's Content Security Policy does not allow the tile host in `img-src`, the tile URL is wrong, or a content blocker stopped the requests.

**Fix:** open the browser's network panel and console, and reload the page. The status of a tile request, or the policy violation in the console, names the cause. Correct `MAP_VIEWER_TILE_URL`, add the tile host to `img-src`, or move to a tile service that accepts the site's traffic.

## Fixed

Problems fixed in a release stay here, with the release that fixed them. None yet.
