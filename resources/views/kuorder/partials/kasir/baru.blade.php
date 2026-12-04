<div class="card">
  <form method="POST" action="{{ route('orders.store') }}">
    @csrf
    <input type="hidden" name="sumber" value="kasir">
    <div class="grid2">
      <div><label>Nama Pengirim</label><input name="pNama" required></div>
      <div><label>No. HP Pengirim</label><input name="pHp" required></div>
    </div>
    <div class="grid2">
      <div><label>Area Jemput</label><select name="pArea">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select></div>
      <div><label>Area Antar</label><select name="rArea">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select></div>
    </div>
    <label>Alamat Jemput</label><textarea name="pAlamat" required></textarea>
    <label>Link Google Maps Jemput (opsional, otomatis jika kosong)</label>
    <input name="pengirim_maps_url" type="url" placeholder="https://maps.app.goo.gl/... atau kosongkan untuk generate otomatis">
    <div class="grid2">
      <div><label>Nama Penerima</label><input name="rNama" required></div>
      <div><label>No. HP Penerima</label><input name="rHp" required></div>
    </div>
    <label>Alamat Antar</label><textarea name="rAlamat" required></textarea>
    <label>Link Google Maps Antar (opsional, otomatis jika kosong)</label>
    <input name="penerima_maps_url" type="url" placeholder="https://maps.app.goo.gl/... atau kosongkan untuk generate otomatis">
    <div class="grid2">
      <div><label>Jarak (km)</label><input name="jarak_km" type="number" step="0.1" min="0" value="0"></div>
      <div><label>Berat (kg)</label><input name="berat_list" value="1"></div>
    </div>
    <div class="grid2">
      <div><label>Ongkir manual (Rp)</label><input name="ongkir" type="number" min="0" step="500"></div>
      <div><label>COD (Rp)</label><input name="cod" type="number" min="0" step="500" value="0"></div>
    </div>
    <div class="grid2">
      <div><label>Status bayar</label><select name="bayar"><option value="lunas">Lunas di kasir</option><option value="tunai_kurir">Tunai ke kurir</option></select></div>
      <div><label>Metode</label><select name="metode">@foreach($metodeList as $m)<option>{{ $m }}</option>@endforeach</select></div>
    </div>
    @if($riders->count())
      <label>Tugaskan ke Rider (opsional)</label>
      <select name="rider_id">
        <option value="">Masuk antrean (Menunggu rider)</option>
        @foreach($riders as $r)
          <option value="{{ $r->id }}">
            {{ $r->nama }} — {{ $r->kendaraan }}{{ $r->plat ? ' (' . $r->plat . ')' : '' }} · {{ $r->area }} ({{ $r->online ? 'Online' : 'Offline' }})
          </option>
        @endforeach
      </select>
    @endif
    <button class="btn b-pri" style="margin-top:14px">Simpan transaksi</button>
  </form>
</div>