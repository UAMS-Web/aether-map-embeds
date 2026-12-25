Aether Map Embeds is a Statamic add-on for the map embeds of UAMS sites: a viewer that shows a map of one stored point, the editor blocks that place one on a page, and a "get directions" link to that point. It is for site developers who install it and write templates with it.

Release `v0.3.0` adds the Map block and the Map Bard set to the map viewer and the directions link. The `partials/map` partial renders a stored coordinate as an interactive map, with the `map_viewer` tag loading its script and the `static_map_url` tag giving a no-JavaScript image. The `directions_url` tag builds a directions link to the same point, and its script opens the phone's own maps app. The Map block and the Map Bard set let editors place a map on a page. The `maps.viewer` configuration group carries the settings they read.

The [README](https://github.com/UAMS-Web/aether-map-embeds#readme) keeps an overview, the requirements and installation.

## Getting started

- [Installation (README)](https://github.com/UAMS-Web/aether-map-embeds#installation): add the package to a Statamic install.
- [Walkthrough](Walkthrough.md): add a "Get Directions" link to a template.

## Guides

- [Task guide](Task-guide.md): fall back to an address link when an entry has no coordinate.

## Troubleshooting

- [Troubleshooting](Troubleshooting.md): one entry per symptom, with its cause and fix.

## Reference

- [Reference](Reference.md): the index of the reference pages, and the `directions_url` tag and its script.
- [Configuration](Configuration.md): the `maps.viewer` settings, their environment variables and defaults, and tiles on a high-traffic site.
- [Map viewer partial](Map-viewer-partial.md): the `partials/map` partial, the attributes it renders, the `map_viewer` tag and replacing the partial.
- [Static map image](Static-map-image.md): the `static_map_url` tag and turning on the no-JavaScript image.
- [Map block and Bard set](Map-block-and-Bard-set.md): the Page Builder block and the Bard set, their fields, and how a site changes or hides them.
- [What belongs elsewhere](What-belongs-elsewhere.md): what `aether-fieldtypes`, `aether-campus-wayfinding` and the other neighboring add-ons keep.

## Project

- [Project](Project.md): where the add-on is developed and how to report a problem.
