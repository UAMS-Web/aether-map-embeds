<?php

declare(strict_types=1);

use Illuminate\Support\Facades\View;
use Statamic\Facades\Antlers;
use Statamic\Facades\Fieldset;
use Statamic\Statamic;
use Statamic\View\Cascade;
use UAMSWeb\Aether\MapEmbeds\ServiceProvider;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;
use UAMSWeb\Aether\PageBuilder\DefaultRegistrations;
use UAMSWeb\Aether\PageBuilder\Tags\PageBuilderBlockAutoId;

/**
 * The Map Page Builder block and the Map Bard set, which this add-on registers on the page
 * builder's registry with its own fieldset: where the pickers list them, the fieldset they
 * import, and both views rendering through the viewer partial or rendering nothing
 * (UAMS-Web/aether-map-embeds#10).
 *
 * @command  vendor/bin/pest tests/Integration/MapBlockTest.php
 */

/**
 * The handles each group of a kind lists, in picker order.
 *
 * @param  string  $kind  {@see BlockRegistry::BLOCK} or {@see BlockRegistry::SET}.
 * @return array<string, list<string>> The handles by group.
 */
function mapGroupedHandles(string $kind): array
{
    // List each group's set handles, or none for a group that carries no set list
    $handles = [];
    foreach (app(BlockRegistry::class)->grouped($kind) as $group => $config) {
        $sets = $config['sets'] ?? [];
        $handles[$group] = is_array($sets) ? array_map(strval(...), array_keys($sets)) : [];
    }

    return $handles;
}

/**
 * The picker config of one entry in the Interactive group.
 *
 * @param  string  $kind  {@see BlockRegistry::BLOCK} or {@see BlockRegistry::SET}.
 * @param  string  $handle  The entry's handle.
 * @return mixed The entry's config, or null when the group does not list it.
 */
function mapInteractiveEntry(string $kind, string $handle): mixed
{
    // Read the group's set list, then the entry
    $sets = app(BlockRegistry::class)->grouped($kind)['interactive']['sets'] ?? null;

    return is_array($sets) ? ($sets[$handle] ?? null) : null;
}

/**
 * Render a block or set view with the given fields in scope, as the host's templates call it.
 *
 * @param  string  $view  The partial's name, such as `page_builder/uamsweb_block_map`.
 * @param  array<string, mixed>  $fields  The block's or set's field values.
 * @return string The rendered output
 */
function renderMapEntry(string $view, array $fields): string
{
    // Let the block wrapper assign its id, as the page builder's tag does on a site
    PageBuilderBlockAutoId::register();

    return (string) Antlers::parse('{{ partial:'.$view.' }}', $fields + ['config' => Cascade::config()], true);
}

beforeEach(function (): void {
    // Turn nothing off, so a host's disabled list cannot hide an entry
    config(['aether-page-builder.blocks.disabled' => [], 'aether-page-builder.sets.disabled' => []]);

    // Do what the page builder's bootAddon() does on a site: Statamic's test case lists only this
    // add-on in its manifest, so that method never runs here. The registry orders entries by their
    // order option, so registering the defaults after this add-on's entries changes no listing.
    DefaultRegistrations::register(app(BlockRegistry::class));
    View::addLocation(dirname((string) new ReflectionClass(BlockRegistry::class)->getFileName(), 2).'/resources/views');
});

it('lists the Map block in the Interactive group where the page builder listed it', function (): void {
    // Expect the Interactive group as the page builder v0.9.1 listed it, Map included
    expect(mapGroupedHandles(BlockRegistry::BLOCK)['interactive'])->toBe([
        'uamsweb_block_action_bar', 'uamsweb_block_button', 'uamsweb_block_cta', 'uamsweb_block_embedded_form',
        'uamsweb_block_embedded_form_module', 'uamsweb_block_form',
        'uamsweb_block_gallery', 'uamsweb_block_link_list', 'uamsweb_block_livewhale',
        'uamsweb_block_map', 'uamsweb_block_rss',
        'uamsweb_block_image_side_by_side', 'uamsweb_block_stacked', 'uamsweb_block_overlay',
    ]);
});

it('lists the Map set in the Interactive group of the Bard field where the page builder listed it', function (): void {
    // Expect the Interactive group as the page builder v0.9.1 listed it, Map included
    expect(mapGroupedHandles(BlockRegistry::SET)['interactive'])->toBe(['audio', 'calculator', 'file', 'form', 'map']);
});

it('registers the block and the set under the stored handles, with the page builder picker options and this add-on fieldset', function (string $kind, string $handle): void {
    // Read the entry's picker config
    $entry = mapInteractiveEntry($kind, $handle);

    // Expect the options the page builder used and an import of this add-on's fieldset
    expect($entry)->toBe([
        'display' => 'Map',
        'instructions' => 'Embed an interactive map at a coordinate.',
        'icon' => 'globe-world-wide-web',
        'fields' => [['import' => 'aether-map-embeds::uamsweb_common_map']],
    ]);
})->with([
    'block' => [BlockRegistry::BLOCK, 'uamsweb_block_map'],
    'set' => [BlockRegistry::SET, 'map'],
]);

