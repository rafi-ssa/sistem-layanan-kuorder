@php
    $hasMultiPoints = static function ($o): bool {
        $jList = is_array($o->titik_jemput_list ?? null) ? $o->titik_jemput_list : [];
        $tList = is_array($o->alamat_tujuan_list ?? null) ? $o->alamat_tujuan_list : [];
        return count($jList) > 1 || count($tList) > 1;
    };

    $filtered = match($filter) {
        'baru' => $orders->where('status', 'baru'),
        'multititik' => $orders->filter(fn($o) => $hasMultiPoints($o)),
        'hariini' => $orders->filter(fn($o) => $isToday($o->dibuat)),
        'selesai' => $orders->where('status', 'selesai'),
        'batal' => $orders->where('status', 'batal'),
        default => $orders->whereNotIn('status', ['selesai', 'batal']),
    };

    $menungguCount = $orders->where('status', 'baru')->count();
    $berjalanCount = $orders->whereIn('status', ['ditugaskan', 'jemput', 'diambil'])->count();
    $riderOnlineCount = $riders->where('online', true)->count();
@endphp

<div class="stats s3">
    <div class="stat"><div class="k">Menunggu</div><div class="v">{{ $menungguCount }}</div></div>
    <div class="stat"><div class="k">Berjalan</div><div class="v">{{ $berjalanCount }}</div></div>
    <div class="stat"><div class="k">Rider online</div><div class="v">{{ $riderOnlineCount }}</div></div>
</div>

<div class="chips">
    @foreach([
        'aktif' => 'Aktif',
        'baru' => 'Menunggu',
        'multititik' => 'Multi-Titik',
        'hariini' => 'Hari ini',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ] as $fk => $fl)
        <a href="{{ route('kuorder.app', ['tab' => 'order', 'filter' => $fk]) }}" class="chip {{ $filter === $fk ? 'a' : '' }}">{{ $fl }}</a>
    @endforeach
</div>

