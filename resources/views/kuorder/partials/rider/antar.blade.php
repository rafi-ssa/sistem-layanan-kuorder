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
        @php
            $jList = is_array($o->titik_jemput_efektif ?? null) && count($o->titik_jemput_efektif) > 0
                ? $o->titik_jemput_efektif
                : (is_array($o->titik_jemput_list ?? null) ? $o->titik_jemput_list : []);
            $tList = is_array($o->alamat_tujuan_efektif ?? null) && count($o->alamat_tujuan_efektif) > 0
                ? $o->alamat_tujuan_efektif
                : (is_array($o->alamat_tujuan_list ?? null) ? $o->alamat_tujuan_list : []);
            $jCount = max(1, count($jList));
            $tCount = max(1, count($tList));
        @endphp

        <div class="card">
            <div class="ohead">
                <div>
                    <div class="oid">{{ $o->kode }}</div>
                    <div class="osub">
                        {{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }}
                        · {{ strtoupper($o->layanan ?? 'reguler') }}
                        · {{ $o->jarak_km ?? 0 }} km
                        · {{ $jCount }} jemput / {{ $tCount }} tujuan
                    </div>
                </div>
                <div class="fare">{{ $rp($o->ongkir) }}</div>
            </div>

            @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => true])

            @if(!empty($o->nama_pemesan) || !empty($o->hp_pemesan) || !empty($o->email_pemesan) || !empty($o->catatan_pemesan))
                <div class="notice" style="margin-top:8px;background:#F8FAFC;border-color:#CBD5E1;color:#0F172A">
                    <b>Data Pemesan:</b> {{ $o->nama_pemesan ?: '-' }}
                    @if(!empty($o->hp_pemesan)) · {{ $o->hp_pemesan }} @endif
                    @if(!empty($o->email_pemesan)) · {{ $o->email_pemesan }} @endif
                    @if(!empty($o->catatan_pemesan))
                        <div class="hint" style="margin-top:2px">Catatan pemesan: {{ $o->catatan_pemesan }}</div>
                    @endif
                </div>
            @endif

            @if(count($jList) > 1 || count($tList) > 1)
                <details open style="margin-top:8px;border:1px solid var(--line);border-radius:12px;padding:8px 11px;background:#FAFAFA">
                    <summary style="cursor:pointer;font-weight:700;font-size:12.5px">
                        🧭 Urutan Titik Rute ({{ $jCount }} Jemput, {{ $tCount }} Tujuan)
                    </summary>
                    <div style="margin-top:6px;font-size:12.5px;line-height:1.55">
                        @if(count($jList) > 0)
                            <div><b>1. Pengambilan:</b></div>
                            <ol style="margin:2px 0 8px 18px;padding:0">
                                @foreach($jList as $idx => $pt)
                                    <li>
                                        <b>Jemput #{{ $idx + 1 }}</b>
                                        {{ $pt['area'] ?? '' }} — {{ $pt['alamat'] ?? '' }}
                                        @if(!empty($pt['hp'])) ({{ $pt['hp'] }}) @endif
                                        @if(!empty($pt['maps_url'])) · <a href="{{ $pt['maps_url'] }}" target="_blank" rel="noopener">Maps</a> @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif

                        @if(count($tList) > 0)
                            <div><b>2. Pengantaran:</b></div>
                            <ol style="margin:2px 0 0 18px;padding:0">
                                @foreach($tList as $idx => $pt)
                                    <li>
                                        <b>Tujuan #{{ $idx + 1 }}</b>
                                        {{ $pt['area'] ?? '' }} — {{ $pt['alamat'] ?? '' }}
                                        @if(!empty($pt['nama']) || !empty($pt['hp']))
                                            ({{ trim(($pt['nama'] ?? '') . ' ' . ($pt['hp'] ?? '')) }})
                                        @endif
                                        @if(!empty($pt['maps_url'])) · <a href="{{ $pt['maps_url'] }}" target="_blank" rel="noopener">Maps</a> @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                </details>
            @endif

            <div class="meta">
                <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
                @if(count($jList) > 1 || count($tList) > 1)
                    <span class="pill p-wa">Multi-Titik</span>
                @endif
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
                    <button type="submit" class="btn b-pri b-sm" style="margin-top:8px;width:100%">Simpan Langkah &amp; Lokasi</button>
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
