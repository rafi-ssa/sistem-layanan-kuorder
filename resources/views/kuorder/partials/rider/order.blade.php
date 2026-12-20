@if(!$riderMe)
    <div class="notice">Lengkapi profil rider dulu agar bisa narik order.</div>
    <div class="card">
        <form method="POST" action="{{ route('rider.profile') }}">
            @csrf
            <label>Nama lengkap</label><input name="nama" value="{{ $user->name }}" required>
            <label>No. HP / WA</label><input name="hp" required>
            <div class="grid2">
                <div><label>Kendaraan</label><select name="kendaraan"><option>Motor</option><option>Mobil</option></select></div>
                <div><label>Plat nomor</label><input name="plat" placeholder="DA 1234 XX"></div>
            </div>
            <label>Area utama</label><select name="area">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select>
            <button class="btn b-pri" style="margin-top:14px">Simpan profil</button>
        </form>
    </div>
@else
    @php
        $doneToday = $orders->filter(fn($o) => (int) $o->rider_id === (int) $riderMe->id && $o->status === 'selesai' && $isToday($o->log_waktu['selesai'] ?? 0));
        $mineAssigned = $orders->filter(fn($o) => $o->status === 'ditugaskan' && (int) $o->rider_id === (int) $riderMe->id);
        $poolOrders = $orders->where('status', 'baru');
        $layNama = fn($k) => $layananList[$k]['nama'] ?? strtoupper($k ?? 'reguler');

        $renderMultiPoints = static function ($o) {
            $jList = is_array($o->titik_jemput_efektif ?? null) && count($o->titik_jemput_efektif) > 0
                ? $o->titik_jemput_efektif
                : (is_array($o->titik_jemput_list ?? null) ? $o->titik_jemput_list : []);
            $tList = is_array($o->alamat_tujuan_efektif ?? null) && count($o->alamat_tujuan_efektif) > 0
                ? $o->alamat_tujuan_efektif
                : (is_array($o->alamat_tujuan_list ?? null) ? $o->alamat_tujuan_list : []);
            return [$jList, $tList];
        };
    @endphp

    <div class="stats">
        <div class="stat"><div class="k">Pendapatan hari ini</div><div class="v">{{ $rp($doneToday->sum('pendapatan_rider')) }}</div></div>
        <div class="stat"><div class="k">Selesai hari ini</div><div class="v">{{ $doneToday->count() }}</div></div>
    </div>

    @if($mineAssigned->count())
        <div class="sec-t">Ditugaskan ke kamu ({{ $mineAssigned->count() }})</div>
        @foreach($mineAssigned as $o)
            @php
                $hakRider = (int) round(($o->ongkir ?? 0) * $komisi / 100);
                $tagihan = (int) ($o->cod ?? 0) + (($o->bayar ?? '') === 'tunai_kurir' ? (int) ($o->ongkir ?? 0) : 0);
                [$jList, $tList] = $renderMultiPoints($o);
            @endphp
            <div class="card">
                <div class="ohead">
                    <div>
                        <div class="oid">{{ $o->kode }} · <span class="pill s-ditugaskan">Ditugaskan</span></div>
                        <div class="osub">
                            {{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }}
                            · {{ $layNama($o->layanan) }}
                            · {{ $o->jarak_km ?? 0 }} km
                            · {{ max(1, count($jList)) }} jemput / {{ max(1, count($tList)) }} tujuan
                        </div>
                    </div>
                    <div class="fare">{{ $rp($hakRider) }}<div class="osub">Ongkir {{ $rp($o->ongkir) }}</div></div>
                </div>

                @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => true])

                @if(!empty($o->nama_pemesan) || !empty($o->hp_pemesan) || !empty($o->catatan_pemesan))
                    <div class="kv">
                        <span>Pemesan</span>
                        <span>{{ $o->nama_pemesan ?: '-' }}{{ !empty($o->hp_pemesan) ? ' · ' . $o->hp_pemesan : '' }}</span>
                    </div>
                    @if(!empty($o->catatan_pemesan))
                        <div class="kv"><span>Catatan pemesan</span><span>{{ $o->catatan_pemesan }}</span></div>
                    @endif
                @endif

                @if(count($jList) > 1 || count($tList) > 1)
                    <details style="margin-top:8px;border:1px solid var(--line);border-radius:10px;padding:7px 10px;background:#FAFAFA">
                        <summary style="cursor:pointer;font-weight:700;font-size:12.5px">
                            📍 Urutan Titik ({{ count($jList) }} Jemput, {{ count($tList) }} Tujuan)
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

                <div class="kv"><span>Barang / Berat</span><span>{{ $o->barang }} ({{ $o->berat_list ?? 1 }} kg)</span></div>
                <div class="kv"><span>Pembayaran</span><span>{{ $o->metode_bayar ?? 'Tunai' }} · {{ ($o->bayar ?? '') === 'lunas' ? 'Lunas' : 'Bayar di tujuan' }}</span></div>
                @if($tagihan > 0)<div class="kv"><span>Total ditalangi/ditagih</span><span>{{ $rp($tagihan) }}</span></div>@endif
                @if($o->toko)<div class="kv"><span>Toko belanja</span><span>{{ $o->toko }}</span></div>@endif
                @if($o->daftar_belanja)<div class="kv"><span>Daftar belanja</span><span>{!! nl2br(e($o->daftar_belanja)) !!}</span></div>@endif
                @if($o->titik_tambahan)<div class="kv"><span>Titik tambahan</span><span>{{ $o->titik_alamat }} ({{ $o->titik_km ?? 0 }} km)</span></div>@endif
                @if($o->catatan_admin)<div class="notice" style="margin-top:8px">{{ $o->catatan_admin }}</div>@endif
                @if($o->catatan)<div class="notice" style="margin-top:8px">Catatan: {{ $o->catatan }}</div>@endif

                <div class="row2" style="margin-top:10px">
                    <form method="POST" action="{{ route('orders.tolak', $o->id) }}">@csrf<button class="btn b-ghost">Tolak</button></form>
                    <form method="POST" action="{{ route('orders.ambil', $o->id) }}">@csrf<button class="btn b-pri">Terima Order</button></form>
                </div>
            </div>
        @endforeach
    @endif

    <div class="sec-t">Order tersedia</div>
    @if(!$riderMe->online)
        <div class="card empty">Tekan tombol <b>Offline</b> di atas menjadi <b>Online</b> untuk melihat order tersedia.</div>
    @else
        @forelse($poolOrders as $o)
            @php
                $hakRider = (int) round(($o->ongkir ?? 0) * $komisi / 100);
                $tagihan = (int) ($o->cod ?? 0) + (($o->bayar ?? '') === 'tunai_kurir' ? (int) ($o->ongkir ?? 0) : 0);
                [$jList, $tList] = $renderMultiPoints($o);
            @endphp
            <div class="card">
                <div class="ohead">
                    <div>
                        <div class="oid">{{ $o->kode }}</div>
                        <div class="osub">
                            {{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }}
                            · {{ $layNama($o->layanan) }}
                            · {{ $o->jarak_km ?? 0 }} km
                        </div>
                    </div>
                    <div class="fare">{{ $rp($hakRider) }}<div class="osub">Ongkir {{ $rp($o->ongkir) }}</div></div>
                </div>

                @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => true])

                <div class="meta">
                    <span class="pill p-gr">📦 {{ $o->barang }} ({{ $o->berat_list ?? 1 }} kg)</span>
                    <span class="pill p-gr">💳 {{ $o->metode_bayar ?? 'Tunai' }}</span>
                    @if(count($jList) > 1 || count($tList) > 1)
                        <span class="pill p-wa">📍 {{ max(1, count($jList)) }}J / {{ max(1, count($tList)) }}T</span>
                    @endif
                    @if(($o->cod ?? 0) > 0)<span class="pill p-wa">COD {{ $rp($o->cod) }}</span>@endif
                    @if($o->is_kue)<span class="pill p-wa">🎂 Kue</span>@endif
                    @if($o->is_kaca)<span class="pill p-wa">🥛 Kaca</span>@endif
                    @if($o->titik_tambahan)<span class="pill p-gr">📍 +1 Titik ({{ $o->titik_km ?? 0 }} km)</span>@endif
                </div>

                @if(!empty($o->nama_pemesan) || !empty($o->hp_pemesan))
                    <div class="kv"><span>Pemesan</span><span>{{ $o->nama_pemesan ?: '-' }}{{ !empty($o->hp_pemesan) ? ' · ' . $o->hp_pemesan : '' }}</span></div>
                @endif

                @if(count($jList) > 1 || count($tList) > 1)
                    <details style="margin-top:8px;border:1px solid var(--line);border-radius:10px;padding:7px 10px;background:#FAFAFA">
                        <summary style="cursor:pointer;font-weight:700;font-size:12.5px">
                            📍 Urutan Titik ({{ count($jList) }} Jemput, {{ count($tList) }} Tujuan)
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

                @if($o->toko)
                    <div class="kv"><span>Toko</span><span>{{ $o->toko }}</span></div>
                @endif
                @if($o->daftar_belanja)
                    <div class="kv"><span>Daftar belanja</span><span>{!! nl2br(e($o->daftar_belanja)) !!}</span></div>
                @endif
                @if(($o->estimasi_belanja ?? 0) > 0)
                    <div class="kv"><span>Estimasi belanja</span><span>{{ $rp($o->estimasi_belanja) }}</span></div>
                @endif
                @if($tagihan > 0)
                    <div class="kv"><span>Uang COD + Ongkir tunai</span><span>{{ $rp($tagihan) }}</span></div>
                @endif
                @if($o->catatan)
                    <div class="notice" style="margin-top:8px">Catatan: {{ $o->catatan }}</div>
                @endif

                <form method="POST" action="{{ route('orders.ambil', $o->id) }}" style="margin-top:10px">
                    @csrf
                    <button class="btn b-pri">Ambil Order Ini</button>
                </form>
            </div>
        @empty
            <div class="card empty">Belum ada order baru.</div>
        @endforelse
    @endif
@endif