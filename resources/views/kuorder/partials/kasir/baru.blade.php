<div class="card">
    <form id="kasirBaruForm" method="POST" action="{{ route('orders.store') }}">
        @csrf
        <input type="hidden" name="sumber" value="kasir">

        <div class="grid2">
            <div>
                <label>Layanan</label>
                <select name="layanan" id="kasirLayanan">
                    @foreach($layananList as $lk => $linfo)
                        <option value="{{ $lk }}">{{ $linfo['nama'] }}</option>
                    @endforeach
                </select>
            </div>
            <div><label>Nama Pemesan (opsional)</label><input name="pemesan_nama" placeholder="Kosongkan untuk samakan dengan pengirim"></div>
        </div>
        <p id="kasirRuleHint" class="hint" style="margin-top:4px;font-weight:600;color:var(--brand-d,#0f766e)"></p>

        <div class="grid2">
            <div><label>No. HP / WA Pemesan (opsional)</label><input name="pemesan_hp" placeholder="08xxxxxxxxxx"></div>
            <div><label>Email Pemesan (opsional)</label><input name="pemesan_email" type="email" placeholder="email@contoh.com"></div>
        </div>
        <div class="grid2">
            <div><label>Catatan Pemesan (opsional)</label><input name="pemesan_catatan" placeholder="Instruksi tambahan"></div>
            <div><label>Nama Pengirim</label><input name="pNama" required></div>
        </div>

        <div class="grid2">
            <div><label>No. HP Pengirim</label><input name="pHp" required></div>
            <div><label>Nama Penerima</label><input name="rNama" required></div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin:10px 0 6px">
            <label style="margin:0;font-weight:700">Titik Jemput</label>
            <button type="button" id="kasirTambahJemput" class="btn b-ghost b-sm">+ Tambah Titik Jemput</button>
        </div>
        <div id="kasirJemputWrap">
            <div class="kasir-jemput-point" data-idx="0" style="border:1px solid var(--line,#e2e8f0);border-radius:10px;padding:10px;margin-bottom:8px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                    <strong class="point-label">Jemput #1</strong>
                    <button type="button" class="btn b-ghost b-sm btn-hapus-point" style="display:none">Hapus</button>
                </div>
                <div class="grid2">
                    <div><label>Area Jemput</label><select name="pArea" class="point-area">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select></div>
                    <div><label>Kontak / HP titik jemput (opsional)</label><input name="jemput_points[0][hp]" placeholder="08xxxxxxxxxx"></div>
                </div>
                <input type="hidden" name="jemput_points[0][area]" class="point-area-hidden" value="{{ $areas[0] ?? '' }}">
                <input type="hidden" name="jemput_points[0][nama]" value="">
                <label>Alamat Jemput</label>
                <textarea name="pAlamat" class="point-alamat" required></textarea>
                <input type="hidden" name="jemput_points[0][alamat]" class="point-alamat-hidden">
                <label>Link Google Maps Jemput (opsional, otomatis jika kosong)</label>
                <input name="pengirim_maps_url" class="point-maps" type="url" placeholder="https://maps.app.goo.gl/... atau kosongkan untuk generate otomatis">
                <input type="hidden" name="jemput_points[0][maps_url]" class="point-maps-hidden">
            </div>
        </div>

        <div class="grid2">
            <div><label>No. HP Penerima</label><input name="rHp" required></div>
            <div></div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin:10px 0 6px">
            <label style="margin:0;font-weight:700">Alamat Antar</label>
            <button type="button" id="kasirTambahTujuan" class="btn b-ghost b-sm">+ Tambah Alamat Tujuan</button>
        </div>
        <div id="kasirTujuanWrap">
            <div class="kasir-tujuan-point" data-idx="0" style="border:1px solid var(--line,#e2e8f0);border-radius:10px;padding:10px;margin-bottom:8px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                    <strong class="point-label">Tujuan #1</strong>
                    <button type="button" class="btn b-ghost b-sm btn-hapus-point" style="display:none">Hapus</button>
                </div>
                <div class="grid2">
                    <div><label>Area Antar</label><select name="rArea" class="point-area">@foreach($areas as $a)<option>{{ $a }}</option>@endforeach</select></div>
                    <div><label>Nama & HP penerima titik ini (opsional)</label>
                        <div class="grid2" style="gap:6px">
                            <input name="tujuan_points[0][nama]" placeholder="Nama penerima">
                            <input name="tujuan_points[0][hp]" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                </div>
                <input type="hidden" name="tujuan_points[0][area]" class="point-area-hidden" value="{{ $areas[0] ?? '' }}">
                <label>Alamat Antar</label>
                <textarea name="rAlamat" class="point-alamat" required></textarea>
                <input type="hidden" name="tujuan_points[0][alamat]" class="point-alamat-hidden">
                <label>Link Google Maps Antar (opsional, otomatis jika kosong)</label>
                <input name="penerima_maps_url" class="point-maps" type="url" placeholder="https://maps.app.goo.gl/... atau kosongkan untuk generate otomatis">
                <input type="hidden" name="tujuan_points[0][maps_url]" class="point-maps-hidden">
            </div>
        </div>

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

