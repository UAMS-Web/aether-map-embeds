An entry has an address but no stored coordinate, and you want it to keep a directions link to that address.

## Steps

1. Build the address link the way the template already does, for example from the entry's address fields, with Google's `https://www.google.com/maps/dir/?api=1&destination=<the address, URL-encoded>`.
2. Use the coordinate when there is one, and the address link otherwise:

   ```antlers
   {{ directions_href = {directions_url :gps="map"} ?: $address_link }}
   {{ if directions_href }}
       <a href="{{ directions_href }}" data-aether-directions target="_blank" rel="noopener noreferrer">Get Directions</a>
       {{ directions_url:script }}
   {{ /if }}
   ```

3. Keep `data-aether-directions` on the link in both cases. The script changes only a link whose destination is a coordinate, so an address link stays a Google Maps link on every platform.

## Reference

- [Reference](Reference.md): what the tag returns for a missing or invalid coordinate.
