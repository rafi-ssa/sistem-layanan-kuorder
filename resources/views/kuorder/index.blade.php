@extends('layouts.kuorder')

@section('content')
@php
  $rp = fn($n) => 'Rp' . number_format((int) round($n ?? 0), 0, ',', '.');
  $jam = fn($t) => $t ? date('H:i', (int) round($t / 1000)) : '';
  $tgl = fn($t) => $t ? date('d M', (int) round($t / 1000)) : '';
  $isToday = fn($t) => $t && date('Y-m-d', (int) round($t / 1000)) === date('Y-m-d');
  $komisi = min(100, max(0, (int) $tarif->komisi));
  $riderNama = fn($id) => $riders->get($id)?->nama ?? 'Rider';
@endphp

@if($role === 'admin' && !$isAdmin)
  <div class="card empty">
    <h3>Khusus Admin</h3>
    <p>Akun {{ $user?->email }} belum terdaftar sebagai admin.</p>
  </div>
@elseif(in_array($role, ['pelanggan', 'seller'], true) && $tab === 'pesan')
  @include('kuorder.partials.pelanggan.pesan')
  @include('kuorder.scripts.maps_estimator')
@elseif(in_array($role, ['pelanggan', 'seller'], true) && $tab === 'lacak')
  @include('kuorder.partials.pelanggan.lacak')
@elseif($role === 'seller' && $tab === 'riwayat')
  @include('kuorder.partials.seller.riwayat')
@elseif($role === 'kasir' && $tab === 'baru')
  @include('kuorder.partials.kasir.baru')
@elseif($role === 'kasir' && $tab === 'hariini')
  @include('kuorder.partials.kasir.hariini')
@elseif($role === 'rider' && $tab === 'order')
  @include('kuorder.partials.rider.order')
@elseif($role === 'rider' && $tab === 'antar')
  @include('kuorder.partials.rider.antar')
@elseif($role === 'rider' && $tab === 'dompet')
  @include('kuorder.partials.rider.dompet')
@elseif($role === 'rider' && $tab === 'akun')
  @include('kuorder.partials.rider.akun')
@elseif($role === 'rider' && $tab === 'riwayat')
  @include('kuorder.partials.rider.riwayat')
@elseif($role === 'admin' && $tab === 'order')
  @include('kuorder.partials.admin.order')
@elseif($role === 'admin' && $tab === 'rider')
  @include('kuorder.partials.admin.rider')
@elseif($role === 'admin' && $tab === 'akun')
  @include('kuorder.partials.admin.akun')
@elseif($role === 'admin' && $tab === 'laporan')
  @include('kuorder.partials.admin.laporan')
@elseif($role === 'admin' && $tab === 'tarif')
  @include('kuorder.partials.admin.tarif')
@endif
@endsection