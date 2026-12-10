@php
  $myOrders = $riderMe
    ? $orders->where('rider_id', $riderMe->id)->whereIn('status', ['ditugaskan', 'jemput', 'diambil'])
    : collect();
@endphp

@if(! $riderMe)
  <div class="card empty">
    <h3>Profil rider belum lengkap</h3>
    <p class="osub">Lengkapi profil rider terlebih dahulu sebelum mengambil atau menjalankan antaran.</p>
  </div>
@else
  @forelse($myOrders as $o)
    <div class="card">
      <div class="ohead">
        <div>
          <div class="oid">{{ $o->kode }}</div>
          <div class="osub">{{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }} · {{ strtoupper($o->layanan ?? 'reguler') }} · {{ $o->jarak_km ?? 0 }} km</div>
        </div>
        <div class="fare">{{ $rp($o->ongkir) }}</div>
      </div>

      @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => true])

      <div class="meta">
        <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
        @if($o->cod)<span class="pill p-wa">COD {{ $rp($o->cod) }}</span>@endif
        <span class="pill p-gr">{{ $o->bayar === 'tunai_kurir' ? 'Bayar di tujuan' : 'Lunas' }}</span>
      </div>

      @include('kuorder.partials.shared.rider_live_location', ['o' => $o])

      @if($o->status === 'ditugaskan')
        <div class="row2" style="margin-top:10px">
          <form method="POST" action="{{ route('orders.ambil', $o->id) }}" style="flex:1">
            @csrf
            <button type="submit" class="btn b-pri b-sm" style="width:100%">Terima Order</button>
          </form>
          <form method="POST" action="{{ route('orders.tolak', $o->id) }}">
            @csrf
            <button type="submit" class="btn b-ghost b-sm">Tolak</button>
          </form>
        </div>
      @elseif(in_array($o->status, ['jemput', 'diambil'], true))
        <form method="POST" action="{{ route('orders.langkah', $o->id) }}" enctype="multipart/form-data" class="rider-geo-form" style="margin-top:10px">
          @csrf
          <input type="hidden" name="rider_lat" value="{{ $o->rider_lat ?? '' }}">
          <input type="hidden" name="rider_lng" value="{{ $o->rider_lng ?? '' }}">
          <input type="hidden" name="rider_maps_url" value="{{ $o->rider_maps_url ?? '' }}">

          <label>Update langkah</label>
          <select name="status" required>
            <option value="jemput" {{ $o->status === 'jemput' ? 'selected' : '' }}>Menuju penjemputan</option>
            <option value="diambil" {{ $o->status === 'diambil' ? 'selected' : '' }}>Barang dibawa rider</option>
          </select>

          <label>Foto dokumentasi ambil / jemput (opsional)</label>
          <input type="file" name="foto_ambil" accept="image/*" capture="environment">

          <p class="hint rider-geo-status">Titik lokasi GPS akan diambil otomatis saat klik simpan.</p>
          <button type="submit" class="btn b-pri b-sm" style="margin-top:8px;width:100%">Simpan Langkah & Lokasi</button>
        </form>

        @if($o->status === 'diambil')
          <form method="POST" action="{{ route('orders.selesai', $o->id) }}" enctype="multipart/form-data" class="rider-geo-form" style="margin-top:12px;padding-top:10px;border-top:1px solid var(--line)">
            @csrf
            <input type="hidden" name="rider_lat" value="{{ $o->rider_lat ?? '' }}">
            <input type="hidden" name="rider_lng" value="{{ $o->rider_lng ?? '' }}">
            <input type="hidden" name="rider_maps_url" value="{{ $o->rider_maps_url ?? '' }}">

            <label>Diterima oleh</label>
            <input type="text" name="diterima_oleh" value="{{ $o->penerima_nama }}" maxlength="120" placeholder="Nama penerima">

            <label>Foto bukti serah terima (opsional)</label>
            <input type="file" name="foto_antar" accept="image/*" capture="environment">

            <p class="hint rider-geo-status">Titik lokasi GPS saat pengantaran akan ikut terekam.</p>
            <button type="submit" class="btn b-pri b-sm" style="margin-top:8px;width:100%">Selesaikan Order</button>
          </form>
        @endif

        <form method="POST" action="{{ route('orders.kembalikan', $o->id) }}" style="margin-top:8px">
          @csrf
          <input type="text" name="alasan" maxlength="250" placeholder="Alasan kembalikan order (opsional)">
          <button type="submit" class="btn b-ghost b-sm" style="margin-top:6px;width:100%">Kembalikan ke Admin</button>
        </form>
      @endif

      @include('kuorder.partials.shared.chat_box', [
        'order' => $o,
        'messages' => ($messagesByOrder[$o->id] ?? collect()),
        'kodeLacak' => $o->kode,
      ])
    </div>
  @empty
    <div class="card empty">
      <h3>Belum ada antaran aktif</h3>
      <p class="osub">Ambil order baru pada tab Order untuk memulai pengantaran.</p>
    </div>
  @endforelse
@endif

<script>
(function () {
  if (window.__kuRiderGeoBound) return;
  window.__kuRiderGeoBound = true;

  function capturePosition(timeoutMs = 7000) {
    return new Promise((resolve) => {
      if (!navigator.geolocation) {
        resolve(null);
        return;
      }

      navigator.geolocation.getCurrentPosition(
        (pos) => {
          const lat = Number(pos.coords.latitude.toFixed(7));
          const lng = Number(pos.coords.longitude.toFixed(7));
          resolve({
            lat,
            lng,
            url: `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`,
          });
        },
        () => resolve(null),
        {
          enableHighAccuracy: true,
          timeout: timeoutMs,
          maximumAge: 15000,
        }
      );
    });
  }

  document.addEventListener('submit', async (event) => {
    const form = event.target.closest('.rider-geo-form');
    if (!form || form.dataset.geoDone === '1') return;

    event.preventDefault();
    const submitBtn = form.querySelector('button[type="submit"]');
    const statusEl = form.querySelector('.rider-geo-status');
    const latEl = form.querySelector('[name="rider_lat"]');
    const lngEl = form.querySelector('[name="rider_lng"]');
    const urlEl = form.querySelector('[name="rider_maps_url"]');

    if (submitBtn) submitBtn.disabled = true;
    if (statusEl) statusEl.textContent = 'Mengambil titik GPS rider...';

    const loc = await capturePosition();
    if (loc) {
      if (latEl) latEl.value = loc.lat;
      if (lngEl) lngEl.value = loc.lng;
      if (urlEl) urlEl.value = loc.url;
      if (statusEl) statusEl.textContent = `GPS terkunci: ${loc.lat}, ${loc.lng}`;
    } else if (statusEl) {
      statusEl.textContent = 'GPS tidak tersedia/ditolak, melanjutkan proses tanpa koordinat baru.';
    }

    form.dataset.geoDone = '1';
    form.submit();
  }, true);
})();
</script>