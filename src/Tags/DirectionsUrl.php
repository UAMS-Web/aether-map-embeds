<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\MapEmbeds\Tags;

use Statamic\Tags\Tags;

/**
 * The `directions_url` tag: a directions link to a coordinate, and the script that sends it
 * to the platform's maps app.
 *
 * `{{ directions_url :gps="map" }}` returns Google's universal directions URL to the
 * coordinate, which works on every platform and with no JavaScript. It takes the augmented
 * value of a `gps` field (an array with `lat` and `lng`), or `lat` and `lng` parameters, and
 * returns an empty string when either is missing, not a number, or out of range, so a caller
 * can fall back to an address link. `{{ directions_url:script }}` returns the module script
 * that rewrites each link marked `data-aether-directions` to `geo:` on Android and to Apple
 * Maps on iOS (UAMS-Web/aether-map-embeds#12).
 */
class DirectionsUrl extends Tags
{
    /**
     * The path, under the public directory, that the add-on publishes the script to.
     */
    public const string SCRIPT_PATH = 'vendor/aether-map-embeds/js/directions.js';

    /**
     * The script's source in the package.
     */
    public const string SCRIPT_SOURCE = __DIR__.'/../../resources/frontend/directions.js';

    /**
     * The tag's handle in Antlers.
     *
     * @var string
     */
    protected static $handle = 'directions_url';

    /**
     * Return the universal directions URL to the coordinate, or an empty string.
     *
     * @return string The URL, or an empty string when there is no valid coordinate
     */
    public function index(): string
    {
        // Read the coordinate from the gps value, or from the lat and lng parameters; Statamic's
        // parameters already unwrap a field's Value to the augmented array
        $gps = $this->params->get('gps');
        $lat = is_array($gps) ? ($gps['lat'] ?? null) : $this->params->get('lat');
        $lng = is_array($gps) ? ($gps['lng'] ?? null) : $this->params->get('lng');

        // Refuse a coordinate that is missing, not a number, or out of range
        $lat = self::degrees($lat, 90.0);
        $lng = self::degrees($lng, 180.0);
        if ($lat === null || $lng === null) {
            return '';
        }

        // Build Google's cross-platform directions URL
        return 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($lat.','.$lng);
    }

    /**
     * Return the module script tag that rewrites marked links for the platform.
     *
     * The query string changes with the script's content, so a browser does not keep an
     * older copy after an update.
     *
     * @return string The script element
     */
    public function script(): string
    {
        // Version the URL by the script's content. The cast only narrows md5_file's false, which
        // the shipped file never returns, so removing it changes nothing a test can see
        // @pest-mutate-ignore: RemoveStringCast
        $version = substr((string) md5_file(self::SCRIPT_SOURCE), 0, 8);

        return '<script type="module" src="'.e(asset(self::SCRIPT_PATH).'?v='.$version).'"></script>';
    }

    /**
     * Format one coordinate member, or return null when it is not a finite number within the limit.
     *
     * @param  mixed  $value  The latitude or longitude as given
     * @param  float  $limit  The largest magnitude allowed: 90 for a latitude, 180 for a longitude
     * @return string|null The degrees to six decimal places without trailing zeros, or null
     */
    private static function degrees(mixed $value, float $limit): ?string
    {
        // Accept a number or a numeric string only; is_numeric already allows surrounding whitespace
        if (! is_int($value) && ! is_float($value) && (! is_string($value) || ! is_numeric($value))) {
            return null;
        }
        $degrees = (float) $value;
        if (! is_finite($degrees) || abs($degrees) > $limit) {
            return null;
        }

        // Six decimal places is about ten centimeters; number_format writes no exponent and, since
        // PHP 8, no negative zero, so only the trailing zeros need dropping
        // The thousands separator is never written, since no coordinate reaches a thousand degrees,
        // so a mutant that changes it changes nothing a test can see
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        return rtrim(rtrim(number_format($degrees, 6, '.', ''), '0'), '.');
    }
}
