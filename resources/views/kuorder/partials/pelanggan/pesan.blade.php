<div class="notice">
    Reguler & Shopping mulai {{ $rp($tarif->jr_base ?? 10000) }} (s/d {{ $tarif->jr_base_km ?? 5 }} km) · Express & Express Shopping mulai {{ $rp($tarif->je_base ?? 10000) }} (s/d {{ $tarif->je_base_km ?? 2 }} km) · Gratis beban s/d {{ $tarif->w_free ?? 10 }} kg. Tarif akhir dicek & dikonfirmasi admin.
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
    data-kue="0"
    data-kaca="0"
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
            <p id="multiPointRuleHint" class="hint" style="margin-top:6px;font-weight:600;color:var(--brand-d,#0f766e)"></p>
            <p class="hint">Barang wajib siap maksimal 15 menit setelah rider tiba. Belanja tanpa biaya jasa belanja (maks. {{ $tarif->i_free ?? 5 }} item gratis).</p>
        </fieldset>

        <fieldset class="fs"><legend>2. Alamat dan Rute</legend>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px">
                <label style="margin:0;font-weight:700">Titik pengambilan / toko</label>
                <button type="button" id="btnTambahJemput" class="btn b-ghost b-sm">+ Tambah Titik Jemput</button>
            </div>

            <div id="jemputPointsWrap">
                <div class="jemput-point" data-idx="0" style="border:1px solid var(--line,#e2e8f0);border-radius:10px;padding:10px;margin-bottom:8px">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                        <strong class="point-label">Titik Jemput #1</strong>
                        <button type="button" class="btn b-ghost b-sm btn-hapus-point" style="display:none">Hapus</button>
                    </div>
                    <div class="grid2">
                        <div><label>Kota penjemputan / toko</label><select name="pArea" class="point-area">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select></div>
                        <div><label>Kontak / HP titik jemput (opsional)</label><input name="jemput_points[0][hp]" class="point-hp" placeholder="08xxxxxxxxxx"></div>
                    </div>
                    <input type="hidden" name="jemput_points[0][area]" class="point-area-hidden" value="{{ $areas[0] ?? '' }}">
                    <input type="hidden" name="jemput_points[0][nama]" value="">
                    <label>Alamat penjemputan / toko</label>
                    <textarea name="pAlamat" class="point-alamat" required placeholder="Jalan, nomor, RT/RW, patokan"></textarea>
                    <input type="hidden" name="jemput_points[0][alamat]" class="point-alamat-hidden">
                    <label>Link Google Maps titik jemput (opsional)</label>
                    <input name="pengirim_maps_url" class="point-maps" type="url" placeholder="Tempel link Google Maps atau klik Generate otomatis">
                    <input type="hidden" name="jemput_points[0][maps_url]" class="point-maps-hidden">
                    <input type="hidden" name="pengirim_lat" class="point-lat">
                    <input type="hidden" name="pengirim_lng" class="point-lng">
                    <input type="hidden" name="jemput_points[0][lat]" class="point-lat-hidden">
                    <input type="hidden" name="jemput_points[0][lng]" class="point-lng-hidden">
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;align-items:center">
                        <button type="button" data-gen-maps="pengirim" class="btn b-ghost b-sm">📍 Generate Link Maps</button>
                        <button type="button" data-gps-maps="pengirim" class="btn b-ghost b-sm">🎯 Pakai Lokasi Saya</button>
                        <a id="pMapsPreviewLink" href="#" target="_blank" rel="noopener" style="display:none;font-size:12px;font-weight:700;color:var(--brand-d);text-decoration:none">🗺️ Cek Titik Jemput</a>
                    </div>
                </div>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin:12px 0 6px">
                <label style="margin:0;font-weight:700">Alamat pengantaran</label>
                <button type="button" id="btnTambahTujuan" class="btn b-ghost b-sm">+ Tambah Alamat Tujuan</button>
            </div>

            <div id="tujuanPointsWrap">
                <div class="tujuan-point" data-idx="0" style="border:1px solid var(--line,#e2e8f0);border-radius:10px;padding:10px;margin-bottom:8px">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                        <strong class="point-label">Tujuan #1</strong>
                        <button type="button" class="btn b-ghost b-sm btn-hapus-point" style="display:none">Hapus</button>
                    </div>
                    <div class="grid2">
                        <div><label>Kota tujuan</label><select name="rArea" class="point-area">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select></div>
                        <div><label>Nama & HP penerima titik ini (opsional)</label>
                            <div class="grid2" style="gap:6px">
                                <input name="tujuan_points[0][nama]" placeholder="Nama penerima">
                                <input name="tujuan_points[0][hp]" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="tujuan_points[0][area]" class="point-area-hidden" value="{{ $areas[0] ?? '' }}">
                    <label>Alamat pengantaran</label>
                    <textarea name="rAlamat" class="point-alamat" required placeholder="Jalan, nomor, RT/RW, patokan"></textarea>
                    <input type="hidden" name="tujuan_points[0][alamat]" class="point-alamat-hidden">
                    <label>Link Google Maps titik antar (opsional)</label>
                    <input name="penerima_maps_url" class="point-maps" type="url" placeholder="Tempel link Google Maps atau klik Generate otomatis">
                    <input type="hidden" name="tujuan_points[0][maps_url]" class="point-maps-hidden">
                    <input type="hidden" name="penerima_lat" class="point-lat">
                    <input type="hidden" name="penerima_lng" class="point-lng">
                    <input type="hidden" name="tujuan_points[0][lat]" class="point-lat-hidden">
                    <input type="hidden" name="tujuan_points[0][lng]" class="point-lng-hidden">
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;align-items:center">
                        <button type="button" data-gen-maps="penerima" class="btn b-ghost b-sm">📍 Generate Link Maps</button>
                        <a id="rMapsPreviewLink" href="#" target="_blank" rel="noopener" style="display:none;font-size:12px;font-weight:700;color:var(--brand-d);text-decoration:none">🗺️ Cek Titik Antar</a>
                    </div>
                </div>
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
            <label class="check"><input type="checkbox" name="titik_tambahan" value="1"> Ada titik tambahan (jemput atau belanja), searah rute</label>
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

        <fieldset class="fs"><legend>3. Paket & Cara Bayar</legend>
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
            <input type="hidden" name="is_kue" value="0">
            <input type="hidden" name="is_kaca" value="0">
            <label>Catatan untuk rider</label>
            <textarea name="catatan" placeholder="Jam penjemputan, patokan, dll."></textarea>
        </fieldset>

        <fieldset class="fs"><legend>4. Data Pemesan</legend>
            <div class="grid2">
                <div><label>Nama Pemesan</label><input name="pemesan_nama" value="{{ $user?->name ?? '' }}" required></div>
                <div><label>No. WhatsApp Pemesan</label><input name="pemesan_hp" required placeholder="08xxxxxxxxxx"></div>
            </div>
            <div class="grid2">
                <div><label>Email Pemesan (opsional)</label><input name="pemesan_email" type="email" value="{{ $user?->email ?? '' }}" placeholder="email@contoh.com"></div>
                <div><label>Catatan Pemesan (opsional)</label><input name="pemesan_catatan" placeholder="Instruksi tambahan"></div>
            </div>
            <div class="grid2">
                <div><label>Nama Pengirim</label><input name="pNama" value="{{ $user?->name ?? '' }}" required></div>
                <div><label>No. WhatsApp Pengirim</label><input name="pHp" required placeholder="08xxxxxxxxxx"></div>
            </div>
            <div class="grid2">
                <div><label>Nama Penerima</label><input name="rNama" required></div>
                <div><label>No. HP Penerima</label><input name="rHp" required placeholder="08xxxxxxxxxx"></div>
            </div>
        </fieldset>

        <div class="total">
            <span>Perkiraan ongkir sistem</span>
            <b id="estOngkirPreview">Rp0</b>
        </div>

        <button class="btn b-pri">Kirim pesanan (menunggu konfirmasi admin)</button>
    </form>
