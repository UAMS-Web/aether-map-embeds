import { defineConfig } from 'vite'

// Builds the front-end map viewer, with Leaflet bundled, into `resources/dist/viewer`
// (UAMS-Web/aether-map-embeds#6 and #9). The file names are fixed rather than hashed: the add-on
// publishes the directory to the host, and `src/Tags/MapViewer.php` versions the URLs by the
// files' content. Leaflet's marker images are inlined, so the bundle needs no image files of
// its own. The output is committed, because a Composer install does not run npm; `npm run build`
// runs this after the Control Panel build, and the `Built assets` job checks both.
export default defineConfig({
    publicDir: false,
    build: {
        outDir: 'resources/dist/viewer',
        emptyOutDir: true,
        assetsInlineLimit: () => true,
        lib: {
            entry: 'resources/frontend/map-viewer/viewer.js',
            formats: ['es'],
            fileName: () => 'map-viewer.js',
            cssFileName: 'map-viewer',
        },
    },
})
