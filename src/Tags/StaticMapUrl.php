<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\MapEmbeds\Tags;

use Illuminate\Support\Facades\Config;
use Statamic\Tags\Tags;

/**
 * The `static_map_url` tag: the no-JavaScript static map image URL for a coordinate.
 *
 * `{{ static_map_url :lat="coordinate:lat" :lng="coordinate:lng" :zoom="map_zoom" }}`
 * substitutes the coordinate into the `{lat}`, `{lng}` and `{zoom}` placeholders of the
 * `maps.viewer.static_url` template. The substitution lives in PHP because Antlers' `replace`
 * modifier cannot put a variable into the template string. The zoom is optional and falls back
 * to `maps.viewer.default_zoom`.
 *
 * It returns an empty string, so the caller renders no image and never shows a key, when
 * `static_url` is empty (the default) or the coordinate is missing or not a number
 * (UAMS-Web/aether-map-embeds#7).
 */
class StaticMapUrl extends Tags
{
    /**
     * The zoom used when neither the caller nor the configuration gives a numeric one: street level.
     */
    private const int FALLBACK_ZOOM = 16;

    /**
     * The tag's handle in Antlers.
     *
     * @var string
     */
    protected static $handle = 'static_map_url';

    /**
     * Return the static map image URL for the coordinate, or an empty string.
     *
     * @return string The substituted URL, or an empty string when the image is off or the coordinate is not valid
     */
    public function index(): string
    {
        // Read the configured template; empty, and so off, by default
        $template = Config::get('maps.viewer.static_url');
        if (! is_string($template) || trim($template) === '') {
            return '';
        }

        // Refuse a missing or non-numeric coordinate, so no broken image is rendered
        $lat = $this->params->get('lat');
        $lng = $this->params->get('lng');
        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return '';
        }

        // Substitute the coordinate. Casting through float turns a numeric string with whitespace
        // or an exponent into a plain number, so each token is safe in a URL
        return strtr($template, [
            // strtr() converts the float to the same string the cast would
            // @pest-mutate-ignore: RemoveStringCast
            '{lat}' => (string) (float) $lat,
            // strtr() converts the float to the same string the cast would
            // @pest-mutate-ignore: RemoveStringCast
            '{lng}' => (string) (float) $lng,
            // strtr() converts the int to the same string the cast would
            // @pest-mutate-ignore: RemoveStringCast
            '{zoom}' => (string) $this->zoom($this->params->get('zoom')),
        ]);
    }

    /**
     * Return the zoom: the caller's when numeric, else the configured default, else street level.
     *
     * @param  mixed  $zoom  The zoom the caller passed, if any
     * @return int The zoom level
     */
    private function zoom(mixed $zoom): int
    {
        // Use the caller's zoom when it is a number
        if (is_numeric($zoom)) {
            return (int) $zoom;
        }

        // Fall back to the configured default, and to street level when that is not a number
        $default = Config::get('maps.viewer.default_zoom');

        return is_numeric($default) ? (int) $default : self::FALLBACK_ZOOM;
    }
}