<script>
(() => {
    const form = document.getElementById('kasirBaruForm');
    if (!form) return;

    const areas = @json($areas);
    const areaOptions = areas.map(a => `<option>${String(a).replace(/</g, '<')}</option>`).join('');

    const layananEl = document.getElementById('kasirLayanan');
    const ruleHint = document.getElementById('kasirRuleHint');
    const jWrap = document.getElementById('kasirJemputWrap');
    const tWrap = document.getElementById('kasirTujuanWrap');
    const btnAddJ = document.getElementById('kasirTambahJemput');
    const btnAddT = document.getElementById('kasirTambahTujuan');

    const pemesanNama = form.querySelector('[name="pemesan_nama"]');
    const pemesanHp = form.querySelector('[name="pemesan_hp"]');
    const pNama = form.querySelector('[name="pNama"]');
    const pHp = form.querySelector('[name="pHp"]');
    const rNama = form.querySelector('[name="rNama"]');
    const rHp = form.querySelector('[name="rHp"]');

    function isShop() {
        const lay = layananEl?.value || 'reguler';
        return lay === 'shop' || lay === 'express_belanja';
    }

    function syncFirst(wrap, prefix) {
        const first = wrap?.querySelector(':scope > div');
        if (!first) return;
        const areaSel = first.querySelector('.point-area');
        const alamatEl = first.querySelector('.point-alamat');
        const mapsEl = first.querySelector('.point-maps');
        const areaH = first.querySelector('.point-area-hidden');
        const alamatH = first.querySelector('.point-alamat-hidden');
        const mapsH = first.querySelector('.point-maps-hidden');

        if (areaSel && areaH) areaH.value = areaSel.value;
        if (alamatEl && alamatH) alamatH.value = alamatEl.value;
        if (mapsEl && mapsH) mapsH.value = mapsEl.value;

        if (prefix === 'tujuan_points') {
            const namaEl = first.querySelector('[name="tujuan_points[0][nama]"]');
            const hpEl = first.querySelector('[name="tujuan_points[0][hp]"]');
            if (namaEl && rNama && !rNama.dataset.touched) rNama.value = namaEl.value;
            if (hpEl && rHp && !rHp.dataset.touched) rHp.value = hpEl.value;
        }
    }

    function reindex(wrap, prefix, label) {
        if (!wrap) return;
        const rows = [...wrap.querySelectorAll(':scope > div')];
        rows.forEach((row, i) => {
            row.dataset.idx = String(i);
            const lbl = row.querySelector('.point-label');
            if (lbl) lbl.textContent = `${label} #${i + 1}`;
            const del = row.querySelector('.btn-hapus-point');
            if (del) del.style.display = rows.length > 1 ? '' : 'none';
            row.querySelectorAll('input, select, textarea').forEach(el => {
                if (el.name) el.name = el.name.replace(new RegExp(`^${prefix}\\[\\d+\\]`), `${prefix}[${i}]`);
            });
        });
        syncFirst(wrap, prefix);
    }

    function enforceRules() {
        const shop = isShop();
        if (shop) {
            const tRows = [...tWrap.querySelectorAll(':scope > div')];
            while (tRows.length > 1) tRows.pop()?.remove();
            const jRows = [...jWrap.querySelectorAll(':scope > div')];
            while (jRows.length > 2) jRows.pop()?.remove();
            reindex(jWrap, 'jemput_points', 'Jemput');
            reindex(tWrap, 'tujuan_points', 'Tujuan');
        }

        const jCount = jWrap.querySelectorAll(':scope > div').length;
        const tCount = tWrap.querySelectorAll(':scope > div').length;

        if (shop) {
            if (btnAddJ) { btnAddJ.style.display = ''; btnAddJ.disabled = jCount >= 2; }
            if (btnAddT) { btnAddT.style.display = 'none'; btnAddT.disabled = true; }
            if (ruleHint) ruleHint.textContent = 'Shopping: maks. 2 titik belanja, 1 alamat tujuan.';
        } else {
            if (btnAddJ) { btnAddJ.style.display = ''; btnAddJ.disabled = (tCount > 1) || (jCount >= 2); }
            if (btnAddT) { btnAddT.style.display = ''; btnAddT.disabled = (jCount > 1) || (tCount >= 10); }
            if (ruleHint) {
                if (jCount > 1) ruleHint.textContent = 'Mode 2 jemput aktif: tujuan dikunci ke 1 alamat.';
                else if (tCount > 1) ruleHint.textContent = 'Mode multi-tujuan aktif: jemput dikunci ke 1 lokasi.';
                else ruleHint.textContent = 'Reguler: maks. 2 jemput ke 1 tujuan, ATAU 1 jemput ke banyak tujuan.';
            }
        }
    }

    function makeRow(idx, isTujuan) {
        const div = document.createElement('div');
        div.dataset.idx = String(idx);
        div.style.cssText = 'border:1px solid var(--line,#e2e8f0);border-radius:10px;padding:10px;margin-bottom:8px';
        if (isTujuan) {
            div.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                    <strong class="point-label">Tujuan #${idx + 1}</strong>
                    <button type="button" class="btn b-ghost b-sm btn-hapus-point">Hapus</button>
                </div>
                <div class="grid2">
                    <div><label>Area Antar</label><select name="tujuan_points[${idx}][area]">${areaOptions}</select></div>
                    <div><label>Nama & HP penerima titik ini (opsional)</label>
                        <div class="grid2" style="gap:6px">
                            <input name="tujuan_points[${idx}][nama]" placeholder="Nama penerima">
                            <input name="tujuan_points[${idx}][hp]" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                </div>
                <label>Alamat Antar</label>
                <textarea name="tujuan_points[${idx}][alamat]" required></textarea>
                <label>Link Google Maps Antar (opsional)</label>
                <input name="tujuan_points[${idx}][maps_url]" type="url" placeholder="https://maps.app.goo.gl/...">
            `;
        } else {
            div.innerHTML = `
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                    <strong class="point-label">Jemput #${idx + 1}</strong>
                    <button type="button" class="btn b-ghost b-sm btn-hapus-point">Hapus</button>
                </div>
                <div class="grid2">
                    <div><label>Area Jemput</label><select name="jemput_points[${idx}][area]">${areaOptions}</select></div>
                    <div><label>Kontak / HP titik jemput (opsional)</label><input name="jemput_points[${idx}][hp]" placeholder="08xxxxxxxxxx"></div>
                </div>
                <input type="hidden" name="jemput_points[${idx}][nama]" value="">
                <label>Alamat Jemput</label>
                <textarea name="jemput_points[${idx}][alamat]" required></textarea>
                <label>Link Google Maps Jemput (opsional)</label>
                <input name="jemput_points[${idx}][maps_url]" type="url" placeholder="https://maps.app.goo.gl/...">
            `;
        }
        return div;
    }

    layananEl?.addEventListener('change', enforceRules);

    btnAddJ?.addEventListener('click', () => {
        const jCount = jWrap.querySelectorAll(':scope > div').length;
        const tCount = tWrap.querySelectorAll(':scope > div').length;
        if (jCount >= 2 || (!isShop() && tCount > 1)) return;
        jWrap.appendChild(makeRow(jCount, false));
        reindex(jWrap, 'jemput_points', 'Jemput');
        enforceRules();
    });

    btnAddT?.addEventListener('click', () => {
        if (isShop()) return;
        const jCount = jWrap.querySelectorAll(':scope > div').length;
        const tCount = tWrap.querySelectorAll(':scope > div').length;
        if (jCount > 1 || tCount >= 10) return;
        tWrap.appendChild(makeRow(tCount, true));
        reindex(tWrap, 'tujuan_points', 'Tujuan');
        enforceRules();
    });

    [jWrap, tWrap].forEach((wrap, idx) => {
        const prefix = idx === 1 ? 'tujuan_points' : 'jemput_points';
        const label = idx === 1 ? 'Tujuan' : 'Jemput';
        wrap?.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-hapus-point');
            if (!btn) return;
            btn.closest('[data-idx]')?.remove();
            reindex(wrap, prefix, label);
            enforceRules();
        });
        wrap?.addEventListener('input', () => syncFirst(wrap, prefix));
        wrap?.addEventListener('change', () => syncFirst(wrap, prefix));
    });

    [pNama, pHp, rNama, rHp].forEach(el => el?.addEventListener('input', () => { el.dataset.touched = '1'; }));

    pemesanNama?.addEventListener('input', () => {
        if (pNama && !pNama.dataset.touched) pNama.value = pemesanNama.value;
    });
    pemesanHp?.addEventListener('input', () => {
        if (pHp && !pHp.dataset.touched) pHp.value = pemesanHp.value;
    });

    form.addEventListener('submit', () => {
        syncFirst(jWrap, 'jemput_points');
        syncFirst(tWrap, 'tujuan_points');
        if (pemesanNama && pNama && !pNama.value.trim()) pNama.value = pemesanNama.value;
        if (pemesanHp && pHp && !pHp.value.trim()) pHp.value = pemesanHp.value;
    });

    reindex(jWrap, 'jemput_points', 'Jemput');
    reindex(tWrap, 'tujuan_points', 'Tujuan');
    enforceRules();
})();
</script>