</div>

<script>
(() => {
    const form = document.getElementById('pesanForm');
    if (!form) return;

    const areas = @json($areas);
    const areaOptions = areas.map(a => `<option>${String(a).replace(/</g, '<')}</option>`).join('');

    const jemputWrap = document.getElementById('jemputPointsWrap');
    const tujuanWrap = document.getElementById('tujuanPointsWrap');
    const btnTambahJemput = document.getElementById('btnTambahJemput');
    const btnTambahTujuan = document.getElementById('btnTambahTujuan');
    const ruleHint = document.getElementById('multiPointRuleHint');

    const pemesanNama = form.querySelector('[name="pemesan_nama"]');
    const pemesanHp = form.querySelector('[name="pemesan_hp"]');
    const pNama = form.querySelector('[name="pNama"]');
    const pHp = form.querySelector('[name="pHp"]');
    const rNama = form.querySelector('[name="rNama"]');
    const rHp = form.querySelector('[name="rHp"]');

    function getSelectedLayanan() {
        return form.querySelector('input[name="layanan"]:checked')?.value || 'reguler';
    }

    function isShopLayanan(lay) {
        return lay === 'shop' || lay === 'express_belanja';
    }

    function enforceMultiPointRules() {
        const lay = getSelectedLayanan();
        const isShop = isShopLayanan(lay);

        // Jika pindah ke Shopping, potong tujuan jadi 1 & jemput maks 2
        if (isShop) {
            const tRows = [...tujuanWrap.querySelectorAll(':scope > div')];
            while (tRows.length > 1) {
                tRows.pop()?.remove();
            }
            const jRows = [...jemputWrap.querySelectorAll(':scope > div')];
            while (jRows.length > 2) {
                jRows.pop()?.remove();
            }
            reindexPoints(jemputWrap, 'jemput_points', 'Titik Jemput');
            reindexPoints(tujuanWrap, 'tujuan_points', 'Tujuan');
        }

        const jCount = jemputWrap.querySelectorAll(':scope > div').length;
        const tCount = tujuanWrap.querySelectorAll(':scope > div').length;

        if (isShop) {
            if (btnTambahJemput) {
                btnTambahJemput.disabled = jCount >= 2;
                btnTambahJemput.style.display = '';
            }
            if (btnTambahTujuan) {
                btnTambahTujuan.disabled = true;
                btnTambahTujuan.style.display = 'none';
            }
            if (ruleHint) {
                ruleHint.textContent = 'Aturan Shopping: maksimal 2 titik belanja, diantar ke 1 tempat tujuan saja.';
            }
        } else {
            // Reguler / Express: (maks 2 jemput & 1 tujuan) ATAU (1 jemput & banyak tujuan)
            if (btnTambahJemput) {
                btnTambahJemput.style.display = '';
                btnTambahJemput.disabled = (tCount > 1) || (jCount >= 2);
            }
            if (btnTambahTujuan) {
                btnTambahTujuan.style.display = '';
                btnTambahTujuan.disabled = (jCount > 1) || (tCount >= 10);
            }
            if (ruleHint) {
                if (jCount > 1) {
                    ruleHint.textContent = 'Mode 2 titik jemput aktif: tujuan dikunci ke 1 alamat antar.';
                } else if (tCount > 1) {
                    ruleHint.textContent = 'Mode multi-tujuan aktif: titik jemput dikunci ke 1 lokasi.';
                } else {
                    ruleHint.textContent = 'Aturan Reguler: maks. 2 titik jemput ke 1 tujuan, ATAU 1 titik jemput ke banyak tujuan.';
                }
            }
        }
    }

    function syncHiddenFirst(wrap, prefix) {
        const first = wrap.querySelector(':scope > div');
        if (!first) return;
        const areaSel = first.querySelector('.point-area');
        const alamatEl = first.querySelector('.point-alamat');
        const mapsEl = first.querySelector('.point-maps');
        const latEl = first.querySelector('.point-lat');
        const lngEl = first.querySelector('.point-lng');

        const areaH = first.querySelector('.point-area-hidden');
        const alamatH = first.querySelector('.point-alamat-hidden');
        const mapsH = first.querySelector('.point-maps-hidden');
        const latH = first.querySelector('.point-lat-hidden');
        const lngH = first.querySelector('.point-lng-hidden');

        if (areaSel && areaH) areaH.value = areaSel.value;
        if (alamatEl && alamatH) alamatH.value = alamatEl.value;
        if (mapsEl && mapsH) mapsH.value = mapsEl.value;
        if (latEl && latH) latH.value = latEl.value;
        if (lngEl && lngH) lngH.value = lngEl.value;

        if (prefix === 'jemput_points') {
            const hpEl = first.querySelector(`[name="${prefix}[0][hp]"]`);
            if (hpEl && pHp && !pHp.dataset.touched) pHp.value = hpEl.value;
        }

        if (prefix === 'tujuan_points') {
            const namaEl = first.querySelector(`[name="${prefix}[0][nama]"]`);
            const hpEl = first.querySelector(`[name="${prefix}[0][hp]"]`);
            if (namaEl && rNama && !rNama.dataset.touched) rNama.value = namaEl.value;
            if (hpEl && rHp && !rHp.dataset.touched) rHp.value = hpEl.value;
        }
    }

    function reindexPoints(wrap, prefix, label) {
        const rows = [...wrap.querySelectorAll(':scope > div')];
        rows.forEach((row, i) => {
            row.dataset.idx = String(i);
            const lbl = row.querySelector('.point-label');
            if (lbl) lbl.textContent = `${label} #${i + 1}`;
            const del = row.querySelector('.btn-hapus-point');
            if (del) del.style.display = rows.length > 1 ? '' : 'none';

            row.querySelectorAll('input, select, textarea').forEach(el => {
                if (el.name) {
                    el.name = el.name.replace(new RegExp(`^${prefix}\\[\\d+\\]`), `${prefix}[${i}]`);
                }
            });
        });
        syncHiddenFirst(wrap, prefix);
    }

    function makeJemputRow(idx) {
        const div = document.createElement('div');
        div.className = 'jemput-point';
        div.dataset.idx = String(idx);
        div.style.cssText = 'border:1px solid var(--line,#e2e8f0);border-radius:10px;padding:10px;margin-bottom:8px';
        div.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                <strong class="point-label">Titik Jemput #${idx + 1}</strong>
                <button type="button" class="btn b-ghost b-sm btn-hapus-point">Hapus</button>
            </div>
            <div class="grid2">
                <div><label>Kota penjemputan / toko</label><select name="jemput_points[${idx}][area]">${areaOptions}</select></div>
                <div><label>Kontak / HP titik jemput (opsional)</label><input name="jemput_points[${idx}][hp]" placeholder="08xxxxxxxxxx"></div>
            </div>
            <input type="hidden" name="jemput_points[${idx}][nama]" value="">
            <label>Alamat penjemputan / toko</label>
            <textarea name="jemput_points[${idx}][alamat]" required placeholder="Jalan, nomor, RT/RW, patokan"></textarea>
            <label>Link Google Maps titik jemput (opsional)</label>
            <input name="jemput_points[${idx}][maps_url]" type="url" placeholder="Tempel link Google Maps">
            <input type="hidden" name="jemput_points[${idx}][lat]">
            <input type="hidden" name="jemput_points[${idx}][lng]">
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;align-items:center">
                <button type="button" class="btn b-ghost b-sm btn-row-gen-maps">📍 Generate Link Maps</button>
            </div>
        `;
        return div;
    }

    function makeTujuanRow(idx) {
        const div = document.createElement('div');
        div.className = 'tujuan-point';
        div.dataset.idx = String(idx);
        div.style.cssText = 'border:1px solid var(--line,#e2e8f0);border-radius:10px;padding:10px;margin-bottom:8px';
        div.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                <strong class="point-label">Tujuan #${idx + 1}</strong>
                <button type="button" class="btn b-ghost b-sm btn-hapus-point">Hapus</button>
            </div>
            <div class="grid2">
                <div><label>Kota tujuan</label><select name="tujuan_points[${idx}][area]">${areaOptions}</select></div>
                <div><label>Nama & HP penerima titik ini (opsional)</label>
                    <div class="grid2" style="gap:6px">
                        <input name="tujuan_points[${idx}][nama]" placeholder="Nama penerima">
                        <input name="tujuan_points[${idx}][hp]" placeholder="08xxxxxxxxxx">
                    </div>
                </div>
            </div>
            <label>Alamat pengantaran</label>
            <textarea name="tujuan_points[${idx}][alamat]" required placeholder="Jalan, nomor, RT/RW, patokan"></textarea>
            <label>Link Google Maps titik antar (opsional)</label>
            <input name="tujuan_points[${idx}][maps_url]" type="url" placeholder="Tempel link Google Maps">
            <input type="hidden" name="tujuan_points[${idx}][lat]">
            <input type="hidden" name="tujuan_points[${idx}][lng]">
            <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;align-items:center">
                <button type="button" class="btn b-ghost b-sm btn-row-gen-maps">📍 Generate Link Maps</button>
            </div>
        `;
        return div;
    }

    form.querySelectorAll('input[name="layanan"]').forEach(radio => {
        radio.addEventListener('change', enforceMultiPointRules);
    });

    btnTambahJemput?.addEventListener('click', () => {
        const jCount = jemputWrap.querySelectorAll(':scope > div').length;
        const tCount = tujuanWrap.querySelectorAll(':scope > div').length;
        if (jCount >= 2) return;
        if (!isShopLayanan(getSelectedLayanan()) && tCount > 1) return;

        jemputWrap.appendChild(makeJemputRow(jCount));
        reindexPoints(jemputWrap, 'jemput_points', 'Titik Jemput');
        enforceMultiPointRules();
    });

    btnTambahTujuan?.addEventListener('click', () => {
        if (isShopLayanan(getSelectedLayanan())) return;
        const jCount = jemputWrap.querySelectorAll(':scope > div').length;
        const tCount = tujuanWrap.querySelectorAll(':scope > div').length;
        if (jCount > 1 || tCount >= 10) return;

        tujuanWrap.appendChild(makeTujuanRow(tCount));
        reindexPoints(tujuanWrap, 'tujuan_points', 'Tujuan');
        enforceMultiPointRules();
    });

    [jemputWrap, tujuanWrap].forEach((wrap, isTujuan) => {
        const prefix = isTujuan ? 'tujuan_points' : 'jemput_points';
        const label = isTujuan ? 'Tujuan' : 'Titik Jemput';
        wrap?.addEventListener('click', (e) => {
            const genBtn = e.target.closest('.btn-row-gen-maps');
            if (genBtn) {
                const row = genBtn.closest('[data-idx]');
                const alamat = row?.querySelector('textarea')?.value?.trim() || '';
                const area = row?.querySelector('select')?.value || '';
                const urlInput = row?.querySelector('input[type="url"]');
                if (urlInput && (alamat || area)) {
                    urlInput.value = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(`${alamat} ${area}`.trim());
                }
                return;
            }

            const btn = e.target.closest('.btn-hapus-point');
            if (!btn) return;
            btn.closest('[data-idx]')?.remove();
            reindexPoints(wrap, prefix, label);
            enforceMultiPointRules();
        });
        wrap?.addEventListener('input', () => syncHiddenFirst(wrap, prefix));
        wrap?.addEventListener('change', () => syncHiddenFirst(wrap, prefix));
    });

    [pNama, pHp, rNama, rHp].forEach(el => {
        el?.addEventListener('input', () => { el.dataset.touched = '1'; });
    });

    pemesanNama?.addEventListener('input', () => {
        if (pNama && !pNama.dataset.touched) pNama.value = pemesanNama.value;
    });
    pemesanHp?.addEventListener('input', () => {
        if (pHp && !pHp.dataset.touched) pHp.value = pemesanHp.value;
    });

    form.addEventListener('submit', () => {
        syncHiddenFirst(jemputWrap, 'jemput_points');
        syncHiddenFirst(tujuanWrap, 'tujuan_points');
        if (pemesanNama && pNama && !pNama.value.trim()) pNama.value = pemesanNama.value;
        if (pemesanHp && pHp && !pHp.dataset.touched && !pHp.value.trim()) pHp.value = pemesanHp.value;
    });

    reindexPoints(jemputWrap, 'jemput_points', 'Titik Jemput');
    reindexPoints(tujuanWrap, 'tujuan_points', 'Tujuan');
    enforceMultiPointRules();
})();
</script>