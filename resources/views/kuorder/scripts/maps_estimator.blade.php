<script>
(function () {
  const form = document.getElementById('pesanForm');
  const cfg = document.getElementById('mapsTarifConfig');
  if (!form || !cfg) return;

  const pAreaEl = form.querySelector('[name="pArea"]');
  const rAreaEl = form.querySelector('[name="rArea"]');
  const pAlmtEl = form.querySelector('[name="pAlamat"]');
  const rAlmtEl = form.querySelector('[name="rAlamat"]');
  const pMapsEl = form.querySelector('[name="pengirim_maps_url"]');
  const rMapsEl = form.querySelector('[name="penerima_maps_url"]');
  const tMapsEl = form.querySelector('[name="titik_maps_url"]');
  const pLatEl = form.querySelector('[name="pengirim_lat"]');
  const pLngEl = form.querySelector('[name="pengirim_lng"]');
  const rLatEl = form.querySelector('[name="penerima_lat"]');
  const rLngEl = form.querySelector('[name="penerima_lng"]');
  const tLatEl = form.querySelector('[name="titik_lat"]');
  const tLngEl = form.querySelector('[name="titik_lng"]');

  const jarakEl = form.querySelector('[name="jarak_km"]');
  const titikOnEl = form.querySelector('[name="titik_tambahan"]');
  const titikAlmtEl = form.querySelector('[name="titik_alamat"]');
  const titikKmEl = form.querySelector('[name="titik_km"]');
  const beratEl = form.querySelector('[name="berat_list"]');
  const belanjaEl = form.querySelector('[name="daftar_belanja"]');
  const kueEl = form.querySelector('[name="is_kue"]');
  const kacaEl = form.querySelector('[name="is_kaca"]');

  const btnCalc = document.getElementById('btnHitungMaps');
  const btnGenAll = document.getElementById('btnGenerateAllMaps');
  const statusEl = document.getElementById('mapsStatus');
  const routePreviewEl = document.getElementById('mapsRoutePreview');
  const previewEl = document.getElementById('estOngkirPreview');
  const pMapsLink = document.getElementById('pMapsPreviewLink');
  const rMapsLink = document.getElementById('rMapsPreviewLink');
  const tMapsLink = document.getElementById('tMapsPreviewLink');

  const cekRuteUrl = cfg.dataset.cekRuteUrl || '/maps/cek-rute';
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
    exTitik: num('exTitik', 8000),
    rgPkFee: num('rgPkFee', 3000),
    rgPkKm: num('rgPkKm', 3),
    rgPkPer: num('rgPkPer', 500),
    rgPkAntar: num('rgPkAntar', 10000),
    shTtFee: num('shTtFee', 5000),
    shTtKm: num('shTtKm', 3),
    shTtPer: num('shTtPer', 500),
    shTtAntar: num('shTtAntar', 10000),
    antarKm: num('antarKm', 20),
    kue: num('kue', 5000),
    kaca: num('kaca', 5000),
  };

  function cleanArea(val) {
    return (val || '').replace(/\s*\(.*\)/, '').trim();
  }

  function buildSearchMapsUrl(alamat, area) {
    const q = [alamat, cleanArea(area), 'Kalimantan Selatan', 'Indonesia']
      .map(s => (s || '').trim())
      .filter(Boolean)
      .join(', ');
    if (!q) return '';
    return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(q);
  }

  function extractCoordsFromMapsUrl(url) {
    if (!url) return null;
    let decoded = url;
    try { decoded = decodeURIComponent(url); } catch (_) {}
    const patterns = [
      /@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/,
      /[?&](?:q|query|ll|center|destination|origin)=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/,
      /!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/,
      /\/search\/(-?\d+(?:\.\d+)?),\+?(-?\d+(?:\.\d+)?)/,
    ];
    for (const p of patterns) {
      const m = decoded.match(p);
      if (m) {
        const lat = parseFloat(m[1]);
        const lng = parseFloat(m[2]);
        if (lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
          return { lat: Math.round(lat * 1e7) / 1e7, lng: Math.round(lng * 1e7) / 1e7 };
        }
      }
    }
    return null;
  }

  function syncPreviewLinks() {
    const bindLink = (inputEl, linkEl) => {
      if (!inputEl || !linkEl) return;
      const val = inputEl.value.trim();
      if (val && /^https?:\/\//i.test(val)) {
        linkEl.href = val;
        linkEl.style.display = 'inline-block';
      } else {
        linkEl.style.display = 'none';
      }
    };
    bindLink(pMapsEl, pMapsLink);
    bindLink(rMapsEl, rMapsLink);
    bindLink(tMapsEl, tMapsLink);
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

    if (titikOnEl && titikOnEl.checked) {
      const tk = Math.max(0, Math.ceil((parseFloat(titikKmEl ? titikKmEl.value : 0) || 0)));
      if (isEx) {
        total += T.exTitik;
      } else if (km >= T.antarKm) {
        total += lay === 'shop' ? T.shTtAntar : T.rgPkAntar;
      } else if (lay === 'shop') {
        total += tk <= T.shTtKm ? T.shTtFee : T.shTtFee + (tk - T.shTtKm) * T.shTtPer;
      } else {
        total += tk <= T.rgPkKm ? T.rgPkFee : T.rgPkFee + (tk - T.rgPkKm) * T.rgPkPer;
      }
    }

    if (kueEl && kueEl.checked) total += T.kue;
    if (kacaEl && kacaEl.checked) total += T.kaca;

    previewEl.textContent = 'Rp' + Math.round(total).toLocaleString('id-ID');
  }

  async function cekRuteBackend({ forceGenerate = false } = {}) {
    const pAlmt = pAlmtEl ? pAlmtEl.value.trim() : '';
    const rAlmt = rAlmtEl ? rAlmtEl.value.trim() : '';
    const pUrl = pMapsEl ? pMapsEl.value.trim() : '';
    const rUrl = rMapsEl ? rMapsEl.value.trim() : '';

    if ((!pAlmt && !pUrl) || (!rAlmt && !rUrl)) {
      if (statusEl) statusEl.textContent = 'Isi alamat atau link Google Maps jemput & antar terlebih dahulu.';
      return;
    }

    if (btnCalc) btnCalc.disabled = true;
    if (btnGenAll) btnGenAll.disabled = true;
    if (statusEl) statusEl.textContent = 'Memeriksa titik lokasi Maps, jarak rute, & ongkir...';

    try {
      const lay = (form.querySelector('[name="layanan"]:checked') || {}).value || 'reguler';
      const payload = {
        pAlamat: pAlmt,
        pArea: pAreaEl ? pAreaEl.value : '',
        pMapsUrl: pUrl,
        rAlamat: rAlmt,
        rArea: rAreaEl ? rAreaEl.value : '',
        rMapsUrl: rUrl,
        titikTambahan: !!(titikOnEl && titikOnEl.checked),
        titikAlamat: titikAlmtEl ? titikAlmtEl.value.trim() : '',
        titikMapsUrl: tMapsEl ? tMapsEl.value.trim() : '',
        layanan: lay,
        berat_list: beratEl ? beratEl.value : '1',
        daftar_belanja: belanjaEl ? belanjaEl.value : '',
        is_kue: !!(kueEl && kueEl.checked),
        is_kaca: !!(kacaEl && kacaEl.checked),
        forceGenerate,
      };

      const res = await fetch(cekRuteUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(payload),
      });

      if (!res.ok) throw new Error('http_' + res.status);
      const data = await res.json();

      if (data.pengirim) {
        if (pMapsEl && data.pengirim.maps_url && (forceGenerate || !pMapsEl.value.trim())) {
          pMapsEl.value = data.pengirim.maps_url;
        }
        if (pLatEl) pLatEl.value = data.pengirim.lat ?? '';
        if (pLngEl) pLngEl.value = data.pengirim.lng ?? '';
      }

      if (data.penerima) {
        if (rMapsEl && data.penerima.maps_url && (forceGenerate || !rMapsEl.value.trim())) {
          rMapsEl.value = data.penerima.maps_url;
        }
        if (rLatEl) rLatEl.value = data.penerima.lat ?? '';
        if (rLngEl) rLngEl.value = data.penerima.lng ?? '';
      }

      if (data.titik && (titikOnEl && titikOnEl.checked)) {
        if (tMapsEl && data.titik.maps_url && (forceGenerate || !tMapsEl.value.trim())) {
          tMapsEl.value = data.titik.maps_url;
        }
        if (tLatEl) tLatEl.value = data.titik.lat ?? '';
        if (tLngEl) tLngEl.value = data.titik.lng ?? '';
      }

      if (jarakEl && typeof data.jarak_km === 'number') {
        jarakEl.value = data.jarak_km;
      }
      if (titikKmEl && typeof data.titik_km === 'number' && titikOnEl && titikOnEl.checked) {
        titikKmEl.value = data.titik_km;
      }

      const methodLabel = {
        osrm: 'rute jalan OSRM dari titik lokasi Maps',
        haversine: 'perhitungan koordinat titik Maps',
        area_fallback: 'estimasi antar area (titik spesifik belum ditemukan)',
      }[data.method] || 'otomatis';

      const coordInfo = [];
      if (data.pengirim && data.pengirim.lat != null) {
        coordInfo.push(`Jemput: ${Number(data.pengirim.lat).toFixed(5)}, ${Number(data.pengirim.lng).toFixed(5)}`);
      }
      if (data.penerima && data.penerima.lat != null) {
        coordInfo.push(`Antar: ${Number(data.penerima.lat).toFixed(5)}, ${Number(data.penerima.lng).toFixed(5)}`);
      }

      if (statusEl) {
        statusEl.textContent = `Jarak ${data.jarak_km} km (${methodLabel}).` + (coordInfo.length ? ' [' + coordInfo.join(' · ') + ']' : '');
      }

      if (routePreviewEl && data.directions_url) {
        routePreviewEl.innerHTML = `<a href="${data.directions_url}" target="_blank" rel="noopener" style="font-size:12.5px;font-weight:700;color:var(--brand-d);text-decoration:none">🧭 Cek Rute Terdeteksi di Google Maps</a>`;
      }
    } catch (_) {
      if (pMapsEl && !pMapsEl.value.trim() && pAlmt) {
        pMapsEl.value = buildSearchMapsUrl(pAlmt, pAreaEl ? pAreaEl.value : '');
      }
      if (rMapsEl && !rMapsEl.value.trim() && rAlmt) {
        rMapsEl.value = buildSearchMapsUrl(rAlmt, rAreaEl ? rAreaEl.value : '');
      }
      if (statusEl) {
        statusEl.textContent = 'Link Google Maps dibuat dari alamat; jarak bisa diisi manual & dicek admin.';
      }
    } finally {
      if (btnCalc) btnCalc.disabled = false;
      if (btnGenAll) btnGenAll.disabled = false;
      syncPreviewLinks();
      updatePreview();
    }
  }

  form.querySelectorAll('[data-gen-maps]').forEach(btn => {
    btn.addEventListener('click', async () => {
      const target = btn.getAttribute('data-gen-maps');
      const mapFields = {
        pengirim: { almt: pAlmtEl, area: pAreaEl, url: pMapsEl, lat: pLatEl, lng: pLngEl },
        penerima: { almt: rAlmtEl, area: rAreaEl, url: rMapsEl, lat: rLatEl, lng: rLngEl },
        titik: { almt: titikAlmtEl, area: rAreaEl, url: tMapsEl, lat: tLatEl, lng: tLngEl },
      }[target];
      if (!mapFields || !mapFields.url) return;

      const alamatVal = mapFields.almt ? mapFields.almt.value.trim() : '';
      const areaVal = mapFields.area ? mapFields.area.value : '';
      if (!alamatVal) {
        if (statusEl) statusEl.textContent = 'Isi teks alamat dulu sebelum generate link Google Maps.';
        return;
      }

      mapFields.url.value = buildSearchMapsUrl(alamatVal, areaVal);
      syncPreviewLinks();

      if ((pAlmtEl && pAlmtEl.value.trim()) && (rAlmtEl && rAlmtEl.value.trim())) {
        await cekRuteBackend({ forceGenerate: false });
      }
    });
  });

  form.querySelectorAll('[data-gps-maps]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (!navigator.geolocation) {
        if (statusEl) statusEl.textContent = 'Browser tidak mendukung GPS/lokasi otomatis.';
        return;
      }
      if (statusEl) statusEl.textContent = 'Mengambil titik GPS perangkat...';
      navigator.geolocation.getCurrentPosition(
        async pos => {
          const lat = Math.round(pos.coords.latitude * 1e7) / 1e7;
          const lng = Math.round(pos.coords.longitude * 1e7) / 1e7;
          if (pMapsEl) pMapsEl.value = `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;
          if (pLatEl) pLatEl.value = lat;
          if (pLngEl) pLngEl.value = lng;
          syncPreviewLinks();
          if (statusEl) statusEl.textContent = `Titik GPS jemput terpasang (${lat.toFixed(5)}, ${lng.toFixed(5)}).`;
          if ((rMapsEl && rMapsEl.value.trim()) || (rAlmtEl && rAlmtEl.value.trim())) {
            await cekRuteBackend({ forceGenerate: false });
          }
        },
        () => {
          if (statusEl) statusEl.textContent = 'Izin lokasi ditolak atau GPS tidak tersedia.';
        },
        { enableHighAccuracy: true, timeout: 8000 }
      );
    });
  });

  const onMapsUrlInput = (inputEl, latEl, lngEl) => {
    if (!inputEl) return;
    const val = inputEl.value.trim();
    const coords = extractCoordsFromMapsUrl(val);
    if (coords) {
      if (latEl) latEl.value = coords.lat;
      if (lngEl) lngEl.value = coords.lng;
    }
    syncPreviewLinks();
  };

  const maybeAutoCheck = () => {
    const pVal = pMapsEl ? pMapsEl.value.trim() : '';
    const rVal = rMapsEl ? rMapsEl.value.trim() : '';
    if (pVal && rVal) {
      cekRuteBackend({ forceGenerate: false });
    }
  };

  if (pMapsEl) {
    pMapsEl.addEventListener('input', () => onMapsUrlInput(pMapsEl, pLatEl, pLngEl));
    pMapsEl.addEventListener('change', maybeAutoCheck);
  }
  if (rMapsEl) {
    rMapsEl.addEventListener('input', () => onMapsUrlInput(rMapsEl, rLatEl, rLngEl));
    rMapsEl.addEventListener('change', maybeAutoCheck);
  }
  if (tMapsEl) {
    tMapsEl.addEventListener('input', () => onMapsUrlInput(tMapsEl, tLatEl, tLngEl));
    tMapsEl.addEventListener('change', maybeAutoCheck);
  }

  if (btnCalc) btnCalc.addEventListener('click', () => cekRuteBackend({ forceGenerate: false }));
  if (btnGenAll) btnGenAll.addEventListener('click', () => cekRuteBackend({ forceGenerate: true }));
  form.addEventListener('input', updatePreview);
  form.addEventListener('change', updatePreview);
  syncPreviewLinks();
  updatePreview();
})();
</script>
