@php
    $riwayatRider = $riderMe
        ? $orders->filter(fn($o) => (int) $o->rider_id === (int) $riderMe->id && in_array($o->status, ['selesai', 'batal'], true))
        : collect();
@endphp

<div class="sec-t">Riwayat Order Saya ({{ $riwayatRider->count() }})</div>

@forelse($riwayatRider as $o)
    @php
        $selesaiTs = $o->log_waktu['selesai'] ?? $o->log_waktu['batal'] ?? $o->dibuat;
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
                    {{ $tgl($selesaiTs) }} {{ $jam($selesaiTs) }}
                    · {{ strtoupper($o->layanan ?? 'reguler') }}
                    · {{ $o->jarak_km ?? 0 }} km
                    · {{ $jCount }} jemput / {{ $tCount }} tujuan
                </div>
            </div>
            <div style="text-align:right">
                <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
                @if(count($jList) > 1 || count($tList) > 1)
                    <span class="pill p-wa">Multi-Titik</span>
                @endif
                @if($o->status === 'selesai')
                    <div class="fare" style="margin-top:4px">+{{ $rp($o->pendapatan_rider ?? 0) }}</div>
                @endif
            </div>
        </div>

        @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => false])

        @if(!empty($o->nama_pemesan))
            <div class="kv"><span>Pemesan</span><span>{{ $o->nama_pemesan }}</span></div>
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
                                    @if(!empty($pt['maps_url'])) · <a href="{{ $pt['maps_url'] }}" target="_blank" rel="noopener">Maps</a> @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </details>
        @endif

        <div class="kv"><span>Barang</span><span>{{ $o->barang }}</span></div>
        <div class="kv"><span>Ongkir / COD</span><span>{{ $rp($o->ongkir) }} / {{ $rp($o->cod ?? 0) }}</span></div>
        @if($o->diterima_oleh)
            <div class="kv"><span>Diterima oleh</span><span>{{ $o->diterima_oleh }}</span></div>
        @endif
        @if($o->alasan_batal)
            <div class="kv"><span>Alasan batal</span><span>{{ $o->alasan_batal }}</span></div>
        @endif

        @if($o->foto_ambil || $o->foto_antar)
            <div class="row2" style="margin-top:10px">
                @if($o->foto_ambil)
                    <div>
                        <div class="osub" style="margin-bottom:4px">Foto ambil</div>
                        <img src="{{ asset('storage/' . $o->foto_ambil) }}" alt="Foto ambil" style="width:100%;height:120px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">
                    </div>
                @endif
                @if($o->foto_antar)
                    <div>
                        <div class="osub" style="margin-bottom:4px">Foto antar</div>
                        <img src="{{ asset('storage/' . $o->foto_antar) }}" alt="Foto antar" style="width:100%;height:120px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">
                    </div>
                @endif
            </div>
        @endif
    </div>
@empty
    <div class="card empty"><h3>Belum ada riwayat order</h3><p>Order yang selesai atau dibatalkan akan muncul di sini.</p></div>
@endforelse
