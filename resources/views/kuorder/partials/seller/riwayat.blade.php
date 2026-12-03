@php $sellerOrders = $orders->where('dibuat_oleh', $user?->id); @endphp

<div class="sec-t">Riwayat Pesanan Seller ({{ $sellerOrders->count() }})</div>
@forelse($sellerOrders as $o)
  <div class="card">
    <div class="ohead">
      <div><div class="oid">{{ $o->kode }}</div><div class="osub">{{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }} · {{ $o->penerima_nama }}</div></div>
      <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
    </div>
    <div class="kv"><span>Layanan</span><span>{{ strtoupper($o->layanan ?? 'reguler') }}</span></div>
    <div class="kv"><span>Ongkir</span><span>{{ $rp($o->ongkir) }}</span></div>
  </div>
@empty
  <div class="card empty"><h3>Belum ada pesanan</h3></div>
@endforelse