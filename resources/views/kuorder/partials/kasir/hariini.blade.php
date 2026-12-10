@php
  $kasirList = $orders->filter(fn($o) => $o->sumber === 'kasir' && $isToday($o->dibuat));
  $totKasir = (int) $kasirList->where('bayar', 'lunas')->sum('ongkir');
@endphp

<div class="card hero">
  <div>Uang masuk di kasir hari ini</div>
  <div class="v">{{ $rp($totKasir) }}</div>
  <div class="s">{{ $kasirList->count() }} transaksi</div>
</div>