@forelse($filtered as $o)
    @php
        $otherRiders = $riders->where('id', '!=', $o->rider_id);
        $jemputEfektif = is_array($o->titik_jemput_efektif ?? null) && count($o->titik_jemput_efektif) > 0
            ? $o->titik_jemput_efektif
            : (is_array($o->titik_jemput_list ?? null) ? $o->titik_jemput_list : []);
        $tujuanEfektif = is_array($o->alamat_tujuan_efektif ?? null) && count($o->alamat_tujuan_efektif) > 0
            ? $o->alamat_tujuan_efektif
            : (is_array($o->alamat_tujuan_list ?? null) ? $o->alamat_tujuan_list : []);
        $jemputCount = max(1, count($jemputEfektif));
        $tujuanCount = max(1, count($tujuanEfektif));
    @endphp
    <div class="card">
        <div class="ohead">
            <div>
                <div class="oid">{{ $o->kode }}</div>
                <div class="osub">
                    {{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }}
                    · {{ strtoupper($o->layanan ?? 'reguler') }}
                    · {{ $o->jarak_km ?? 0 }} km
                    · {{ $jemputCount }} jemput / {{ $tujuanCount }} tujuan
                </div>
            </div>
            <div class="fare">{{ $rp($o->ongkir) }}</div>
        </div>

        @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => true])

        @if(!empty($o->nama_pemesan) || !empty($o->hp_pemesan) || !empty($o->email_pemesan) || !empty($o->catatan_pemesan))
            <div class="notice" style="margin-top:8px;background:#F8FAFC;border-color:#CBD5E1;color:#0F172A">
                <b>Data Pemesan:</b>
                {{ $o->nama_pemesan ?: '-' }}
                @if(!empty($o->hp_pemesan)) · {{ $o->hp_pemesan }} @endif
                @if(!empty($o->email_pemesan)) · {{ $o->email_pemesan }} @endif
                @if(!empty($o->catatan_pemesan))
                    <div class="hint" style="margin-top:2px">Catatan pemesan: {{ $o->catatan_pemesan }}</div>
                @endif
            </div>
        @endif

        @if(count($jemputEfektif) > 1 || count($tujuanEfektif) > 1)
            <details style="margin-top:8px;border:1px solid var(--line);border-radius:12px;padding:8px 11px;background:#FAFAFA">
                <summary style="cursor:pointer;font-weight:700;font-size:12.5px">
                    📍 Rincian Multi-Titik ({{ $jemputCount }} Jemput, {{ $tujuanCount }} Tujuan)
                </summary>
                <div style="margin-top:6px;font-size:12.5px;line-height:1.5">
                    @if(count($jemputEfektif) > 0)
                        <div><b>Titik Jemput:</b></div>
                        <ol style="margin:2px 0 8px 18px;padding:0">
                            @foreach($jemputEfektif as $idx => $pt)
                                <li>
                                    <b>#{{ $idx + 1 }}</b>
                                    {{ $pt['area'] ?? '' }} — {{ $pt['alamat'] ?? '' }}
                                    @if(!empty($pt['hp'])) ({{ $pt['hp'] }}) @endif
                                    @if(!empty($pt['maps_url'])) · <a href="{{ $pt['maps_url'] }}" target="_blank" rel="noopener">Maps</a> @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    @if(count($tujuanEfektif) > 0)
                        <div><b>Alamat Tujuan:</b></div>
                        <ol style="margin:2px 0 0 18px;padding:0">
                            @foreach($tujuanEfektif as $idx => $pt)
                                <li>
                                    <b>#{{ $idx + 1 }}</b>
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
            <span class="pill {{ ($o->ongkir_dikonfirmasi ?? false) ? 's-selesai' : 'p-wa' }}">
                {{ ($o->ongkir_dikonfirmasi ?? false) ? 'Tarif Dikonfirmasi' : 'Cek Ongkir (Sistem: ' . $rp($o->ongkir_sistem ?? $o->ongkir) . ')' }}
            </span>
            @if(count($jemputEfektif) > 1 || count($tujuanEfektif) > 1)
                <span class="pill p-wa">Multi-Titik</span>
            @endif
            @if($o->rider_id)<span class="pill p-gr">🛵 {{ $riderNama($o->rider_id) }}</span>@endif
            @if($o->cod)<span class="pill p-wa">COD {{ $rp($o->cod) }}</span>@endif
        </div>

        @if($o->catatan_admin)
            <div class="notice" style="margin-top:8px">{{ $o->catatan_admin }}</div>
        @endif

        @if($o->rider_id && ($assignedRider = $riders->get($o->rider_id)))
            @include('kuorder.partials.shared.rider_profile_card', ['riderObj' => $assignedRider])
        @endif

        <form method="POST" action="{{ route('orders.sesuaikan_ongkir', $o->id) }}" class="row2" style="margin-top:8px">
            @csrf
            <input name="jarak_km" type="number" step="0.1" min="0" value="{{ $o->jarak_km ?? 0 }}" placeholder="Km">
            <input name="ongkir" type="number" step="500" min="0" value="{{ $o->ongkir }}" placeholder="Ongkir final">
            <button class="btn b-ghost b-sm">Konfirmasi Ongkir</button>
        </form>

        @if($o->status === 'baru' && $riders->count())
            <form method="POST" action="{{ route('orders.tugaskan', $o->id) }}" class="row2" style="margin-top:8px">
                @csrf
                <select name="rider_id">
                    @foreach($riders as $r)
                        <option value="{{ $r->id }}">{{ $r->nama }} — {{ $r->kendaraan }}{{ $r->plat ? ' (' . $r->plat . ')' : '' }} · {{ $r->area }} ({{ $r->online ? 'Online' : 'Offline' }})</option>
                    @endforeach
                </select>
                <button class="btn b-pri b-sm">Tugaskan</button>
            </form>
        @endif

        @if(in_array($o->status, ['ditugaskan', 'jemput', 'diambil'], true) && $otherRiders->count())
            <details style="margin-top:10px;border:1px solid var(--line);border-radius:12px;padding:9px 11px;background:#FFF9F9">
                <summary style="cursor:pointer;font-weight:700;font-size:13px;color:var(--brand-d)">🔄 Alihkan Order ke Rider Lain</summary>
                <form method="POST" action="{{ route('orders.alihkan', $o->id) }}" style="margin-top:8px">
                    @csrf
                    <label style="margin-top:4px">Pilih rider pengganti</label>
                    <select name="rider_id" required>
                        @foreach($otherRiders as $r)
                            <option value="{{ $r->id }}">{{ $r->nama }} — {{ $r->kendaraan }}{{ $r->plat ? ' (' . $r->plat . ')' : '' }} · {{ $r->area }} ({{ $r->online ? 'Online' : 'Offline' }})</option>
                        @endforeach
                    </select>
                    <label>Alasan pengalihan (opsional)</label>
                    <input name="alasan" maxlength="250" placeholder="Contoh: Rider sebelumnya kendala di jalan">
                    <button class="btn b-pri b-sm" style="margin-top:8px;width:100%">Alihkan Order</button>
                </form>
            </details>
        @endif

        @if(!in_array($o->status, ['selesai', 'batal'], true))
            <details style="margin-top:8px;border:1px solid var(--line);border-radius:12px;padding:9px 11px;background:#fff">
                <summary style="cursor:pointer;font-weight:700;font-size:13px;color:var(--ink)">✏️ Edit Alamat &amp; Link Maps</summary>
                <form method="POST" action="{{ route('orders.edit_alamat', $o->id) }}" class="admin-edit-alamat-form" style="margin-top:8px">
                    @csrf
                    <label style="margin-top:4px">Area jemput</label>
                    <select name="pengirim_area" required>
                        @if(!in_array($o->pengirim_area, $areas, true))
                            <option value="{{ $o->pengirim_area }}" selected>{{ $o->pengirim_area }}</option>
                        @endif
                        @foreach($areas as $a)
                            <option value="{{ $a }}" {{ $o->pengirim_area === $a ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                    <label>Alamat jemput</label>
                    <textarea name="pengirim_alamat" required>{{ $o->pengirim_alamat }}</textarea>
                    <label>Link Google Maps jemput</label>
                    <input name="pengirim_maps_url" type="url" value="{{ $o->pengirim_maps_url ?? '' }}" placeholder="Kosongkan untuk generate otomatis dari alamat">

                    <label>Area antar</label>
                    <select name="penerima_area" required>
                        @if(!in_array($o->penerima_area, $areas, true))
                            <option value="{{ $o->penerima_area }}" selected>{{ $o->penerima_area }}</option>
                        @endif
                        @foreach($areas as $a)
                            <option value="{{ $a }}" {{ $o->penerima_area === $a ? 'selected' : '' }}>{{ $a }}</option>
                        @endforeach
                    </select>
                    <label>Alamat antar</label>
                    <textarea name="penerima_alamat" required>{{ $o->penerima_alamat }}</textarea>
                    <label>Link Google Maps antar</label>
                    <input name="penerima_maps_url" type="url" value="{{ $o->penerima_maps_url ?? '' }}" placeholder="Kosongkan untuk generate otomatis dari alamat">

                    @if($o->titik_tambahan || $o->titik_alamat)
                        <label>Alamat titik tambahan</label>
                        <input name="titik_alamat" value="{{ $o->titik_alamat }}">
                        <label>Kontak titik tambahan</label>
                        <input name="titik_kontak" value="{{ $o->titik_kontak }}">
                        <label>Link Google Maps titik tambahan</label>
                        <input name="titik_maps_url" type="url" value="{{ $o->titik_maps_url ?? '' }}" placeholder="Opsional">
                    @endif

                    <label>Jarak rute (km, opsional)</label>
                    <input name="jarak_km" type="number" step="0.1" min="0" value="{{ $o->jarak_km ?? 0 }}">

                    <label class="check"><input type="checkbox" name="generate_maps" value="1"> Generate ulang link Google Maps dari alamat baru</label>
                    <label class="check"><input type="checkbox" name="recalculate_distance" value="1"> Hitung ulang jarak km dari titik Maps saat simpan</label>

                    <button type="button" class="btn b-ghost b-sm btn-admin-cek-maps" data-cek-url="{{ route('maps.cek_rute') }}" data-csrf="{{ csrf_token() }}" style="margin-top:8px;width:100%">
                        🗺️ Generate Link &amp; Cek Titik Maps Sekarang
                    </button>
                    <p class="hint admin-maps-status"></p>

                    <button class="btn b-pri b-sm" style="margin-top:10px;width:100%">Simpan Perubahan Alamat</button>
                </form>
            </details>
        @endif
    </div>
@empty
    <div class="card empty"><h3>Tidak ada order</h3></div>
@endforelse

<script>
(function () {
    document.querySelectorAll('.btn-admin-cek-maps').forEach(btn => {
        btn.addEventListener('click', async () => {
            const form = btn.closest('.admin-edit-alamat-form');
            if (!form) return;
            const statusEl = form.querySelector('.admin-maps-status');
            const pUrlEl = form.querySelector('[name="pengirim_maps_url"]');
            const rUrlEl = form.querySelector('[name="penerima_maps_url"]');
            const tUrlEl = form.querySelector('[name="titik_maps_url"]');
            const jarakEl = form.querySelector('[name="jarak_km"]');

            btn.disabled = true;
            if (statusEl) statusEl.textContent = 'Mengecek titik lokasi & membuat link Maps...';

            try {
                const res = await fetch(btn.dataset.cekUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': btn.dataset.csrf || '',
                    },
                    body: JSON.stringify({
                        pAlamat: form.querySelector('[name="pengirim_alamat"]')?.value || '',
                        pArea: form.querySelector('[name="pengirim_area"]')?.value || '',
                        pMapsUrl: pUrlEl?.value || '',
                        rAlamat: form.querySelector('[name="penerima_alamat"]')?.value || '',
                        rArea: form.querySelector('[name="penerima_area"]')?.value || '',
                        rMapsUrl: rUrlEl?.value || '',
                        titikTambahan: !!form.querySelector('[name="titik_alamat"]'),
                        titikAlamat: form.querySelector('[name="titik_alamat"]')?.value || '',
                        titikMapsUrl: tUrlEl?.value || '',
                        forceGenerate: !(pUrlEl?.value.trim()) || !(rUrlEl?.value.trim()),
                    }),
                });
                const data = await res.json();
                if (data.pengirim?.maps_url && pUrlEl && !pUrlEl.value.trim()) pUrlEl.value = data.pengirim.maps_url;
                if (data.penerima?.maps_url && rUrlEl && !rUrlEl.value.trim()) rUrlEl.value = data.penerima.maps_url;
                if (data.titik?.maps_url && tUrlEl && !tUrlEl.value.trim()) tUrlEl.value = data.titik.maps_url;
                if (jarakEl && typeof data.jarak_km === 'number') jarakEl.value = data.jarak_km;
                if (statusEl) statusEl.textContent = `Titik dicek: estimasi jarak ${data.jarak_km} km (${data.method}). Klik Simpan untuk menerapkan.`;
            } catch (_) {
                if (statusEl) statusEl.textContent = 'Gagal memeriksa Maps secara online, cek manual atau simpan untuk generate link dari alamat.';
            } finally {
                btn.disabled = false;
            }
        });
    });
})();
</script>
