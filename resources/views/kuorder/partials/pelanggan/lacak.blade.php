<div class="card">
    <div class="oid">📍 Lacak Pesanan</div>
    <div class="osub">Masukkan kode order Anda untuk melihat status dan chat dengan rider/admin.</div>

    <form method="GET" action="{{ route('kuorder.app') }}" style="margin-top:10px">
        <input type="hidden" name="tab" value="lacak">
        <div class="row2">
            <input type="text" name="kode" value="{{ $kodeCari ?? '' }}" placeholder="Contoh: KU1A2B3C" maxlength="20" style="text-transform:uppercase">
            <button type="submit" class="btn b-pri b-sm">Cari</button>
        </div>
    </form>
</div>

@if(($kodeCari ?? '') !== '')
    @if($trackedOrder ?? null)
        @php
            $o = $trackedOrder;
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

            @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => false])

            @if(!empty($o->nama_pemesan))
                <div class="osub" style="margin-top:6px">Pemesan: <b>{{ $o->nama_pemesan }}</b></div>
            @endif

            @if(count($jList) > 1 || count($tList) > 1)
                <details style="margin-top:8px;border:1px solid var(--line);border-radius:10px;padding:7px 10px;background:#FAFAFA">
                    <summary style="cursor:pointer;font-weight:700;font-size:12.5px">
                        🧭 Urutan Titik ({{ $jCount }} Jemput, {{ $tCount }} Tujuan)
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

            <div class="meta">
                <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
                @if(count($jList) > 1 || count($tList) > 1)
                    <span class="pill p-wa">Multi-Titik</span>
                @endif
                @if($o->rider_id)
                    <span class="pill p-gr">🛵 {{ $riderNama($o->rider_id) }}</span>
                @endif
            </div>

            @include('kuorder.partials.shared.rider_live_location', ['o' => $o])

            @if($o->rider_id && ($assignedRider = $riders->get($o->rider_id)))
                @include('kuorder.partials.shared.rider_profile_card', ['riderObj' => $assignedRider])
            @endif

            @include('kuorder.partials.shared.chat_box', [
                'order' => $o,
                'messages' => ($messagesByOrder[$o->id] ?? collect()),
                'kodeLacak' => $o->kode,
            ])
        </div>
    @else
        <div class="card empty">
            <h3>Kode order tidak ditemukan</h3>
            <p class="osub">Pastikan kode lacak yang Anda masukkan sudah benar.</p>
        </div>
    @endif
@endif
