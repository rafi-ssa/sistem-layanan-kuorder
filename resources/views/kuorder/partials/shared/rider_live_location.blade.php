@if(!empty($o->rider_maps_url) || (!is_null($o->rider_lat) && !is_null($o->rider_lng)))
  @php
    $mapsHref = $o->rider_maps_url
      ?: 'https://www.google.com/maps/search/?api=1&query=' . $o->rider_lat . ',' . $o->rider_lng;
  @endphp
  <div class="osub" style="margin-top:8px">
    📍 <strong>Lokasi rider terakhir:</strong>
    <a href="{{ $mapsHref }}" target="_blank" rel="noopener">Buka di Google Maps</a>
    @if(!is_null($o->rider_lat) && !is_null($o->rider_lng))
      <span>({{ number_format((float) $o->rider_lat, 6) }}, {{ number_format((float) $o->rider_lng, 6) }})</span>
    @endif
    @if(!empty($o->rider_lokasi_update_at) && isset($jam))
      <span>· Diperbarui {{ $jam($o->rider_lokasi_update_at) }}</span>
    @endif
  </div>
@endif