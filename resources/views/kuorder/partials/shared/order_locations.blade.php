@php
  $showContacts = $showContacts ?? false;

  $pMapsUrl = $o->pengirim_maps_url
    ?: ((!is_null($o->pengirim_lat) && !is_null($o->pengirim_lng))
      ? 'https://www.google.com/maps/search/?api=1&query=' . $o->pengirim_lat . ',' . $o->pengirim_lng
      : 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim(($o->pengirim_alamat ?? '') . ' ' . ($o->pengirim_area ?? ''))));

  $rMapsUrl = $o->penerima_maps_url
    ?: ((!is_null($o->penerima_lat) && !is_null($o->penerima_lng))
      ? 'https://www.google.com/maps/search/?api=1&query=' . $o->penerima_lat . ',' . $o->penerima_lng
      : 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim(($o->penerima_alamat ?? '') . ' ' . ($o->penerima_area ?? ''))));

  $hasTitik = !empty($o->titik_tambahan) || !empty($o->titik_alamat) || !empty($o->titik_maps_url);
  $tMapsUrl = $hasTitik
    ? ($o->titik_maps_url
      ?: ((!is_null($o->titik_lat) && !is_null($o->titik_lng))
        ? 'https://www.google.com/maps/search/?api=1&query=' . $o->titik_lat . ',' . $o->titik_lng
        : 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim(($o->titik_alamat ?? '') . ' ' . ($o->penerima_area ?? '')))))
    : null;
@endphp

<div class="locs" style="margin-top:8px">
  <div class="loc-item">
    <div class="k">Jemput · {{ $o->pengirim_area }}</div>
    <div class="v">{{ $o->pengirim_alamat }}</div>
    @if($showContacts)
      <div class="osub">{{ $o->pengirim_nama }} · {{ $o->pengirim_hp }}</div>
    @endif
    @if(!empty($o->pengirim_alamat) || !empty($o->pengirim_maps_url) || (!is_null($o->pengirim_lat) && !is_null($o->pengirim_lng)))
      <div class="osub"><a href="{{ $pMapsUrl }}" target="_blank" rel="noopener">📍 Buka Maps Jemput</a></div>
    @endif
  </div>

  @if($hasTitik)
    <div class="loc-item">
      <div class="k">Titik Tambahan</div>
      <div class="v">{{ $o->titik_alamat ?: '-' }}</div>
      @if($showContacts && !empty($o->titik_kontak))
        <div class="osub">{{ $o->titik_kontak }}</div>
      @endif
      @if($tMapsUrl)
        <div class="osub"><a href="{{ $tMapsUrl }}" target="_blank" rel="noopener">📍 Buka Maps Titik Tambahan</a></div>
      @endif
    </div>
  @endif

  <div class="loc-item">
    <div class="k">Antar · {{ $o->penerima_area }}</div>
    <div class="v">{{ $o->penerima_alamat }}</div>
    @if($showContacts)
      <div class="osub">{{ $o->penerima_nama }} · {{ $o->penerima_hp }}</div>
    @endif
    @if(!empty($o->penerima_alamat) || !empty($o->penerima_maps_url) || (!is_null($o->penerima_lat) && !is_null($o->penerima_lng)))
      <div class="osub"><a href="{{ $rMapsUrl }}" target="_blank" rel="noopener">📍 Buka Maps Antar</a></div>
    @endif
  </div>
</div>