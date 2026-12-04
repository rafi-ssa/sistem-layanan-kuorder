<div class="notice">
  Reguler mulai {{ $rp($tarif->jr_base ?? 10000) }} (s/d {{ $tarif->jr_base_km ?? 5 }} km) · Express mulai {{ $rp($tarif->je_base ?? 10000) }} (s/d {{ $tarif->je_base_km ?? 2 }} km) · Gratis beban s/d {{ $tarif->w_free ?? 10 }} kg. Tarif akhir dicek & dikonfirmasi admin.
</div>

<div id="mapsTarifConfig"
  data-jr-base="{{ $tarif->jr_base ?? 10000 }}"
  data-jr-base-km="{{ $tarif->jr_base_km ?? 5 }}"
  data-jr-mid="{{ $tarif->jr_mid ?? 1000 }}"
  data-jr-mid-km="{{ $tarif->jr_mid_km ?? 10 }}"
  data-jr-far="{{ $tarif->jr_far ?? 500 }}"
  data-je-base="{{ $tarif->je_base ?? 10000 }}"
  data-je-base-km="{{ $tarif->je_base_km ?? 2 }}"
  data-je-per="{{ $tarif->je_per ?? 2500 }}"
  data-w-free="{{ $tarif->w_free ?? 10 }}"
  data-w-step="{{ $tarif->w_step ?? 5 }}"
  data-w-fee="{{ $tarif->w_fee ?? 3000 }}"
  data-w-next="{{ $tarif->w_next ?? 3000 }}"
  data-i-free="{{ $tarif->i_free ?? 5 }}"
  data-i-fee="{{ $tarif->i_fee ?? 500 }}"
  data-ex-titik="{{ $tarif->ex_titik ?? 8000 }}"
  data-rg-pk-fee="{{ $tarif->rg_pk_fee ?? 3000 }}"
  data-rg-pk-km="{{ $tarif->rg_pk_km ?? 3 }}"
  data-rg-pk-per="{{ $tarif->rg_pk_per ?? 500 }}"
  data-rg-pk-antar="{{ $tarif->rg_pk_antar ?? 10000 }}"
  data-sh-tt-fee="{{ $tarif->sh_tt_fee ?? 5000 }}"
  data-sh-tt-km="{{ $tarif->sh_tt_km ?? 3 }}"
  data-sh-tt-per="{{ $tarif->sh_tt_per ?? 500 }}"
  data-sh-tt-antar="{{ $tarif->sh_tt_antar ?? 10000 }}"
  data-antar-km="{{ $tarif->antar_km ?? 20 }}"
  data-kue="{{ $tarif->kue ?? 5000 }}"
  data-kaca="{{ $tarif->kaca ?? 5000 }}"
  data-cek-rute-url="{{ route('maps.cek_rute') }}"
  data-csrf="{{ csrf_token() }}"
  style="display:none"></div>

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
      <label>Link Google Maps titik jemput (opsional)</label>
      <input name="pengirim_maps_url" type="url" placeholder="Tempel link Google Maps atau klik Generate otomatis">
      <input type="hidden" name="pengirim_lat">
      <input type="hidden" name="pengirim_lng">
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;align-items:center">
        <button type="button" data-gen-maps="pengirim" class="btn b-ghost b-sm">📍 Generate Link Maps</button>
        <button type="button" data-gps-maps="pengirim" class="btn b-ghost b-sm">🎯 Pakai Lokasi Saya</button>
        <a id="pMapsPreviewLink" href="#" target="_blank" rel="noopener" style="display:none;font-size:12px;font-weight:700;color:var(--brand-d);text-decoration:none">🗺️ Cek Titik Jemput</a>
      </div>

      <label>Alamat pengantaran</label>
      <textarea name="rAlamat" required placeholder="Jalan, nomor, RT/RW, patokan"></textarea>
      <label>Link Google Maps titik antar (opsional)</label>
      <input name="penerima_maps_url" type="url" placeholder="Tempel link Google Maps atau klik Generate otomatis">
      <input type="hidden" name="penerima_lat">
      <input type="hidden" name="penerima_lng">
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;align-items:center">
        <button type="button" data-gen-maps="penerima" class="btn b-ghost b-sm">📍 Generate Link Maps</button>
        <a id="rMapsPreviewLink" href="#" target="_blank" rel="noopener" style="display:none;font-size:12px;font-weight:700;color:var(--brand-d);text-decoration:none">🗺️ Cek Titik Antar</a>
      </div>

      <div class="row2" style="margin-top:10px">
        <button type="button" id="btnHitungMaps" class="btn b-ghost">🗺️ Cek Titik Maps & Ongkir</button>
        <button type="button" id="btnGenerateAllMaps" class="btn b-ghost">⚡ Generate Semua Link</button>
      </div>
      <p id="mapsStatus" class="hint">Tempel link Google Maps atau isi alamat lalu klik tombol di atas untuk cek titik lokasi & jarak otomatis.</p>
      <div id="mapsRoutePreview" style="margin-top:4px"></div>

      <div class="grid2">
        <div><label>Jarak perkiraan (km)</label><input name="jarak_km" type="number" step="0.1" min="0" value="0" placeholder="Contoh: 4.5"></div>
        <div><label>Jarak titik tambahan (km)</label><input name="titik_km" type="number" step="0.1" min="0" value="0" placeholder="0"></div>
      </div>
      <label class="check"><input type="checkbox" name="titik_tambahan" value="1"> Ada 1 titik tambahan (jemput atau belanja), searah rute</label>
      <div class="grid2">
        <div><label>Alamat titik tambahan</label><input name="titik_alamat" placeholder="Opsional"></div>
        <div><label>Kontak / toko titik tambahan</label><input name="titik_kontak" placeholder="Opsional"></div>
      </div>
      <label>Link Google Maps titik tambahan (opsional)</label>
      <input name="titik_maps_url" type="url" placeholder="Tempel link Google Maps titik tambahan">
      <input type="hidden" name="titik_lat">
      <input type="hidden" name="titik_lng">
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;align-items:center">
        <button type="button" data-gen-maps="titik" class="btn b-ghost b-sm">📍 Generate Link Titik Tambahan</button>
        <a id="tMapsPreviewLink" href="#" target="_blank" rel="noopener" style="display:none;font-size:12px;font-weight:700;color:var(--brand-d);text-decoration:none">🗺️ Cek Titik Tambahan</a>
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