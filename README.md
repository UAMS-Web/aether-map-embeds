# Aether Map Embeds

A Statamic add-on for the map embeds of the UAMS Statamic sites: a purpose-neutral viewer that shows a map of one point, and the editor entry points that place it on a page.

It is being set up. The add-on holds no map code yet; the features below move here from the site in the tickets of this repository, and this README lists each one once it is real:

- the `partials/map` viewer partial and the script that turns it into an interactive Leaflet map ([#8](https://github.com/UAMS-Web/aether-map-embeds/issues/8), [#9](https://github.com/UAMS-Web/aether-map-embeds/issues/9));
- the `maps.viewer` configuration group ([#5](https://github.com/UAMS-Web/aether-map-embeds/issues/5));
- the `static_map_url` tag ([#7](https://github.com/UAMS-Web/aether-map-embeds/issues/7));
- the Map Page Builder block and Map Bard set ([#10](https://github.com/UAMS-Web/aether-map-embeds/issues/10)).

## Requirements

- PHP 8.4 or later
- Statamic 6.43.2 or later

## Installation

```bash
composer require uams-web/aether-map-embeds
```

Statamic discovers the service provider through `extra.laravel.providers` in `composer.json`, so there is nothing to register by hand. To change the add-on's settings, publish its configuration to the host's `config/` directory:

```bash
php artisan vendor:publish --tag=aether-map-embeds-config
```

## License

None yet. The choice waits on the general decision from UAMS legal in [`UAMS-Web/uams-statamic#261`](https://github.com/UAMS-Web/uams-statamic/issues/261).

## Development

- [Development guide](docs/DEVELOPMENT.md): the host application the add-on is exercised in, and the commands to run.
- [Submission checklist](docs/SUBMISSION.md): the Packagist and Marketplace steps.
- `composer ci` runs the gate: repository guards, Pint, Rector, Larastan and Pest. `npm run test:scripts` runs the tests of the guards in `scripts/`.
