Aether Map Embeds is a Statamic add-on for the map embeds of UAMS sites: a viewer that shows a map of one stored point, the editor blocks that place one on a page, and a "get directions" link to that point. It is for site developers who install it and write templates with it.

Release `v0.1.0` holds two pieces. The `directions_url` tag builds a directions link from a stored coordinate, and its script opens the phone's own maps app. The `maps.viewer` configuration group carries the settings the map viewer will read. The viewer itself, the `static_map_url` tag and the Page Builder block are not in this release; each has its own issue in the [repository](https://github.com/UAMS-Web/aether-map-embeds/issues), and these pages describe a feature only once a release ships it.

The [README](https://github.com/UAMS-Web/aether-map-embeds#readme) keeps an overview, the requirements and installation.

## Getting started

- [Installation (README)](https://github.com/UAMS-Web/aether-map-embeds#installation): add the package to a Statamic install.
- [Walkthrough](Walkthrough.md): add a "Get Directions" link to a template.

## Guides

- [Task guide](Task-guide.md): fall back to an address link when an entry has no coordinate.

## Troubleshooting

- [Troubleshooting](Troubleshooting.md): one entry per symptom, with its cause and fix.

## Reference

- [Reference](Reference.md): the `directions_url` tag, its script, and the `maps.viewer` settings.

## Project

- [Project](Project.md): where the add-on is developed and how to report a problem.
