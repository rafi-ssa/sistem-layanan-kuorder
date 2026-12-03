@php
  $found = null;
  if ($kodeCari !== '') {
      $found = $orders->first(fn($o) => strtoupper($o->kode) === $kodeCari);
  }
  $recent = $orders->take(8);
@endphp

<div class="card">
  <form method="GET" action="{{ route('kuorder.app') }}">
    <input type="hidden" name="tab" value="lacak">
    <label>Kode pesanan</label>
    <div class="row2">
      <input name="kode" value="{{ $kodeCari }}" placeholder="Contoh: KU8X4K2A" style="text-transform:uppercase" required>
      <button class="btn b-pri b-sm">Lacak</button>
    </div>
  </form>
</div>

@if($kodeCari !== '' && !$found)
  <div class="card empty">
    <h3>Kode {{ $kodeCari }} tidak ditemukan</h3>
    <p>Periksa kembali kode pesanan Anda.</p>
  </div>
@elseif($found)
  @php
    $st = $found->status;
    $lw = $found->log_waktu ?? [];
    $steps = [
      ['baru', 'Pesanan masuk'],
      ['ditugaskan', 'Ditugaskan ke rider'],
      ['jemput', 'Rider menuju penjemputan'],
      ['diambil', 'Barang dibawa rider'],
      ['selesai', 'Selesai'],
    ];
    $stIdx = array_search($st, array_column($steps, 0), true);
  @endphp
  <div class="card">
    <div class="ohead">
      <div>
        <div class="oid">{{ $found->kode }}</div>
        <div class="osub">Dibuat {{ $tgl($found->dibuat) }} {{ $jam($found->dibuat) }} · {{ strtoupper($found->layanan ?? 'reguler') }}</div>
      </div>
      <span class="pill s-{{ $st }}">{{ $statusMap[$st] ?? $st }}</span>
    </div>

    <div class="route">
      <div class="stop">
        <div class="lb">Jemput · {{ $found->pengirim_area }}</div>
        <div class="ad">{{ $found->pengirim_alamat }}</div>
        <div class="nm">{{ $found->pengirim_nama }} · {{ $found->pengirim_hp }}</div>
      </div>
      <div class="stop drop">
        <div class="lb">Antar · {{ $found->penerima_area }}</div>
        <div class="ad">{{ $found->penerima_alamat }}</div>
        <div class="nm">{{ $found->penerima_nama }} · {{ $found->penerima_hp }}</div>
      </div>
    </div>

    @if($st === 'batal')
      <div class="notice">Dibatalkan: {{ $found->alasan_batal ?: '-' }}</div>
    @else
      @foreach($steps as $i => [$sk, $sl])
        @php
          $done = $stIdx !== false && $i <= $stIdx;
          $ts = $lw[$sk] ?? null;
        @endphp
        <div style="display:flex;gap:10px;align-items:center;padding:6px 0;opacity:{{ $done ? 1 : .45 }}">
          <span class="dot {{ $done ? 'on' : '' }}"></span>
          <b style="font-size:13.5px;flex:1">{{ $sl }}</b>
          <span class="osub">{{ $ts ? $tgl($ts) . ' ' . $jam($ts) : '' }}</span>
        </div>
      @endforeach
    @endif

    <div class="kv" style="margin-top:8px">
      <span>Ongkir</span>
      <span>
        {{ $rp($found->ongkir) }}
        @if(!$found->ongkir_dikonfirmasi)
          <small style="color:var(--warn)">(perkiraan)</small>
        @endif
      </span>
    </div>
    <div class="kv"><span>Cara bayar</span><span>{{ $found->metode_bayar ?? 'Tunai' }}</span></div>
    @if(($found->cod ?? 0) > 0)
      <div class="kv"><span>COD barang</span><span>{{ $rp($found->cod) }}</span></div>
    @endif
    @if($found->rider_id)
      <div class="kv"><span>Rider</span><span>{{ $riderNama($found->rider_id) }}</span></div>
    @endif
    @if($found->diterima_oleh)
      <div class="kv"><span>Diterima oleh</span><span>{{ $found->diterima_oleh }}</span></div>
    @endif

    @if($found->foto_ambil || $found->foto_antar)
      <div class="row2" style="margin-top:10px">
        @if($found->foto_ambil)
          <div>
            <div class="osub" style="margin-bottom:4px">Foto pengambilan</div>
            <img src="{{ asset('storage/' . $found->foto_ambil) }}" alt="Foto pengambilan" style="width:100%;height:120px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">
          </div>
        @endif
        @if($found->foto_antar)
          <div>
            <div class="osub" style="margin-bottom:4px">Foto pengantaran</div>
            <img src="{{ asset('storage/' . $found->foto_antar) }}" alt="Foto pengantaran" style="width:100%;height:120px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">
          </div>
        @endif
      </div>
    @endif

    @include('kuorder.partials.shared.chat_box', ['foundOrOrder' => $found])
  </div>
@endif

@if($recent->count())
  <div class="sec-t">Order terbaru</div>
  <div class="card">
    @foreach($recent as $o)
      <a href="{{ route('kuorder.app', ['tab' => 'lacak', 'kode' => $o->kode]) }}" class="li" style="text-decoration:none;color:inherit">
        <div>
          <div class="t">{{ $o->kode }} · <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span></div>
          <div class="s">{{ $o->pengirim_area }} → {{ $o->penerima_area }} · {{ $o->barang }}</div>
        </div>
        <div class="r">{{ $rp($o->ongkir) }}</div>
      </a>
    @endforeach
  </div>
@endif