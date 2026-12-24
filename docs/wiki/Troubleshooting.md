One entry per symptom, as you meet it: the behavior, its cause, and the fix.

- [The directions link does not appear](#the-directions-link-does-not-appear)
- [The link opens Google Maps on a phone](#the-link-opens-google-maps-on-a-phone)
- [Fixed](#fixed)

## The directions link does not appear

The template wraps the link in `{{ if {directions_url :gps="map"} }}`, and the page shows nothing where it should be.

**Cause:** the tag returns an empty string when the coordinate is missing, is not a number, or is out of range, so the condition is false. A `gps` field left empty has no coordinate.

**Fix:** fill in the entry's `map` field, or fall back to an address link as the [Task guide](Task-guide.md) shows.

## The link opens Google Maps on a phone

On an Android phone or an iPhone, tapping the link opens Google Maps in the browser instead of the phone's maps app.

**Cause:** the script did not run, or did not see the link. Either the link has no `data-aether-directions` attribute, the page does not include `{{ directions_url:script }}`, or the script is not published, so its address returns 404.

**Fix:** add the attribute and the script tag as the [Walkthrough](Walkthrough.md) shows. If `/vendor/aether-map-embeds/js/directions.js` returns 404, run `php artisan vendor:publish --tag=aether-map-embeds --force`.

## Fixed

Problems fixed in a release stay here, with the release that fixed them. None yet.