it('gives each entry the order the page builder gave it', function (string $kind, string $handle, int $order): void {
    // Add an entry one below the order, named to sort after Map, and one above it, named to sort before Map
    $register = $kind === BlockRegistry::BLOCK ? 'registerBlock' : 'registerSet';
    app(BlockRegistry::class)->{$register}('probe_below', 'probe::below', ['display' => 'Zzz', 'order' => $order - 1]);
    app(BlockRegistry::class)->{$register}('probe_above', 'probe::above', ['display' => 'Aaa', 'order' => $order + 1]);

    // Expect Map between them, which holds only at exactly that order: one lower ties the first
    // and sorts ahead of it by name, one higher ties the second and sorts behind it
    $handles = mapGroupedHandles($kind)['interactive'];
    $at = array_search($handle, $handles, true);
    expect($at)->toBeInt()
        ->and(array_slice($handles, (int) $at - 1, 3))->toBe(['probe_below', $handle, 'probe_above']);
})->with([
    'block' => [BlockRegistry::BLOCK, 'uamsweb_block_map', 100],
    'set' => [BlockRegistry::SET, 'map', 50],
]);

it('names the handles the stored page content uses', function (): void {
    // Expect the constants to be the handles the page builder registered
    expect(ServiceProvider::BLOCK)->toBe('uamsweb_block_map')
        ->and(ServiceProvider::SET)->toBe('map')
        ->and(ServiceProvider::FIELDSET)->toBe('aether-map-embeds::uamsweb_common_map');
});

it('carries an icon Statamic ships', function (): void {
    // Find Statamic's icon directory from its installed package
    $root = dirname((string) new ReflectionClass(Statamic::class)->getFileName(), 2);

    // Expect the icon the entries name, and not a name Statamic lacks
    expect("{$root}/resources/svg/icons/globe-world-wide-web.svg")->toBeFile()
        ->and("{$root}/resources/svg/icons/no-such-icon-name.svg")->not->toBeFile();
});

it('serves the map fieldset with the field handles, types and validation the shared fieldset had', function (): void {
    // Find the fieldset by its namespaced handle
    $fieldset = Fieldset::find(ServiceProvider::FIELDSET);
    $fields = $fieldset?->fields()->all();

    // Expect the four handles, their types, and the bounds on height and zoom
    expect($fieldset)->not->toBeNull()
        ->and($fields?->keys()->all())->toBe(['map', 'caption', 'height', 'zoom'])
        ->and($fields?->map->type()->all())->toBe(['map' => 'gps', 'caption' => 'text', 'height' => 'integer', 'zoom' => 'integer'])
        ->and($fieldset?->field('height')?->get('min'))->toBe(120)
        ->and($fieldset?->field('zoom')?->get('min'))->toBe(1)
        ->and($fieldset?->field('zoom')?->get('max'))->toBe(19)
        ->and($fieldset?->field('caption')?->isLocalizable())->toBeTrue()
        ->and($fieldset?->field('map')?->isLocalizable())->toBeFalse();
});

it('renders the block through the viewer with its caption and height', function (): void {
    // Render a block with a coordinate, a caption and a height
    $html = renderMapEntry('page_builder/uamsweb_block_map', [
        'map' => ['lat' => 34.7492719, 'lng' => -92.3198281, 'zoom' => 16],
        'caption' => 'UAMS Medical Center',
        'height' => 400,
    ]);

    // Expect the block wrapper around the viewer, named by the caption and at the given height
    expect($html)->toContain('uamsweb-block-map')
        ->toContain('class="container-fluid"')
        ->toContain('data-map-viewer')
        ->toContain('aria-label="Map of UAMS Medical Center"')
        ->toContain('style="height: 400px;"');
});

it('renders the set through the viewer with its caption and height', function (): void {
    // Render a set with a coordinate, a caption and a height
    $html = renderMapEntry('sets/map', [
        'map' => ['lat' => 34.7492719, 'lng' => -92.3198281, 'zoom' => 16],
        'caption' => 'UAMS Medical Center',
        'height' => 400,
    ]);

    // Expect the set wrapper around the viewer, named by the caption and at the given height
    expect($html)->toContain('<div class="bard-set-map">')
        ->toContain('data-map-viewer')
        ->toContain('aria-label="Map of UAMS Medical Center"')
        ->toContain('style="height: 400px;"');
});

it('renders nothing for a block or set with no coordinate', function (string $view): void {
    // Render with a caption but no coordinate
    $html = renderMapEntry($view, ['map' => null, 'caption' => 'UAMS Medical Center']);

    // Expect no markup at all
    expect(trim($html))->toBe('');
})->with(['page_builder/uamsweb_block_map', 'sets/map']);
