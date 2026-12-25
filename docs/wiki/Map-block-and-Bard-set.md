The Map block and the Map Bard set let an editor place a map of one point on a page. Both are thin entry points: they hold a coordinate and a few display options, and render it through the [map viewer partial](Map-viewer-partial.md).

## Where editors find them

Since v0.3.0. The add-on registers both through the page builder's block registry, so they appear only on a site that installs this add-on with `uams-web/aether-page-builder` 0.10.0 or later.

| Entry | Handle | Picker | Listed |
| --- | --- | --- | --- |
| Map block | `uamsweb_block_map` | the Page Builder replicator | Interactive group, between LiveWhale Calendar and RSS Feed |
| Map set | `map` | the Bard field | Interactive group, after Form |

Both are named "Map", described as "Embed an interactive map at a coordinate.", and use the `globe-world-wide-web` icon. The handles are the ones the page builder used before v0.10.0, so content saved with the page builder's own Map block keeps rendering.

## The fields

Both import the add-on's fieldset `aether-map-embeds::uamsweb_common_map`:

| Field | Type | Effect |
| --- | --- | --- |
| `map` | `gps` | The point. The editor clicks the map, drags the marker, or types the latitude and longitude. |
| `caption` | text | Optional. Names the map: the viewer is named "Map of {caption}". Localizable. |
| `height` | integer, at least 120 | Optional. The map height in pixels; `320` when empty. |
| `zoom` | integer, 1 to 19 | Optional. Overrides the zoom stored with the point. |

## What they render

- The block's view, `page_builder/_uamsweb_block_map`, renders the partial inside the page builder's block wrapper (a `section` with the `uams-module alignfull uamsweb-block-map` classes) and its container row.
- The set's view, `sets/_map`, renders the partial inside `<div class="bard-set-map">`.

Both pass `map`, `caption`, `height` and `zoom` to the partial as `coordinate`, `label`, `height` and `zoom`, and both render nothing when `map` is empty.

## Changing how they look

The add-on's views are searched after the site's own, so a site file of the same name wins:

- `resources/views/partials/map.antlers.html` replaces the viewer itself, for the block, the set and every other use (see [Replacing the partial](Map-viewer-partial.md#replacing-the-partial)).
- `resources/views/page_builder/_uamsweb_block_map.antlers.html` replaces only the block's view.
- `resources/views/sets/_map.antlers.html` replaces only the set's view.

## Turning them off

A site hides either one by handle in the page builder's configuration, and the configuration wins over the registration:

```php
// config/aether-page-builder.php
'blocks' => ['disabled' => ['uamsweb_block_map']],
'sets' => ['disabled' => ['map']],
```

Removing the add-on removes both: the page builder no longer registers a Map block or set of its own.
