@php
  $aktifList = $riderMe
    ? $orders->filter(fn($o) => (int) $o->rider_id === (int) $riderMe->id && in_array($o->status, ['jemput', 'diambil'], true))
    : collect();
@endphp

@forelse($aktifList as $o)
  @php
    $tujuanHp = $o->status === 'jemput' ? $o->pengirim_hp : $o->penerima_hp;
    $waClean  = preg_replace('/^0/', '62', preg_replace('/\D/', '', $tujuanHp));
    $tagih    = ((int) ($o->cod ?? 0)) + (($o->bayar ?? '') === 'tunai_kurir' ? (int) ($o->ongkir ?? 0) : 0);
    $mapsQuery = urlencode($o->status === 'jemput'
      ? $o->pengirim_alamat . ' ' . $o->pengirim_area
      : $o->penerima_alamat . ' ' . $o->penerima_area);
  @endphp
  <div class="card">
    <div class="ohead">
      <div>
        <div class="oid">{{ $o->kode }}</div>
        <div class="osub">{{ $statusMap[$o->status] ?? $o->status }} · {{ strtoupper($o->layanan ?? 'reguler') }} · {{ $o->jarak_km ?? 0 }} km</div>
      </div>
      <div class="fare">{{ $rp($o->ongkir * $komisi / 100) }}</div>
    </div>

    <div class="route">
      <div class="stop">
        <div class="lb">Jemput · {{ $o->pengirim_area }}</div>
        <div class="ad">{{ $o->pengirim_alamat }}</div>
        <div class="nm">{{ $o->pengirim_nama }} · {{ $o->pengirim_hp }}</div>
      </div>
      <div class="stop drop">
        <div class="lb">Antar · {{ $o->penerima_area }}</div>
        <div class="ad">{{ $o->penerima_alamat }}</div>
        <div class="nm">{{ $o->penerima_nama }} · {{ $o->penerima_hp }}</div>
      </div>
    </div>

    <div class="kv"><span>Barang / Berat</span><span>{{ $o->barang }} ({{ $o->berat_list ?? 1 }} kg)</span></div>
    <div class="kv"><span>Cara bayar</span><span>{{ $o->metode_bayar ?? 'Tunai' }} ({{ ($o->bayar ?? '') === 'lunas' ? 'Lunas' : 'Bayar di tujuan' }})</span></div>
    @if($o->toko)<div class="kv"><span>Toko</span><span>{{ $o->toko }}</span></div>@endif
    @if($o->daftar_belanja)<div class="kv"><span>Daftar belanja</span><span>{!! nl2br(e($o->daftar_belanja)) !!}</span></div>@endif
    @if($o->catatan)<div class="notice" style="margin-top:8px">Catatan: {{ $o->catatan }}</div>@endif

    <div class="links">
      <a href="https://wa.me/{{ $waClean }}" target="_blank">💬 WhatsApp</a>
      <a href="https://www.google.com/maps/search/?api=1&query={{ $mapsQuery }}" target="_blank">🗺️ Buka Maps</a>
    </div>

    @if($tagih > 0)
      <div class="total"><span>Total COD + Ongkir tunai</span><b>{{ $rp($tagih) }}</b></div>
    @endif

    @if($o->foto_ambil)
      <div style="margin:10px 0">
        <div class="osub" style="margin-bottom:4px">Bukti foto pengambilan:</div>
        <img src="{{ asset('storage/' . $o->foto_ambil) }}" alt="Bukti ambil" style="width:100%;max-height:220px;object-fit:cover;border-radius:12px;border:1px solid var(--line)">
      </div>
    @endif

    @if($o->status === 'jemput')
      <form method="POST" action="{{ route('orders.langkah', $o->id) }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="status" value="diambil">
        <label>Foto dokumentasi pengambilan (opsional)</label>
        <input type="file" name="foto_ambil" accept="image/*" capture="environment">
        <button class="btn b-pri" style="margin-top:10px">Barang sudah diambil</button>
      </form>
    @else
      <form method="POST" action="{{ route('orders.selesai', $o->id) }}" enctype="multipart/form-data">
        @csrf
        <label>Diterima oleh</label>
        <input name="diterima_oleh" value="{{ $o->penerima_nama }}">
        <label>Foto dokumentasi pengantaran (opsional)</label>
        <input type="file" name="foto_antar" accept="image/*" capture="environment">
        <button class="btn b-ok" style="margin-top:10px">Selesaikan pengantaran</button>
      </form>
    @endif

    <form method="POST" action="{{ route('orders.batal', $o->id) }}" style="margin-top:8px">
      @csrf
      <input type="hidden" name="alasan" value="Kendala di lapangan">
      <button class="btn b-bad">Batalkan order</button>
    </form>

    @include('kuorder.partials.shared.chat_box', ['foundOrOrder' => $o])
  </div>
@empty
  <div class="card empty"><h3>Tidak ada antaran aktif</h3></div>
@endforelse