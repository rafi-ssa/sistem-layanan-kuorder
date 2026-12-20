@php $sellerOrders = $orders->where('dibuat_oleh', $user?->id); @endphp

<div class="sec-t">Riwayat Pesanan Seller ({{ $sellerOrders->count() }})</div>

@forelse($sellerOrders as $o)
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
                    · {{ $o->penerima_nama }}
                    · {{ $jCount }} jemput / {{ $tCount }} tujuan
                </div>
            </div>
            <div style="text-align:right">
                <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
                @if(count($jList) > 1 || count($tList) > 1)
                    <span class="pill p-wa">Multi-Titik</span>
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

        <div class="kv"><span>Layanan</span><span>{{ strtoupper($o->layanan ?? 'reguler') }}</span></div>
        <div class="kv"><span>Ongkir</span><span>{{ $rp($o->ongkir) }}</span></div>

        @if($o->rider_id && ($assignedRider = $riders->get($o->rider_id)))
            @include('kuorder.partials.shared.rider_profile_card', ['riderObj' => $assignedRider])
        @endif
    </div>
@empty
    <div class="card empty"><h3>Belum ada pesanan</h3></div>
@endforelse
