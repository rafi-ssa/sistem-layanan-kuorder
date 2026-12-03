@if($riderMe && $saldoSaya)
  <div class="card">
    <div class="kv"><span>Uang COD dipegang</span><span>{{ $rp($saldoSaya['cod']) }}</span></div>
    <div class="kv"><span>Ongkir tunai dipegang</span><span>{{ $rp($saldoSaya['ong']) }}</span></div>
    <div class="kv"><span>Hak rider</span><span>−{{ $rp($saldoSaya['hak']) }}</span></div>
    <div class="kv"><span><b>{{ $saldoSaya['net'] >= 0 ? 'Harus disetor' : 'Kuorder bayar ke rider' }}</b></span><span>{{ $rp(abs($saldoSaya['net'])) }}</span></div>
  </div>
@else
  <div class="card empty"><h3>Profil rider belum tersedia</h3></div>
@endif