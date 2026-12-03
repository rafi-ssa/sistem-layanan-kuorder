<div class="card">
  <form method="POST" action="{{ route('rider.profile') }}">
    @csrf
    <label>Nama lengkap</label><input name="nama" value="{{ $riderMe->nama ?? $user->name }}" required>
    <label>No. HP / WA</label><input name="hp" value="{{ $riderMe->hp ?? '' }}" required>
    <div class="grid2">
      <div><label>Kendaraan</label><select name="kendaraan"><option {{ ($riderMe->kendaraan ?? '') === 'Motor' ? 'selected' : '' }}>Motor</option><option {{ ($riderMe->kendaraan ?? '') === 'Mobil' ? 'selected' : '' }}>Mobil</option></select></div>
      <div><label>Plat nomor</label><input name="plat" value="{{ $riderMe->plat ?? '' }}"></div>
    </div>
    <label>Area utama</label>
    <select name="area">@foreach($areas as $a)<option {{ ($riderMe->area ?? '') === $a ? 'selected' : '' }}>{{ $a }}</option>@endforeach</select>
    <button class="btn b-pri" style="margin-top:14px">Simpan profil</button>
  </form>
</div>