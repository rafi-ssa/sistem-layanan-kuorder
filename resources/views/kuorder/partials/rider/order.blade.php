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
      @endphp
      <div class="card">
        <div class="ohead">
          <div>
            <div class="oid">{{ $o->kode }} · <span class="pill s-ditugaskan">Ditugaskan</span></div>
            <div class="osub">{{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }} · {{ $layNama($o->layanan) }} · {{ $o->jarak_km ?? 0 }} km</div>
          </div>
          <div class="fare">{{ $rp($hakRider) }}<div class="osub">Ongkir {{ $rp($o->ongkir) }}</div></div>
        </div>
        @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => true])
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

        @php
          $otherRiders = $riders->where('id', '!=', $riderMe->id);
        @endphp
        @if($otherRiders->count())
          <details style="margin-top:8px;border:1px solid var(--line);border-radius:12px;padding:8px 10px;background:#FFF9F9">
            <summary style="cursor:pointer;font-weight:700;font-size:12.5px;color:var(--brand-d)">🔄 Alihkan ke Rider Lain</summary>
            <form method="POST" action="{{ route('orders.alihkan', $o->id) }}" style="margin-top:8px">
              @csrf
              <select name="rider_id" required>
                @foreach($otherRiders as $or)
                  <option value="{{ $or->id }}">{{ $or->nama }} — {{ $or->kendaraan }} · {{ $or->area }} ({{ $or->online ? 'Online' : 'Offline' }})</option>
                @endforeach
              </select>
              <input name="alasan" maxlength="250" placeholder="Alasan pengalihan (opsional)" style="margin-top:6px">
              <button class="btn b-ghost" style="margin-top:6px">Alihkan Order</button>
            </form>
          </details>
        @endif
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
      @endphp
      <div class="card">
        <div class="ohead">
          <div>
            <div class="oid">{{ $o->kode }}</div>
            <div class="osub">{{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }} · {{ $layNama($o->layanan) }} · {{ $o->jarak_km ?? 0 }} km</div>
          </div>
          <div class="fare">{{ $rp($hakRider) }}<div class="osub">Ongkir {{ $rp($o->ongkir) }}</div></div>
        </div>

        @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => true])

        <div class="meta">
          <span class="pill p-gr">📦 {{ $o->barang }} ({{ $o->berat_list ?? 1 }} kg)</span>
          <span class="pill p-gr">💳 {{ $o->metode_bayar ?? 'Tunai' }}</span>
          @if(($o->cod ?? 0) > 0)<span class="pill p-wa">COD {{ $rp($o->cod) }}</span>@endif
          @if($o->is_kue)<span class="pill p-wa">🎂 Kue</span>@endif
          @if($o->is_kaca)<span class="pill p-wa">🥛 Kaca</span>@endif
          @if($o->titik_tambahan)<span class="pill p-gr">📍 +1 Titik ({{ $o->titik_km ?? 0 }} km)</span>@endif
        </div>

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