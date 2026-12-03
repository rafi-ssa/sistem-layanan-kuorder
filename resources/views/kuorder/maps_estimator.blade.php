<script>
(function () {
  const form = document.getElementById('pesanForm');
  const cfg = document.getElementById('mapsTarifConfig');
  if (!form || !cfg) return;

  const pAreaEl = form.querySelector('[name="pArea"]');
  const rAreaEl = form.querySelector('[name="rArea"]');
  const pAlmtEl = form.querySelector('[name="pAlamat"]');
  const rAlmtEl = form.querySelector('[name="rAlamat"]');
  const jarakEl = form.querySelector('[name="jarak_km"]');
  const titikOnEl = form.querySelector('[name="titik_tambahan"]');
  const titikAlmtEl = form.querySelector('[name="titik_alamat"]');
  const titikKmEl = form.querySelector('[name="titik_km"]');
  const beratEl = form.querySelector('[name="berat_list"]');
  const belanjaEl = form.querySelector('[name="daftar_belanja"]');
  const kueEl = form.querySelector('[name="is_kue"]');
  const kacaEl = form.querySelector('[name="is_kaca"]');
  const btnCalc = document.getElementById('btnHitungMaps');
  const statusEl = document.getElementById('mapsStatus');
  const previewEl = document.getElementById('estOngkirPreview');

  const num = (k, def) => {
    const v = parseInt(cfg.dataset[k] || '', 10);
    return Number.isFinite(v) ? v : def;
  };

  const T = {
    jrBase: num('jrBase', 10000),
    jrBaseKm: num('jrBaseKm', 5),
    jrMid: num('jrMid', 1000),
    jrMidKm: num('jrMidKm', 10),
    jrFar: num('jrFar', 500),
    jeBase: num('jeBase', 10000),
    jeBaseKm: num('jeBaseKm', 2),
    jePer: num('jePer', 2500),
    wFree: num('wFree', 10),
    wStep: num('wStep', 5),
    wFee: num('wFee', 3000),
    wNext: num('wNext', 3000),
    iFree: num('iFree', 5),
    iFee: num('iFee', 500),
    kue: num('kue', 5000),
    kaca: num('kaca', 5000),
  };

  const AREA_FALLBACK_KM = {
    'Banjarbaru|Banjarbaru': 4.5,
    'Martapura|Martapura': 4.5,
    'Banjarmasin|Banjarmasin': 6.0,
    'Banjarbaru|Martapura': 8.0,
    'Martapura|Banjarbaru': 8.0,
    'Banjarbaru|Banjarmasin': 28.0,
    'Banjarmasin|Banjarbaru': 28.0,
    'Martapura|Banjarmasin': 34.0,
    'Banjarmasin|Martapura': 34.0,
  };

  function cleanArea(val) {
    return (val || '').replace(/\s*\(.*\)/, '').trim();
  }

  function fallbackKm(pArea, rArea) {
    const a = cleanArea(pArea);
    const b = cleanArea(rArea);
    return AREA_FALLBACK_KM[`${a}|${b}`] ?? 5.0;
  }

  function tarifJarak(km, isExpress) {
    if (km <= 0) return 0;
    if (isExpress) {
      return km <= T.jeBaseKm ? T.jeBase : T.jeBase + (km - T.jeBaseKm) * T.jePer;
    }
    if (km <= T.jrBaseKm) return T.jrBase;
    if (km <= T.jrMidKm) return T.jrBase + (km - T.jrBaseKm) * T.jrMid;
    return T.jrBase + (T.jrMidKm - T.jrBaseKm) * T.jrMid + (km - T.jrMidKm) * T.jrFar;
  }

  function updatePreview() {
    if (!previewEl || !jarakEl) return;
    const lay = (form.querySelector('[name="layanan"]:checked') || {}).value || 'reguler';
    const isEx = lay === 'express' || lay === 'express_belanja';
    const isBel = lay === 'express_belanja' || lay === 'shop';
    const km = Math.max(0, Math.ceil((parseFloat(jarakEl.value) || 0) - 1e-9));

    let total = tarifJarak(km, isEx);
    const weights = ((beratEl && beratEl.value) || '')
      .split(/[,;\s]+/)
      .map(v => Math.ceil((parseFloat(v) || 0) - 1e-9))
      .filter(w => w > 0);

    const tier = w => w <= T.wFree ? 0 : Math.ceil((w - T.wFree) / T.wStep) * T.wFee;
    const nxt = w => Math.ceil(w / T.wStep) * T.wNext;

    weights.forEach((w, idx) => {
      if (lay === 'reguler') {
        total += idx === 0 ? tier(w) : nxt(w);
      } else if (isEx) {
        const freePair = idx < 2 && weights.length >= 2 && (weights[0] + weights[1]) <= T.wFree;
        if (!freePair) total += tier(w);
      } else {
        total += tier(w);
      }
    });

    if (isBel && belanjaEl) {
      const items = (belanjaEl.value || '')
        .split('\n').map(s => s.trim()).filter(Boolean).length;
      total += Math.max(0, items - T.iFree) * T.iFee;
    }

    if (kueEl && kueEl.checked) total += T.kue;
    if (kacaEl && kacaEl.checked) total += T.kaca;

    previewEl.textContent = 'Rp' + Math.round(total).toLocaleString('id-ID');
  }

  async function fetchWithTimeout(url, ms = 6000) {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), ms);
    try {
      return await fetch(url, { signal: ctrl.signal });
    } finally {
      clearTimeout(timer);
    }
  }

  async function geocode(addr, area) {
    const cleanAddr = (addr || '').split('\n')[0].replace(/km\s*\d+(\.\d+)?/i, '').trim();
    const cleanKota = cleanArea(area);
    const queries = [
      [cleanAddr, cleanKota, 'Kalimantan Selatan', 'Indonesia'].filter(Boolean).join(', '),
      [cleanKota, 'Kalimantan Selatan', 'Indonesia'].filter(Boolean).join(', '),
    ];

    for (const q of queries) {
      try {
        const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=id&q=' + encodeURIComponent(q);
        const res = await fetchWithTimeout(url);
        if (!res.ok) continue;
        const data = await res.json();
        if (Array.isArray(data) && data[0] && data[0].lat && data[0].lon) {
          return { lat: parseFloat(data[0].lat), lon: parseFloat(data[0].lon) };
        }
      } catch (_) {}
    }
    return null;
  }

  async function osrmKm(a, b) {
    const url = `https://router.project-osrm.org/route/v1/driving/${a.lon},${a.lat};${b.lon},${b.lat}?overview=false`;
    const res = await fetchWithTimeout(url);
    if (!res.ok) throw new Error('osrm_http');
    const data = await res.json();
    if (!data.routes || !data.routes[0] || typeof data.routes[0].distance !== 'number') {
      throw new Error('osrm_empty');
    }
    return Math.round((data.routes[0].distance / 1000) * 10) / 10;
  }

  async function hitungMaps() {
    const pAlmt = pAlmtEl ? pAlmtEl.value.trim() : '';
    const rAlmt = rAlmtEl ? rAlmtEl.value.trim() : '';
    if (!pAlmt || !rAlmt) {
      if (statusEl) statusEl.textContent = 'Isi alamat penjemputan dan pengantaran dulu.';
      return;
    }

    if (btnCalc) btnCalc.disabled = true;
    if (statusEl) statusEl.textContent = 'Menghitung jarak rute dari peta...';

    try {
      const A = await geocode(pAlmt, pAreaEl ? pAreaEl.value : '');
      const B = await geocode(rAlmt, rAreaEl ? rAreaEl.value : '');

      if (A && B) {
        const km = await osrmKm(A, B);
        if (jarakEl) jarakEl.value = km;

        if (titikOnEl && titikOnEl.checked && titikAlmtEl && titikAlmtEl.value.trim()) {
          const C = await geocode(titikAlmtEl.value, rAreaEl ? rAreaEl.value : '');
          if (C && titikKmEl) {
            titikKmEl.value = await osrmKm(A, C);
          }
        }

        if (statusEl) {
          statusEl.textContent = `Jarak rute otomatis: ${km} km (akan dicek & dikonfirmasi admin).`;
        }
      } else {
        const est = fallbackKm(pAreaEl ? pAreaEl.value : '', rAreaEl ? rAreaEl.value : '');
        if (jarakEl) jarakEl.value = est;
        if (statusEl) {
          statusEl.textContent = `Alamat spesifik belum ketemu di peta, dipakai estimasi area ${est} km (bisa diubah manual & dicek admin).`;
        }
      }
    } catch (_) {
      const est = fallbackKm(pAreaEl ? pAreaEl.value : '', rAreaEl ? rAreaEl.value : '');
      if (jarakEl) jarakEl.value = est;
      if (statusEl) {
        statusEl.textContent = `Layanan peta sedang lambat/terbatas, diisi estimasi ${est} km (bisa diubah manual & dicek admin).`;
      }
    } finally {
      if (btnCalc) btnCalc.disabled = false;
      updatePreview();
    }
  }

  if (btnCalc) btnCalc.addEventListener('click', hitungMaps);
  form.addEventListener('input', updatePreview);
  form.addEventListener('change', updatePreview);
  updatePreview();
})();
</script>