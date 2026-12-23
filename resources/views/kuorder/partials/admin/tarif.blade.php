<style>
  .tarif-section {
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid var(--line);
  }
  .tarif-section:first-child {
    margin-top: 0;
    padding-top: 0;
    border-top: 0;
  }
  .tarif-heading {
    font-weight: 600;
    font-size: 13px;
    margin-bottom: 8px;
  }
  .tarif-sub {
    font-size: 12px;
    color: var(--muted, #64748b);
    margin-bottom: 8px;
  }
  .tarif-field {
    margin-top: 8px;
  }
  .tarif-submit {
    margin-top: 14px;
  }
  .tarif-err {
    margin-bottom: 12px;
    padding: 10px 12px;
    border-radius: 8px;
    background: #fef2f2;
    color: #b91c1c;
    font-size: 12px;
  }
</style>

<div class="card">
  @if ($errors->any())
    <div class="tarif-err">
      @foreach ($errors->all() as $err)
        <div>• {{ $err }}</div>
      @endforeach
    </div>
  @endif

  <form method="POST" action="{{ route('tarif.update') }}">
    @csrf
    @method('PUT')

    {{-- 1. TARIF JARAK: REGULER & EXPRESS --}}
    <div class="tarif-section">
      <div class="tarif-heading">Tarif Jarak · Reguler &amp; Express</div>
      <div class="tarif-sub">Atur tarif dasar, batas kilometer, dan tarif per kilometer untuk layanan Reguler dan Express.</div>

      <div class="grid2">
        <div>
          <label>Reguler dasar (Rp)</label>
          <input name="jr_base" type="number" step="500" min="0" value="{{ old('jr_base', $tarif->jr_base ?? 10000) }}">
        </div>
        <div>
          <label>Reguler dasar s/d (km)</label>
          <input name="jr_base_km" type="number" min="1" value="{{ old('jr_base_km', $tarif->jr_base_km ?? 5) }}">
        </div>
      </div>

      <div class="grid2 tarif-field">
        <div>
          <label>Reguler menengah /km (Rp)</label>
          <input name="jr_mid" type="number" step="500" min="0" value="{{ old('jr_mid', $tarif->jr_mid ?? 1000) }}">
        </div>
        <div>
          <label>Batas km menengah</label>
          <input name="jr_mid_km" type="number" min="1" value="{{ old('jr_mid_km', $tarif->jr_mid_km ?? 10) }}">
        </div>
      </div>

      <div class="tarif-field">
        <label>Reguler jauh /km (Rp)</label>
        <input name="jr_far" type="number" step="500" min="0" value="{{ old('jr_far', $tarif->jr_far ?? 500) }}">
      </div>

      <div class="grid2 tarif-field">
        <div>
          <label>Express dasar (Rp)</label>
          <input name="je_base" type="number" step="500" min="0" value="{{ old('je_base', $tarif->je_base ?? 10000) }}">
        </div>
        <div>
          <label>Express dasar s/d (km)</label>
          <input name="je_base_km" type="number" min="1" value="{{ old('je_base_km', $tarif->je_base_km ?? 2) }}">
        </div>
      </div>

      <div class="tarif-field">
        <label>Express /km setelahnya (Rp)</label>
        <input name="je_per" type="number" step="500" min="0" value="{{ old('je_per', $tarif->je_per ?? 2500) }}">
      </div>
    </div>

    {{-- 2. BIAYA BERAT & TAMBAHAN PAKET --}}
    <div class="tarif-section">
      <div class="tarif-heading">Biaya Berat &amp; Tambahan Paket</div>
      <div class="tarif-sub">Batas berat gratis, kelipatan biaya berat, serta biaya tambahan paket lanjutan.</div>

      <div class="grid2">
        <div>
          <label>Gratis berat s/d (kg)</label>
          <input name="w_free" type="number" min="0" value="{{ old('w_free', $tarif->w_free ?? 10) }}">
        </div>
        <div>
          <label>Kelipatan berat (kg)</label>
          <input name="w_step" type="number" min="1" value="{{ old('w_step', $tarif->w_step ?? 5) }}">
        </div>
      </div>

      <div class="grid2 tarif-field">
        <div>
          <label>Biaya berat awal (Rp)</label>
          <input name="w_fee" type="number" step="500" min="0" value="{{ old('w_fee', $tarif->w_fee ?? 3000) }}">
        </div>
        <div>
          <label>Biaya paket berikut (Rp)</label>
          <input name="w_next" type="number" step="500" min="0" value="{{ old('w_next', $tarif->w_next ?? 3000) }}">
        </div>
      </div>
    </div>

    {{-- 3. BIAYA ITEM BELANJA & TITIK TAMBAHAN --}}
    <div class="tarif-section">
      <div class="tarif-heading">Biaya Item Belanja &amp; Titik Tambahan</div>
      <div class="tarif-sub">Batas item belanja gratis dan biaya tambahan per layanan / titik lanjutan.</div>

      <div class="grid2">
        <div>
          <label>Gratis item belanja</label>
          <input name="i_free" type="number" min="0" value="{{ old('i_free', $tarif->i_free ?? 5) }}">
        </div>
        <div>
          <label>Biaya per item lebih (Rp)</label>
          <input name="i_fee" type="number" step="500" min="0" value="{{ old('i_fee', $tarif->i_fee ?? 500) }}">
        </div>
      </div>

      <div class="grid2 tarif-field">
        <div>
          <label>Titik tambahan Reguler (Rp)</label>
          <input name="rg_pk_fee" type="number" step="500" min="0" value="{{ old('rg_pk_fee', $tarif->rg_pk_fee ?? 3000) }}">
        </div>
        <div>
          <label>Titik tambahan Shopping (Rp)</label>
          <input name="sh_tt_fee" type="number" step="500" min="0" value="{{ old('sh_tt_fee', $tarif->sh_tt_fee ?? 5000) }}">
        </div>
      </div>

      <div class="grid2 tarif-field">
        <div>
          <label>Biaya titik tambahan Express (Rp)</label>
          <input name="ex_titik" type="number" step="500" min="0" value="{{ old('ex_titik', $tarif->ex_titik ?? 8000) }}">
        </div>
        <div>
          <label>Jarak titik tambahan /km (Rp)</label>
          <input name="rg_pk_per" type="number" step="500" min="0" value="{{ old('rg_pk_per', $tarif->rg_pk_per ?? 500) }}">
        </div>
      </div>
    </div>

    {{-- 4. PENANGANAN KHUSUS & BAGI HASIL RIDER --}}
    <div class="tarif-section">
      <div class="tarif-heading">Penanganan Khusus &amp; Komisi Rider</div>
      <div class="tarif-sub">Biaya kue &amp; kaca dinonaktifkan sementara (0). Atur persentase komisi rider.</div>

      <div class="grid2">
        <div>
          <label>Tambahan kue / cake (Rp)</label>
          <input name="kue" type="number" min="0" value="0" readonly>
        </div>
        <div>
          <label>Tambahan kaca / pecah (Rp)</label>
          <input name="kaca" type="number" min="0" value="0" readonly>
        </div>
      </div>

      <div class="tarif-field">
        <label>Bagi hasil rider (%)</label>
        <input name="komisi" type="number" min="0" max="100" value="{{ old('komisi', $tarif->komisi ?? 80) }}">
      </div>
    </div>

    <button type="submit" class="btn b-pri tarif-submit">Simpan tarif &amp; kebijakan</button>
  </form>
</div>