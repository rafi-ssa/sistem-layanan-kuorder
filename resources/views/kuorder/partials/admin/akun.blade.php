<div class="sec-t">Menunggu Verifikasi ({{ $pendingUsers->count() }})</div>
@forelse($pendingUsers as $pu)
  <div class="card">
    <div class="ohead">
      <div>
        <div class="oid">{{ $pu->name }}</div>
        <div class="osub">{{ $pu->email }} · Daftar {{ $pu->created_at?->format('d M Y H:i') }}</div>
      </div>
      <span class="pill p-wa">{{ strtoupper($pu->role) }}</span>
    </div>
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
    <div class="li">
      <div><div class="t">{{ $vu->name }}</div><div class="s">{{ $vu->email }}</div></div>
      <span class="pill s-selesai">{{ strtoupper($vu->role) }}</span>
    </div>
  @endforeach
</div>