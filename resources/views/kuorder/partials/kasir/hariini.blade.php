@php
    $kasirList = $orders->filter(fn($o) => $o->sumber === 'kasir' && $isToday($o->dibuat));
    $totKasir = (int) $kasirList->where('bayar', 'lunas')->sum('ongkir');
    $resolveRiderNama = $riderNama ?? fn($id) => optional($riders->get($id))->nama ?? ('Rider #' . $id);
@endphp

<div class="card hero">
    <div>Uang masuk di kasir hari ini</div>
    <div class="v">{{ $rp($totKasir) }}</div>
    <div class="s">{{ $kasirList->count() }} transaksi</div>
</div>

@forelse($kasirList as $o)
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
            <div style="text-align:right">
                <div class="fare">{{ $rp($o->ongkir) }}</div>
                <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
                @if(count($jList) > 1 || count($tList) > 1)
                    <span class="pill p-wa">Multi-Titik</span>
                @endif
            </div>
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
            <details style="margin-top:8px;border:1px solid var(--line);border-radius:10px;padding:7px 10px;background:#FAFAFA">
                <summary style="cursor:pointer;font-weight:700;font-size:12.5px">
                    📍 Urutan Titik ({{ $jCount }} Jemput, {{ $tCount }} Tujuan)
                </summary>
                <div style="margin-top:6px;font-size:12.5px;line-height:1.5">
                    @if(count($jList) > 0)
                        <div><b>Jemput:</b></div>
                        <ol style="margin:2px 0 6px 18px;padding:0">
                            @foreach($jList as $idx => $pt)
                                <li>
                                    <b>#{{ $idx + 1 }}</b> {{ $pt['area'] ?? '' }} — {{ $pt['alamat'] ?? '' }}
                                    @if(!empty($pt['hp'])) ({{ $pt['hp'] }}) @endif
                                    @if(!empty($pt['maps_url'])) · <a href="{{ $pt['maps_url'] }}" target="_blank" rel="noopener">Maps</a> @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    @if(count($tList) > 0)
                        <div><b>Tujuan:</b></div>
                        <ol style="margin:2px 0 0 18px;padding:0">
                            @foreach($tList as $idx => $pt)
                                <li>
                                    <b>#{{ $idx + 1 }}</b> {{ $pt['area'] ?? '' }} — {{ $pt['alamat'] ?? '' }}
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

        <div class="kv">
            <span>Pembayaran</span>
            <span>{{ $o->kasir_metode ?? $o->metode_bayar ?? 'Tunai' }} · {{ ($o->bayar ?? '') === 'lunas' ? 'Lunas' : 'Bayar di tujuan' }}</span>
        </div>
        @if(($o->kasir_kembali ?? 0) > 0)
            <div class="kv"><span>Kembalian</span><span>{{ $rp($o->kasir_kembali) }}</span></div>
        @endif
        @if(($o->cod ?? 0) > 0)
            <div class="kv"><span>COD</span><span>{{ $rp($o->cod) }}</span></div>
        @endif
        @if($o->rider_id)
            <div class="kv"><span>Rider</span><span>{{ $resolveRiderNama($o->rider_id) }}</span></div>
        @endif
    </div>
@empty
    <div class="card empty">
        <h3>Belum ada transaksi kasir hari ini</h3>
        <p class="osub">Transaksi dari tab Baru dengan sumber kasir akan muncul di sini.</p>
    </div>
@endforelse
