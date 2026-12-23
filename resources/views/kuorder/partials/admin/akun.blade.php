<div class="sec-t">Menunggu Verifikasi ({{ $pendingUsers->count() }})</div>
@forelse($pendingUsers as $pu)
  @php
    $linkedRider = $pu->role === 'rider' ? $pu->rider : null;
    $docEval = $linkedRider ? $linkedRider->evaluasiDokumen() : null;
    $docStatus = $docEval['status'] ?? null;
  @endphp
  <div class="card">
    <div class="ohead">
      <div>
        <div class="oid">{{ $pu->name }}</div>
        <div class="osub">
          {{ $pu->email }}
          @if(!empty($pu->hp)) · {{ $pu->hp }} @endif
          · Daftar {{ $pu->created_at?->format('d M Y H:i') }}
        </div>
      </div>
      <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
        <span class="pill p-wa">{{ $pu->role === 'rider' ? 'MITRA RIDER' : strtoupper($pu->role) }}</span>
        @if($docStatus === 'ditahan')
          <span class="pill p-bad">DOKUMEN DITAHAN</span>
        @elseif($docStatus === 'peringatan')
          <span class="pill p-wa">H-30 DOKUMEN</span>
        @endif
      </div>
    </div>

    @if($pu->role === 'rider')
      <div style="margin-top:10px;padding:10px 12px;border-radius:10px;background:var(--bg,#fff9f9);border:1px solid var(--line,#e6e8ec);font-size:13px">
        @if($linkedRider)
          <div>
            <b>Kendaraan:</b> {{ $linkedRider->kendaraan ?: '-' }}
            ({{ $linkedRider->plat ?: '-' }}) · <b>Area:</b> {{ $linkedRider->area ?: '-' }}
          </div>
          <div style="margin-top:4px;color:var(--mute,#5c6b77)">
            <b>SIM:</b> {{ $linkedRider->sim_berlaku_sampai?->format('d/m/Y') ?? '-' }} ·
            <b>STNK:</b> {{ $linkedRider->stnk_berlaku_sampai?->format('d/m/Y') ?? '-' }}
          </div>
          @if(!empty($docEval['items']))
            <ul style="margin:6px 0 0 18px;font-size:12.5px">
              @foreach($docEval['items'] as $item)
                <li>{{ $item['pesan'] }}</li>
              @endforeach
            </ul>
          @endif
        @else
          <div style="color:var(--mute,#5c6b77)">Profil Rider belum terhubung ke relasi <code>user_id</code>.</div>
        @endif
      </div>
    @elseif($pu->role === 'seller')
      @if(!empty($pu->usaha_nama) || !empty($pu->seller_tier) || !empty($pu->alamat_toko))
        <div style="margin-top:10px;padding:10px 12px;border-radius:10px;background:var(--bg,#fff9f9);border:1px solid var(--line,#e6e8ec);font-size:13px">
          @if(!empty($pu->usaha_nama))
            <div><b>Usaha:</b> {{ $pu->usaha_nama }}</div>
          @endif
          @if(!empty($pu->seller_tier) || !empty($pu->area))
            <div style="margin-top:3px;color:var(--mute,#5c6b77)">
              @if(!empty($pu->seller_tier)) <b>Tipe:</b> {{ strtoupper($pu->seller_tier) }} @endif
              @if(!empty($pu->area)) · <b>Area:</b> {{ $pu->area }} @endif
            </div>
          @endif
          @if(!empty($pu->alamat_toko))
            <div style="margin-top:3px"><b>Alamat Toko:</b> {{ $pu->alamat_toko }}</div>
          @endif
        </div>
      @endif
    @endif

    <div class="row2" style="margin-top:12px">
      <form method="POST" action="{{ route('admin.users.verify', $pu->id) }}">
        @csrf
        <button type="submit" class="btn b-ok">✓ Verifikasi & Aktifkan</button>
      </form>
      <form method="POST" action="{{ route('admin.users.reject', $pu->id) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn b-bad">✕ Tolak</button>
      </form>
    </div>
  </div>
@empty
  <div class="card empty"><h3>Tidak ada akun baru</h3></div>
@endforelse

<div class="sec-t">Akun Terverifikasi ({{ $verifiedUsers->count() }})</div>
<div class="card">
  @foreach($verifiedUsers as $vu)
    @php
      $vRider = $vu->role === 'rider' ? $vu->rider : null;
      $vMeta = $vu->role === 'rider'
        ? ($vRider ? ($vRider->kendaraan . ' · ' . $vRider->plat . ' · ' . $vRider->area) : $vu->email)
        : ($vu->usaha_nama ? ($vu->usaha_nama . ' · ' . $vu->email) : $vu->email);
    @endphp
    <div class="li">
      <div><div class="t">{{ $vu->name }}</div><div class="s">{{ $vMeta }}</div></div>
      <span class="pill s-selesai">{{ $vu->role === 'rider' ? 'MITRA RIDER' : strtoupper($vu->role) }}</span>
    </div>
  @endforeach
</div>