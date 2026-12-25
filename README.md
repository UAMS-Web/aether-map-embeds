# Aether Map Embeds

A Statamic add-on for the map embeds of the UAMS Statamic sites: a purpose-neutral viewer that shows a map of one point, and the editor entry points that place it on a page.

It holds the `maps.viewer` configuration group, the `partials/map` viewer partial and its interactive viewer, the `static_map_url` and `directions_url` tags, and the Map Page Builder block and Map Bard set. The [wiki](https://github.com/UAMS-Web/aether-map-embeds/wiki) documents each of them; see [Documentation](#documentation).

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later
- [`uams-web/aether-page-builder`](https://github.com/UAMS-Web/aether-page-builder) 0.10.0 or later (below 1.0), for the Page Builder the Map block and Map Bard set register with
- [`uams-web/aether-fieldtypes`](https://github.com/UAMS-Web/aether-fieldtypes) 0.8.0 or later (below 1.0), for the `gps` value a map shows

Composer installs both with the add-on.

## What belongs elsewhere

This add-on shows a stored point on the public site. It stores no places and defines no data of its own: the `gps` fieldtype, its picker and the picker's `maps` settings are `aether-fieldtypes`'s, campus wayfinding is `aether-campus-wayfinding`'s, and facilities, geographic locations and structured data belong to `aether-campus`, `aether-geography` and `aether-schema`. The wiki's [What belongs elsewhere](https://github.com/UAMS-Web/aether-map-embeds/wiki/What-belongs-elsewhere) page says what each keeps.

## Installation

```bash
composer require uams-web/aether-map-embeds
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. The map settings are environment variables in the `maps.viewer` group (see [Configuration](https://github.com/UAMS-Web/aether-map-embeds/wiki/Configuration)). The add-on's own configuration file holds no settings yet; it publishes to the host's `config/` directory with:

```bash
php artisan vendor:publish --tag=aether-map-embeds-config
```

## Documentation

The [wiki](https://github.com/UAMS-Web/aether-map-embeds/wiki) is the reference. It is published from [`docs/wiki/`](docs/wiki/Home.md) with each release.

- [Configuration](https://github.com/UAMS-Web/aether-map-embeds/wiki/Configuration): the `maps.viewer` settings, their environment variables and defaults, and tiles on a high-traffic site.
- [Map viewer partial](https://github.com/UAMS-Web/aether-map-embeds/wiki/Map-viewer-partial): the `partials/map` parameters, the attributes it renders, the `map_viewer` tag, and replacing the partial.
- [Static map image](https://github.com/UAMS-Web/aether-map-embeds/wiki/Static-map-image): the `static_map_url` tag and turning on the no-JavaScript image.
- [Map block and Bard set](https://github.com/UAMS-Web/aether-map-embeds/wiki/Map-block-and-Bard-set): the Page Builder block and the Bard set, their fields, and how a site changes or hides them.
- [Walkthrough](https://github.com/UAMS-Web/aether-map-embeds/wiki/Walkthrough) and [Reference](https://github.com/UAMS-Web/aether-map-embeds/wiki/Reference): a "Get Directions" link with the `directions_url` tag and its script.
- [What belongs elsewhere](https://github.com/UAMS-Web/aether-map-embeds/wiki/What-belongs-elsewhere): what the neighboring add-ons keep.
- [Troubleshooting](https://github.com/UAMS-Web/aether-map-embeds/wiki/Troubleshooting): one entry per symptom.

A map of an entry's `gps` field, named after the entry:

```antlers
{{ partial:map :coordinate="map" :label="title" height="360" }}
```

## License

MIT. See [`LICENSE`](LICENSE).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- The viewer's sources are in `resources/frontend/map-viewer`. `npm run build` rebuilds `resources/dist/viewer` with `vite.viewer.config.js`; commit the output with any change to the sources or to Leaflet's version, which the `Built assets` job checks.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest. `npm run test:scripts` runs the tests of the guards in `scripts/`.
