@php
  $filtered = match($filter) {
    'baru'    => $orders->where('status', 'baru'),
    'hariini' => $orders->filter(fn($o) => $isToday($o->dibuat)),
    'selesai' => $orders->where('status', 'selesai'),
    'batal'   => $orders->where('status', 'batal'),
    default   => $orders->whereNotIn('status', ['selesai', 'batal']),
  };
@endphp

<div class="stats s3">
  <div class="stat"><div class="k">Menunggu</div><div class="v">{{ $orders->where('status', 'baru')->count() }}</div></div>
  <div class="stat"><div class="k">Berjalan</div><div class="v">{{ $orders->whereIn('status', ['ditugaskan', 'jemput', 'diambil'])->count() }}</div></div>
  <div class="stat"><div class="k">Rider online</div><div class="v">{{ $riders->where('online', true)->count() }}</div></div>
</div>

<div class="chips">
  @foreach(['aktif' => 'Aktif', 'baru' => 'Menunggu', 'hariini' => 'Hari ini', 'selesai' => 'Selesai', 'batal' => 'Batal'] as $fk => $fl)
    <a href="{{ route('kuorder.app', ['tab' => 'order', 'filter' => $fk]) }}" class="chip {{ $filter === $fk ? 'a' : '' }}">{{ $fl }}</a>
  @endforeach
</div>

@forelse($filtered as $o)
  <div class="card">
    <div class="ohead">
      <div><div class="oid">{{ $o->kode }}</div><div class="osub">{{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }} · {{ strtoupper($o->layanan ?? 'reguler') }} · {{ $o->jarak_km ?? 0 }} km</div></div>
      <div class="fare">{{ $rp($o->ongkir) }}</div>
    </div>
    <div class="route">
      <div class="stop"><div class="lb">Jemput · {{ $o->pengirim_area }}</div><div class="ad">{{ $o->pengirim_alamat }}</div></div>
      <div class="stop drop"><div class="lb">Antar · {{ $o->penerima_area }}</div><div class="ad">{{ $o->penerima_alamat }}</div></div>
    </div>
    <div class="meta">
      <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
      <span class="pill {{ ($o->ongkir_dikonfirmasi ?? false) ? 's-selesai' : 'p-wa' }}">
        {{ ($o->ongkir_dikonfirmasi ?? false) ? 'Tarif Dikonfirmasi' : 'Cek Ongkir (Sistem: ' . $rp($o->ongkir_sistem ?? $o->ongkir) . ')' }}
      </span>
      @if($o->rider_id)<span class="pill p-gr">🛵 {{ $riderNama($o->rider_id) }}</span>@endif
      @if($o->cod)<span class="pill p-wa">COD {{ $rp($o->cod) }}</span>@endif
    </div>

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
            <option value="{{ $r->id }}">{{ $r->nama }} ({{ $r->online ? 'Online' : 'Offline' }})</option>
          @endforeach
        </select>
        <button class="btn b-pri b-sm">Tugaskan</button>
      </form>
    @endif
  </div>
@empty
  <div class="card empty"><h3>Tidak ada order</h3></div>
@endforelse