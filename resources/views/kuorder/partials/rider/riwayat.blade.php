@php
  $riwayatRider = $riderMe
    ? $orders->filter(fn($o) => (int) $o->rider_id === (int) $riderMe->id && in_array($o->status, ['selesai', 'batal'], true))
    : collect();
@endphp

<div class="sec-t">Riwayat Order Saya ({{ $riwayatRider->count() }})</div>

@forelse($riwayatRider as $o)
  @php $selesaiTs = $o->log_waktu['selesai'] ?? $o->log_waktu['batal'] ?? $o->dibuat; @endphp
  <div class="card">
    <div class="ohead">
      <div>
        <div class="oid">{{ $o->kode }}</div>
        <div class="osub">{{ $tgl($selesaiTs) }} {{ $jam($selesaiTs) }} · {{ strtoupper($o->layanan ?? 'reguler') }} · {{ $o->jarak_km ?? 0 }} km</div>
      </div>
      <div style="text-align:right">
        <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
        @if($o->status === 'selesai')
          <div class="fare" style="margin-top:4px">+{{ $rp($o->pendapatan_rider ?? 0) }}</div>
        @endif
      </div>
    </div>

    <div class="route">
      <div class="stop">
        <div class="lb">Jemput · {{ $o->pengirim_area }}</div>
        <div class="ad">{{ $o->pengirim_alamat }}</div>
      </div>
      <div class="stop drop">
        <div class="lb">Antar · {{ $o->penerima_area }}</div>
        <div class="ad">{{ $o->penerima_alamat }}</div>
      </div>
    </div>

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