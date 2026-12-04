<script>
(function () {
  const form = document.getElementById('pesanForm');
  const cfg = document.getElementById('mapsTarifConfig');
  if (!form || !cfg) return;

  const pAreaEl = form.querySelector('[name="pArea"]');
  const rAreaEl = form.querySelector('[name="rArea"]');
  const pAlmtEl = form.querySelector('[name="pAlamat"]');
  const rAlmtEl = form.querySelector('[name="rAlamat"]');
  const pUrlEl = form.querySelector('[name="pengirim_maps_url"]');
  const rUrlEl = form.querySelector('[name="penerima_maps_url"]');
  const pLatEl = form.querySelector('[name="pengirim_lat"]');
  const pLngEl = form.querySelector('[name="pengirim_lng"]');
  const rLatEl = form.querySelector('[name="penerima_lat"]');
  const rLngEl = form.querySelector('[name="penerima_lng"]');

  const jarakEl = form.querySelector('[name="jarak_km"]');
  const titikOnEl = form.querySelector('[name="titik_tambahan"]');
  const titikAlmtEl = form.querySelector('[name="titik_alamat"]');
  const titikUrlEl = form.querySelector('[name="titik_maps_url"]');
  const titikLatEl = form.querySelector('[name="titik_lat"]');
  const titikLngEl = form.querySelector('[name="titik_lng"]');
  const titikKmEl = form.querySelector('[name="titik_km"]');

  const beratEl = form.querySelector('[name="berat_list"]');
  const belanjaEl = form.querySelector('[name="daftar_belanja"]');
  const kueEl = form.querySelector('[name="is_kue"]');
  const kacaEl = form.querySelector('[name="is_kaca"]');

  const btnCalc = document.getElementById('btnHitungMaps');
  const btnGenAll = document.getElementById('btnGenerateAllMaps');
  const statusEl = document.getElementById('mapsStatus');
  const previewEl = document.getElementById('estOngkirPreview');
  const routePreviewEl = document.getElementById('mapsRoutePreview');

  const pLinkEl = document.getElementById('pMapsPreviewLink');
  const rLinkEl = document.getElementById('rMapsPreviewLink');
  const tLinkEl = document.getElementById('tMapsPreviewLink');

  const cekRuteUrl = cfg.dataset.cekRuteUrl || '';
  const csrfToken = cfg.dataset.csrf || '';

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

  function buildSearchUrl(alamat, area, lat, lng) {
    if (typeof lat === 'number' && typeof lng === 'number' && Number.isFinite(lat) && Number.isFinite(lng)) {
      return `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;
    }
    const parts = [
      (alamat || '').trim(),
      cleanArea(area),
      'Kalimantan Selatan',
      'Indonesia',
    ].filter(Boolean);
    return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(parts.join(', '));
  }

  function setPreviewLink(linkEl, url) {
    if (!linkEl) return;
    if (url && url.trim() !== '') {
      linkEl.href = url.trim();
      linkEl.style.display = 'inline-flex';
    } else {
      linkEl.style.display = 'none';
    }
  }

  function syncPreviewLinks() {
    setPreviewLink(pLinkEl, pUrlEl ? pUrlEl.value : '');
    setPreviewLink(rLinkEl, rUrlEl ? rUrlEl.value : '');
    setPreviewLink(tLinkEl, titikUrlEl ? titikUrlEl.value : '');
  }

  function haversineKm(a, b) {
    const R = 6371;
    const dLat = ((b.lat - a.lat) * Math.PI) / 180;
    const dLon = ((b.lon - a.lon) * Math.PI) / 180;
    const s1 = Math.sin(dLat / 2);
    const s2 = Math.sin(dLon / 2);
    const h = s1 * s1 + Math.cos((a.lat * Math.PI) / 180) * Math.cos((b.lat * Math.PI) / 180) * s2 * s2;
    return 2 * R * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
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
    const cleanAddr = (addr || '').split('\n')[0].replace(/\bkm\s*\d+(\.\d+)?\b/i, '').trim();
    const cleanKota = cleanArea(area);
    if (!cleanAddr) return null;

    const q = [cleanAddr, cleanKota, 'Kalimantan Selatan', 'Indonesia'].filter(Boolean).join(', ');
    try {
      const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=id&q=' + encodeURIComponent(q);
      const res = await fetchWithTimeout(url);
      if (!res.ok) return null;
      const data = await res.json();
      if (Array.isArray(data) && data[0] && data[0].lat && data[0].lon) {
        return { lat: parseFloat(data[0].lat), lon: parseFloat(data[0].lon) };
      }
    } catch (_) {}

    return null;
  }

  async function osrmKm(a, b, pArea, rArea, sameAddress) {
    if (!sameAddress && haversineKm(a, b) < 0.2) {
      return fallbackKm(pArea, rArea);
    }

    const url = `https://router.project-osrm.org/route/v1/driving/${a.lon},${a.lat};${b.lon},${b.lat}?overview=false`;
    const res = await fetchWithTimeout(url);
    if (!res.ok) throw new Error('osrm_http');
    const data = await res.json();
    if (!data.routes || !data.routes[0] || typeof data.routes[0].distance !== 'number') {
      throw new Error('osrm_empty');
    }

    const km = Math.round((data.routes[0].distance / 1000) * 10) / 10;
    if (km <= 0 && !sameAddress) {
      return fallbackKm(pArea, rArea);
    }
    return km;
  }

  function generateSingleField(target) {
    if (target === 'pengirim') {
      const addr = pAlmtEl ? pAlmtEl.value : '';
      const area = pAreaEl ? pAreaEl.value : '';
      if (!addr.trim()) {
        if (statusEl) statusEl.textContent = 'Isi alamat penjemputan dulu sebelum generate link.';
        return;
      }
      const lat = parseFloat(pLatEl && pLatEl.value);
      const lng = parseFloat(pLngEl && pLngEl.value);
      if (pUrlEl) pUrlEl.value = buildSearchUrl(addr, area, lat, lng);
    } else if (target === 'penerima') {
      const addr = rAlmtEl ? rAlmtEl.value : '';
      const area = rAreaEl ? rAreaEl.value : '';
      if (!addr.trim()) {
        if (statusEl) statusEl.textContent = 'Isi alamat pengantaran dulu sebelum generate link.';
        return;
      }
      const lat = parseFloat(rLatEl && rLatEl.value);
      const lng = parseFloat(rLngEl && rLngEl.value);
      if (rUrlEl) rUrlEl.value = buildSearchUrl(addr, area, lat, lng);
    } else if (target === 'titik') {
      const addr = titikAlmtEl ? titikAlmtEl.value : '';
      const area = rAreaEl ? rAreaEl.value : '';
      if (!addr.trim()) {
        if (statusEl) statusEl.textContent = 'Isi alamat titik tambahan dulu sebelum generate link.';
        return;
      }
      const lat = parseFloat(titikLatEl && titikLatEl.value);
      const lng = parseFloat(titikLngEl && titikLngEl.value);
      if (titikUrlEl) titikUrlEl.value = buildSearchUrl(addr, area, lat, lng);
    }
    syncPreviewLinks();
  }

  async function hitungMaps(forceGenLinks = false) {
    const pAlmt = pAlmtEl ? pAlmtEl.value.trim() : '';
    const rAlmt = rAlmtEl ? rAlmtEl.value.trim() : '';
    const pArea = pAreaEl ? pAreaEl.value : '';
    const rArea = rAreaEl ? rAreaEl.value : '';

    if (!pAlmt || !rAlmt) {
      if (statusEl) statusEl.textContent = 'Isi alamat penjemputan dan pengantaran dulu.';
      return;
    }

    if (btnCalc) btnCalc.disabled = true;
    if (btnGenAll) btnGenAll.disabled = true;
    if (statusEl) statusEl.textContent = 'Menghitung jarak rute dari peta...';

    try {
      if (forceGenLinks) {
        if (pUrlEl) pUrlEl.value = buildSearchUrl(pAlmt, pArea);
        if (rUrlEl) rUrlEl.value = buildSearchUrl(rAlmt, rArea);
        if (titikAlmtEl && titikAlmtEl.value.trim() && titikUrlEl) {
          titikUrlEl.value = buildSearchUrl(titikAlmtEl.value, rArea);
        }
        syncPreviewLinks();
      }

      if (cekRuteUrl) {
        const res = await fetch(cekRuteUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
          body: JSON.stringify({
            pAlamat: pAlmt,
            pArea,
            pMapsUrl: pUrlEl ? pUrlEl.value : '',
            rAlamat: rAlmt,
            rArea,
            rMapsUrl: rUrlEl ? rUrlEl.value : '',
            titikTambahan: !!(titikOnEl && titikOnEl.checked),
            titikAlamat: titikAlmtEl ? titikAlmtEl.value : '',
            titikMapsUrl: titikUrlEl ? titikUrlEl.value : '',
            layanan: (form.querySelector('[name="layanan"]:checked') || {}).value || 'reguler',
            berat_list: beratEl ? beratEl.value : '1',
            daftar_belanja: belanjaEl ? belanjaEl.value : '',
            is_kue: !!(kueEl && kueEl.checked),
            is_kaca: !!(kacaEl && kacaEl.checked),
            forceGenerate: !!forceGenLinks,
          }),
        });

        if (res.ok) {
          const data = await res.json();
          if (data.pengirim) {
            if (pLatEl) pLatEl.value = data.pengirim.lat ?? '';
            if (pLngEl) pLngEl.value = data.pengirim.lng ?? '';
            if (forceGenLinks && pUrlEl && data.pengirim.maps_url) pUrlEl.value = data.pengirim.maps_url;
          }
          if (data.penerima) {
            if (rLatEl) rLatEl.value = data.penerima.lat ?? '';
            if (rLngEl) rLngEl.value = data.penerima.lng ?? '';
            if (forceGenLinks && rUrlEl && data.penerima.maps_url) rUrlEl.value = data.penerima.maps_url;
          }
          if (data.titik) {
            if (titikLatEl) titikLatEl.value = data.titik.lat ?? '';
            if (titikLngEl) titikLngEl.value = data.titik.lng ?? '';
            if (forceGenLinks && titikUrlEl && data.titik.maps_url) titikUrlEl.value = data.titik.maps_url;
          }
          if (typeof data.jarak_km === 'number' && jarakEl) {
            jarakEl.value = data.jarak_km;
          }
          if (typeof data.titik_km === 'number' && titikKmEl && titikOnEl && titikOnEl.checked) {
            titikKmEl.value = data.titik_km;
          }
          if (routePreviewEl && data.directions_url) {
            routePreviewEl.innerHTML = `<a href="${data.directions_url}" target="_blank" rel="noopener" style="font-size:12.5px;font-weight:700;color:var(--brand-d);text-decoration:none">🧭 Cek Rute Terdeteksi di Google Maps</a>`;
          }
          syncPreviewLinks();
          if (statusEl) {
            statusEl.textContent = `Jarak rute otomatis: ${data.jarak_km} km (${data.method}) — akan dicek & dikonfirmasi admin.`;
          }
          return;
        }
      }

      const sameAddress = pAlmt.toLowerCase() === rAlmt.toLowerCase() && cleanArea(pArea) === cleanArea(rArea);
      const A = await geocode(pAlmt, pArea);
      const B = await geocode(rAlmt, rArea);

      if (A && B) {
        if (pLatEl) pLatEl.value = A.lat;
        if (pLngEl) pLngEl.value = A.lon;
        if (rLatEl) rLatEl.value = B.lat;
        if (rLngEl) rLngEl.value = B.lon;

        const km = await osrmKm(A, B, pArea, rArea, sameAddress);
        if (jarakEl) jarakEl.value = km;

        if (titikOnEl && titikOnEl.checked && titikAlmtEl && titikAlmtEl.value.trim()) {
          const C = await geocode(titikAlmtEl.value, rArea);
          if (C) {
            if (titikLatEl) titikLatEl.value = C.lat;
            if (titikLngEl) titikLngEl.value = C.lon;
            if (titikKmEl) titikKmEl.value = await osrmKm(A, C, pArea, rArea, false);
          }
        }

        if (statusEl) {
          statusEl.textContent = `Jarak rute otomatis: ${km} km (akan dicek & dikonfirmasi admin).`;
        }
      } else {
        const est = fallbackKm(pArea, rArea);
        if (jarakEl) jarakEl.value = est;
        if (statusEl) {
          statusEl.textContent = `Alamat spesifik belum ketemu di peta, dipakai estimasi area ${est} km (bisa diubah manual & dicek admin).`;
        }
      }
    } catch (_) {
      const est = fallbackKm(pArea, rArea);
      if (jarakEl) jarakEl.value = est;
      if (statusEl) {
        statusEl.textContent = `Layanan peta sedang lambat/terbatas, diisi estimasi ${est} km (bisa diubah manual & dicek admin).`;
      }
    } finally {
      if (btnCalc) btnCalc.disabled = false;
      if (btnGenAll) btnGenAll.disabled = false;
      syncPreviewLinks();
      updatePreview();
    }
  }

  form.querySelectorAll('[data-gen-maps]').forEach(btn => {
    btn.addEventListener('click', () => generateSingleField(btn.dataset.genMaps));
  });

  if (btnGenAll) {
    btnGenAll.addEventListener('click', () => hitungMaps(true));
  }
  if (btnCalc) {
    btnCalc.addEventListener('click', () => hitungMaps(false));
  }
  if (pUrlEl) pUrlEl.addEventListener('input', syncPreviewLinks);
  if (rUrlEl) rUrlEl.addEventListener('input', syncPreviewLinks);
  if (titikUrlEl) titikUrlEl.addEventListener('input', syncPreviewLinks);

  form.addEventListener('input', updatePreview);
  form.addEventListener('change', updatePreview);

  syncPreviewLinks();
  updatePreview();
})();
</script>