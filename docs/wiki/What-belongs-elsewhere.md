This add-on shows a stored point on the public site. It stores no places, defines no place data, and adds nothing to the Control Panel picker. What a site might expect to find here, and where it is instead:

| Concern | Where it lives |
| --- | --- |
| The `gps` fieldtype: the Control Panel map picker, its address search, and the stored `{lat, lng, zoom}` value | [`aether-fieldtypes`](https://github.com/UAMS-Web/aether-fieldtypes) |
| The picker's starting point, tiles and address lookup: the `maps.default`, `maps.tiles`, `maps.aerial` and `maps.nominatim` settings | `aether-fieldtypes` |
| Any other `maps` group, such as `maps.census` | the site's own `config/maps.php` |
| Campus wayfinding: the place directory, the campus map with its list of places, walking routes, floor plans and QR code anchors | [`aether-campus-wayfinding`](https://github.com/UAMS-Web/aether-campus-wayfinding) |
| Facilities, buildings, entrances and parking, and the resolvers for their addresses and parking | [`aether-campus`](https://github.com/UAMS-Web/aether-campus) |
| The `geographic_locations` collection | [`aether-geography`](https://github.com/UAMS-Web/aether-geography) |
| Structured data (JSON-LD) | [`aether-schema`](https://github.com/UAMS-Web/aether-schema) |

## What this add-on keeps

- The `maps.viewer` settings (see [Configuration](Configuration.md)). The public map's tiles are set here, apart from the picker's, so the two can use different providers.
- The [map viewer partial](Map-viewer-partial.md), its script and the `map_viewer` tag: a purpose-neutral map of one point.
- The [`static_map_url` tag](Static-map-image.md).
- The `directions_url` tag and its script (see [Reference](Reference.md)).
- The [Map block and Bard set](Map-block-and-Bard-set.md).

## How the boundaries show up

- **The value a map shows comes from `aether-fieldtypes`.** The block, the set and the partial read the value a `gps` field saved; how an editor picks the point, and the address search that helps, are that add-on's.
- **A building's location is `aether-campus`'s to find; showing it is this add-on's.** A template that maps a building passes the coordinate `aether-campus` resolved to the partial.
- **Wayfinding maps are not this map.** `aether-campus-wayfinding` draws maps of many places and routes between them. This add-on draws one point and says nothing about why.
- **A map adds no structured data.** The partial emits no JSON-LD, so a page's schema does not change when a map is added.
