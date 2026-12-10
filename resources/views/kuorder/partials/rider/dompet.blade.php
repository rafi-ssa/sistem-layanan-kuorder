@if($riderMe && $saldoSaya)
  @php
    $codKantor = (int) ($saldoSaya['cod'] ?? 0);
    $codTalanganTunai = (int) ($saldoSaya['cod_talangan_rider_tunai'] ?? 0);
    $talanganReimburse = (int) ($saldoSaya['modal_talangan_reimburse'] ?? 0);
    $ongTunai = (int) ($saldoSaya['ong'] ?? 0);
    $ongKantorTf = (int) ($saldoSaya['ong_kantor_atau_tf'] ?? 0);
    $hak = (int) ($saldoSaya['hak'] ?? 0);
    $jumlahOrder = (int) ($saldoSaya['n'] ?? 0);
    $tunaiWajibHitung = $codKantor + $ongTunai;
    $totalHakDanReimburse = $hak + $talanganReimburse;
    $net = (int) ($saldoSaya['net'] ?? ($tunaiWajibHitung - $totalHakDanReimburse));
    $komisiPersen = isset($tarif->komisi) ? (int) $tarif->komisi : 80;
  @endphp

  <div class="card">
    <div class="ohead" style="margin-bottom:8px">
      <div>
        <div class="oid">Rekap Pendapatan & Setoran Rider</div>
        <div class="osub">
          Periode berjalan ({{ $jumlahOrder }} order selesai) · Komisi: {{ $komisiPersen }}% dari ongkir
        </div>
      </div>
    </div>

    <div class="kv">
      <span><b>Pendapatan komisi rider</b></span>
      <span><b>{{ $rp($hak) }}</b></span>
    </div>
    @if($talanganReimburse > 0)
      <div class="kv">
        <span><b>Penggantian modal talangan rider (lunas ke kantor)</b></span>
        <span><b>+{{ $rp($talanganReimburse) }}</b></span>
      </div>
    @endif
    <div class="kv">
      <span><b>Total hak bersih diterima rider</b></span>
      <span><b>{{ $rp($totalHakDanReimburse) }}</b></span>
    </div>

    <hr style="margin:10px 0;border:0;border-top:1px solid var(--line)">

    <div class="kv">
      <span>COD modal kantor dipegang rider (+)</span>
      <span>{{ $rp($codKantor) }}</span>
    </div>
    <div class="kv">
      <span>Ongkir tunai dipegang rider (+)</span>
      <span>{{ $rp($ongTunai) }}</span>
    </div>
    <div class="kv">
      <span>Total uang kantor di tangan rider</span>
      <span>{{ $rp($tunaiWajibHitung) }}</span>
    </div>
    <div class="kv">
      <span>Dipotong total hak rider (−)</span>
      <span>−{{ $rp($totalHakDanReimburse) }}</span>
    </div>

    <div class="kv" style="margin-top:8px;padding-top:8px;border-top:1px solid var(--line)">
      <span><b>{{ $net >= 0 ? 'Harus disetor ke kantor' : 'Kantor bayar ke rider' }}</b></span>
      <span><b>{{ $rp(abs($net)) }}</b></span>
    </div>

    @if($codTalanganTunai > 0 || $ongKantorTf > 0)
      <div style="margin-top:8px;padding-top:8px;border-top:1px dashed var(--line)">
        @if($codTalanganTunai > 0)
          <div class="kv">
            <span class="osub">COD / belanja talangan pribadi (kembali tunai ke rider)</span>
            <span class="osub">{{ $rp($codTalanganTunai) }}</span>
          </div>
        @endif
        @if($ongKantorTf > 0)
          <div class="kv">
            <span class="osub">Ongkir ke kantor / Transfer / QRIS (info)</span>
            <span class="osub">{{ $rp($ongKantorTf) }}</span>
          </div>
        @endif
      </div>
    @endif

    <p class="hint" style="margin-top:8px">
      <b>Cara baca:</b><br>
      1. <b>COD / belanja modal pribadi rider</b> yang dibayar tunai oleh pelanggan langsung kembali ke kantong rider dan tidak dihitung sebagai setoran kantor.<br>
      2. Jika order <b>modal pribadi rider</b> dibayar pelanggan langsung ke kantor (Transfer/QRIS/Loket), kantor mengganti modal tersebut ke rider.<br>
      3. <b>Perhitungan akhir:</b> (COD modal kantor + Ongkir tunai) − (Komisi rider + Penggantian modal pribadi).
    </p>
  </div>
@else
  <div class="card empty">
    <h3>Profil rider belum tersedia</h3>
    <p class="osub">Data saldo atau profil rider belum dapat ditampilkan.</p>
  </div>
@endif