/**
 * The map viewer's entry, built with Leaflet into `resources/dist/viewer` (UAMS-Web/aether-map-embeds#6
 * and #9). The `partials/map` partial loads it as a module only on a page that renders a map, so
 * it runs after the document is parsed and mounts every map on the page.
 */

import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import './viewer.css';
import { initMapViewers } from './mount.js';

// Leaflet finds its default marker images relative to its stylesheet, which a bundle breaks;
// point it at the bundled images instead
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

initMapViewers(L, document);
