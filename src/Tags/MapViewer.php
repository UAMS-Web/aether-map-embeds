<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\MapEmbeds\Tags;

use Statamic\Tags\Tags;

/**
 * The `map_viewer` tag: the stylesheet and module script of the interactive map viewer.
 *
 * `{{ map_viewer }}` returns a `<link>` to the viewer's stylesheet and a module `<script>`
 * for its script, both built with Leaflet into `resources/dist/viewer` and published to the
 * host. The `partials/map` partial calls it only when it renders a map, so a page without a
 * map loads neither the script nor Leaflet (UAMS-Web/aether-map-embeds#6 and #9). A page with
 * several maps repeats the elements, and the browser runs a module script once.
 */
class MapViewer extends Tags
{
    /**
     * The built viewer directory in the package.
     */
    public const string DIST_SOURCE = __DIR__.'/../../resources/dist/viewer';

    /**
     * The path, under the public directory, that the add-on publishes the directory to.
     */
    public const string PUBLIC_PATH = 'vendor/aether-map-embeds/viewer';

    /**
     * The built script's file name.
     */
    public const string SCRIPT = 'map-viewer.js';

    /**
     * The built stylesheet's file name.
     */
    public const string STYLESHEET = 'map-viewer.css';

    /**
     * The tag's handle in Antlers.
     *
     * @var string
     */
    protected static $handle = 'map_viewer';

    /**
     * Return the stylesheet link and the module script element.
     *
     * Each URL carries a query string that changes with the file's content, so a browser does
     * not keep an older copy after an update.
     *
     * @return string The link and script elements
     */
    public function index(): string
    {
        return '<link rel="stylesheet" href="'.e(self::url(self::STYLESHEET)).'">'
            .'<script type="module" src="'.e(self::url(self::SCRIPT)).'"></script>';
    }

    /**
     * The public URL of a built file, versioned by its content.
     *
     * @param  string  $file  The file name under the built directory
     * @return string The URL
     */
    private static function url(string $file): string
    {
        // Version the URL by the file's content. The cast only narrows md5_file's false, which
        // a committed build never returns, so removing it changes nothing a test can see
        // @pest-mutate-ignore: RemoveStringCast
        $version = substr((string) md5_file(self::DIST_SOURCE.'/'.$file), 0, 8);

        return asset(self::PUBLIC_PATH.'/'.$file).'?v='.$version;
    }
}
