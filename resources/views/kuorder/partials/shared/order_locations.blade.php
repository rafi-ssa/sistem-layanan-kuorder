@php
  $showContacts = $showContacts ?? true;
  $pMapsUrl = $o->pengirimMapsUrl();
  $rMapsUrl = $o->penerimaMapsUrl();
  $tMapsUrl = $o->titikMapsUrl();
  $ruteUrl  = $o->ruteMapsUrl();
@endphp

<div class="route">
  <div class="stop">
    <div class="lb">Jemput · {{ $o->pengirim_area }}</div>
    <div class="ad">{{ $o->pengirim_alamat }}</div>
    @if($showContacts)
      <div class="nm">{{ $o->pengirim_nama }} · {{ $o->pengirim_hp }}</div>
    @endif
    <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-top:4px">
      @if($o->pengirim_lat !== null && $o->pengirim_lng !== null)
        <span class="pill p-gr" style="font-size:11px">📍 {{ number_format((float) $o->pengirim_lat, 5) }}, {{ number_format((float) $o->pengirim_lng, 5) }}</span>
      @endif
      <a href="{{ $pMapsUrl }}" target="_blank" rel="noopener" style="font-size:12px;font-weight:700;color:var(--brand-d);text-decoration:none">🗺️ Buka Titik Jemput</a>
    </div>
  </div>

  @if($o->titik_tambahan || $o->titik_alamat)
    <div class="stop">
      <div class="lb">Titik Tambahan{{ ($o->titik_km ?? 0) > 0 ? ' · ' . $o->titik_km . ' km' : '' }}</div>
      <div class="ad">{{ $o->titik_alamat ?: '-' }}</div>
      @if($showContacts && $o->titik_kontak)
        <div class="nm">{{ $o->titik_kontak }}</div>
      @endif
      @if($tMapsUrl)
        <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-top:4px">
          @if($o->titik_lat !== null && $o->titik_lng !== null)
            <span class="pill p-gr" style="font-size:11px">📍 {{ number_format((float) $o->titik_lat, 5) }}, {{ number_format((float) $o->titik_lng, 5) }}</span>
          @endif
          <a href="{{ $tMapsUrl }}" target="_blank" rel="noopener" style="font-size:12px;font-weight:700;color:var(--brand-d);text-decoration:none">🗺️ Buka Titik Tambahan</a>
        </div>
      @endif
    </div>
  @endif

  <div class="stop drop">
    <div class="lb">Antar · {{ $o->penerima_area }}</div>
    <div class="ad">{{ $o->penerima_alamat }}</div>
    @if($showContacts)
      <div class="nm">{{ $o->penerima_nama }} · {{ $o->penerima_hp }}</div>
    @endif
    <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-top:4px">
      @if($o->penerima_lat !== null && $o->penerima_lng !== null)
        <span class="pill p-gr" style="font-size:11px">📍 {{ number_format((float) $o->penerima_lat, 5) }}, {{ number_format((float) $o->penerima_lng, 5) }}</span>
      @endif
      <a href="{{ $rMapsUrl }}" target="_blank" rel="noopener" style="font-size:12px;font-weight:700;color:var(--brand-d);text-decoration:none">🗺️ Buka Titik Antar</a>
    </div>
  </div>
</div>

<div style="margin:6px 0 8px">
  <a href="{{ $ruteUrl }}" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:700;padding:6px 10px;border-radius:9px;background:var(--brand-l);color:var(--brand-d);text-decoration:none">
    🧭 Lihat Rute Lengkap di Google Maps
  </a>
</div>
