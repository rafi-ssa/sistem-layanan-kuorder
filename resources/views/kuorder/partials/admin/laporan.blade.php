@php
  $selToday = $orders->filter(fn($o) => $o->status === 'selesai' && $isToday($o->log_waktu['selesai'] ?? 0));
  $omzetToday = $selToday->sum('ongkir');
@endphp

<div class="card hero">
  <div>Omzet ongkir hari ini (selesai)</div>
  <div class="v">{{ $rp($omzetToday) }}</div>
  <div class="s">{{ $selToday->count() }} order selesai</div>
</div>