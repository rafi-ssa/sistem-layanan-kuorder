<div class="card">
  <form method="POST" action="{{ route('tarif.update') }}">
    @csrf
    @method('PUT')
    <div class="grid2">
      <div><label>Reguler dasar (Rp)</label><input name="jr_base" type="number" step="500" value="{{ $tarif->jr_base ?? 10000 }}"></div>
      <div><label>Reguler dasar s/d (km)</label><input name="jr_base_km" type="number" min="1" value="{{ $tarif->jr_base_km ?? 5 }}"></div>
    </div>
    <div class="grid2">
      <div><label>Reguler menengah /km (Rp)</label><input name="jr_mid" type="number" step="500" value="{{ $tarif->jr_mid ?? 1000 }}"></div>
      <div><label>Batas km menengah</label><input name="jr_mid_km" type="number" min="1" value="{{ $tarif->jr_mid_km ?? 10 }}"></div>
    </div>
    <div class="grid2">
      <div><label>Reguler jauh /km (Rp)</label><input name="jr_far" type="number" step="500" value="{{ $tarif->jr_far ?? 500 }}"></div>
      <div><label>Express dasar (Rp)</label><input name="je_base" type="number" step="500" value="{{ $tarif->je_base ?? 10000 }}"></div>
    </div>
    <div class="grid2">
      <div><label>Express dasar s/d (km)</label><input name="je_base_km" type="number" min="1" value="{{ $tarif->je_base_km ?? 2 }}"></div>
      <div><label>Express /km setelahnya (Rp)</label><input name="je_per" type="number" step="500" value="{{ $tarif->je_per ?? 2500 }}"></div>
    </div>
    <div class="grid2">
      <div><label>Gratis berat s/d (kg)</label><input name="w_free" type="number" min="0" value="{{ $tarif->w_free ?? 10 }}"></div>
      <div><label>Kelipatan berat (kg)</label><input name="w_step" type="number" min="1" value="{{ $tarif->w_step ?? 5 }}"></div>
    </div>
    <div class="grid2">
      <div><label>Biaya berat awal (Rp)</label><input name="w_fee" type="number" step="500" value="{{ $tarif->w_fee ?? 3000 }}"></div>
      <div><label>Biaya paket berikut (Rp)</label><input name="w_next" type="number" step="500" value="{{ $tarif->w_next ?? 3000 }}"></div>
    </div>
    <div class="grid2">
      <div><label>Gratis item belanja</label><input name="i_free" type="number" min="0" value="{{ $tarif->i_free ?? 5 }}"></div>
      <div><label>Biaya per item lebih (Rp)</label><input name="i_fee" type="number" step="500" value="{{ $tarif->i_fee ?? 500 }}"></div>
    </div>
    <div class="grid2">
      <div><label>Tambahan kue / cake (Rp)</label><input name="kue" type="number" step="500" value="{{ $tarif->kue ?? 5000 }}"></div>
      <div><label>Tambahan kaca / pecah (Rp)</label><input name="kaca" type="number" step="500" value="{{ $tarif->kaca ?? 5000 }}"></div>
    </div>
    <label>Bagi hasil rider (%)</label>
    <input name="komisi" type="number" min="0" max="100" value="{{ $tarif->komisi }}">
    <button class="btn b-pri" style="margin-top:14px">Simpan tarif & kebijakan</button>
  </form>
</div>