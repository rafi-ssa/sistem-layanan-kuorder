<div class="notice">
  Reguler mulai {{ $rp($tarif->jr_base ?? 10000) }} (s/d {{ $tarif->jr_base_km ?? 5 }} km) · Express mulai {{ $rp($tarif->je_base ?? 10000) }} (s/d {{ $tarif->je_base_km ?? 2 }} km) · Gratis beban s/d {{ $tarif->w_free ?? 10 }} kg. Tarif akhir dicek & dikonfirmasi admin.
</div>

<div class="card">
  <form id="pesanForm" method="POST" action="{{ route('orders.store') }}">
    @csrf
    <input type="hidden" name="sumber" value="online">

    <fieldset class="fs"><legend>1. Pilih Layanan</legend>
      @foreach($layananList as $lk => $linfo)
        <label class="check">
          <input type="radio" name="layanan" value="{{ $lk }}" {{ $loop->first ? 'checked' : '' }}>
          <span><b>{{ $linfo['nama'] }}</b> <small style="color:var(--mute);font-weight:400">— {{ $linfo['sub'] }}</small></span>
        </label>
      @endforeach
      <p class="hint">Barang wajib siap maksimal 15 menit setelah rider tiba. Belanja tanpa biaya jasa belanja (maks. 5 item gratis).</p>
    </fieldset>

    <fieldset class="fs"><legend>2. Alamat dan Rute</legend>
      <div class="grid2">
        <div><label>Kota penjemputan / toko</label><select name="pArea">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select></div>
        <div><label>Kota tujuan</label><select name="rArea">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select></div>
      </div>
      <label>Alamat penjemputan / toko</label>
      <textarea name="pAlamat" required placeholder="Jalan, nomor, RT/RW, patokan"></textarea>
      <label>Alamat pengantaran</label>
      <textarea name="rAlamat" required placeholder="Jalan, nomor, RT/RW, patokan"></textarea>

      <button type="button" id="btnHitungMaps" class="btn b-ghost" style="margin-top:10px">🗺️ Hitung Jarak & Ongkir Otomatis dari Peta</button>
      <p id="mapsStatus" class="hint">Isi alamat jemput & antar lalu klik tombol di atas, atau isi km manual bila perlu.</p>

      <div class="grid2">
        <div><label>Jarak perkiraan (km)</label><input name="jarak_km" type="number" step="0.1" min="0" value="0" placeholder="Contoh: 4.5"></div>
        <div><label>Jarak titik tambahan (km)</label><input name="titik_km" type="number" step="0.1" min="0" value="0" placeholder="0"></div>
      </div>
      <label class="check"><input type="checkbox" name="titik_tambahan" value="1"> Ada 1 titik tambahan (jemput atau belanja), searah rute</label>
      <div class="grid2">
        <div><label>Alamat titik tambahan</label><input name="titik_alamat" placeholder="Opsional"></div>
        <div><label>Kontak / toko titik tambahan</label><input name="titik_kontak" placeholder="Opsional"></div>
      </div>
    </fieldset>

    <fieldset class="fs"><legend>3. Data Pengirim dan Penerima</legend>
      <div class="grid2">
        <div><label>Nama Pengirim</label><input name="pNama" value="{{ $user?->name ?? '' }}" required></div>
        <div><label>No. WhatsApp Pengirim</label><input name="pHp" required placeholder="08xxxxxxxxxx"></div>
      </div>
      <div class="grid2">
        <div><label>Nama Penerima</label><input name="rNama" required></div>
        <div><label>No. HP Penerima</label><input name="rHp" required placeholder="08xxxxxxxxxx"></div>
      </div>
    </fieldset>

    <fieldset class="fs"><legend>4. Paket & Cara Bayar</legend>
      <div class="grid2">
        <div><label>Isi paket / jenis barang</label><input name="barang" placeholder="Dokumen, makanan, barang"></div>
        <div><label>Berat tiap paket (kg, pisahkan koma)</label><input name="berat_list" value="1" placeholder="Contoh: 1 atau 5, 3"></div>
      </div>
      <label>Nama toko atau tempat membeli (jika belanja)</label>
      <input name="toko" placeholder="Opsional, isi bila layanan belanja">
      <label>Daftar belanjaan (1 item per baris, bila belanja)</label>
      <textarea name="daftar_belanja" placeholder="2 bungkus nasi kuning"></textarea>
      <div class="grid2">
        <div><label>Perkiraan harga belanja (Rp)</label><input name="estimasi_belanja" type="number" min="0" step="1000" value="0"></div>
        <div><label>Jika barang kosong</label>
          <select name="jika_kosong">
            <option>Hubungi saya dulu</option>
            <option>Ganti dengan yang sejenis</option>
            <option>Lewati barang itu</option>
          </select>
        </div>
      </div>
      <div class="grid2">
        <div><label>COD (Rp)</label><input name="cod" type="number" min="0" step="500" value="0"></div>
        <div><label>Cara bayar</label>
          <select name="metode_bayar">
            @foreach($metodeList as $m)<option>{{ $m }}</option>@endforeach
          </select>
        </div>
      </div>
      <label class="check"><input type="checkbox" name="is_kue" value="1"> Kue atau cake (+{{ $rp($tarif->kue ?? 5000) }})</label>
      <label class="check"><input type="checkbox" name="is_kaca" value="1"> Barang kaca atau mudah pecah (+{{ $rp($tarif->kaca ?? 5000) }})</label>
      <label>Catatan untuk rider</label>
      <textarea name="catatan" placeholder="Jam penjemputan, patokan, dll."></textarea>
    </fieldset>

    <div class="total">
      <span>Perkiraan ongkir sistem</span>
      <b id="estOngkirPreview">Rp0</b>
    </div>

    <button class="btn b-pri">Kirim pesanan (menunggu konfirmasi admin)</button>
  </form>
</div>