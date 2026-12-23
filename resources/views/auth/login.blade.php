<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — Kuorder.id</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--brand:#e40000;--brand-d:#b30000;--ink:#0E2333;--mute:#5C6B77;--line:#E6E8EC;--bg:#FFF9F9;--soft:#FFEEEE}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink);padding:20px 14px}
.wrap{max-width:460px;margin:0 auto}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px;margin-bottom:14px}
h1{font-size:20px;font-weight:800;color:var(--brand-d);margin-bottom:4px}
p.sub{font-size:13px;color:var(--mute);margin-bottom:14px}
label{display:block;font-size:13px;font-weight:700;margin:10px 0 4px}
input,select,textarea{width:100%;font-family:inherit;font-size:14px;padding:9px 12px;border:1.5px solid var(--line);border-radius:10px;background:#fff}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
@media(max-width:480px){.grid2{grid-template-columns:1fr}}
.btn{margin-top:12px;width:100%;border:none;border-radius:12px;padding:11px 14px;font-family:inherit;font-weight:700;font-size:14.5px;cursor:pointer;text-decoration:none;display:inline-block;text-align:center}
.b-pri{background:var(--brand);color:#fff}
.b-ghost{background:#fff;color:var(--ink);border:1.5px solid var(--line)}
.err{background:#FDE8E8;color:#D93B3B;padding:10px 12px;border-radius:10px;font-size:13px;font-weight:700;margin-bottom:12px}
.ok{background:#E3F7EE;color:#15A36B;padding:10px 12px;border-radius:10px;font-size:13px;font-weight:700;margin-bottom:12px}
.reg-box{display:none}
.reg-box.open{display:block}
.tabs{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0 12px}
.tab-btn{padding:9px 10px;border-radius:10px;border:1.5px solid var(--line);background:#fff;color:var(--ink);font-family:inherit;font-weight:700;font-size:13px;cursor:pointer}
.tab-btn.active{background:var(--soft);border-color:var(--brand);color:var(--brand-d)}
.hint{font-size:12px;color:var(--mute);margin-top:3px}
</style>
</head>
<body>
<div class="wrap">
  @if(session('toast'))
    <div class="ok">{{ session('toast') }}</div>
  @endif
  @if($errors->any())
    <div class="err">{{ $errors->first() }}</div>
  @endif

  <div class="card">
    <h1>Masuk Kuorder.id</h1>
    <p class="sub">Khusus Seller, Rider, Kasir, dan Admin.</p>
    <form method="POST" action="{{ url('/login') }}">
      @csrf
      <label>Email</label>
      <input type="email" name="email" value="{{ old('email') }}" required>
      <label>Password</label>
      <input type="password" name="password" required>
      <button type="submit" class="btn b-pri">Masuk</button>
    </form>

    <div class="grid2" style="margin-top:10px">
      <button type="button" id="btnDaftarMitra" class="btn b-ghost" style="margin-top:0">Daftar Mitra Rider</button>
      <button type="button" id="btnDaftarSeller" class="btn b-ghost" style="margin-top:0">Daftar Seller</button>
    </div>

    <a href="{{ route('kuorder.app') }}" class="btn b-ghost" style="margin-top:8px">
      ← Kembali ke Halaman Pelanggan
    </a>
  </div>

  @php
    $oldRegType = old('reg_type', old('role') === 'seller' ? 'seller' : 'mitra');
    $shouldOpenReg = old('reg_type') !== null || old('role') !== null || old('nama') !== null || old('usaha_nama') !== null;
  @endphp

  <div id="daftarBox" class="card reg-box {{ $shouldOpenReg ? 'open' : '' }}">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
      <h2 style="font-size:17px;font-weight:800">Pendaftaran Akun</h2>
      <button type="button" id="btnTutupDaftar" style="background:none;border:none;color:var(--mute);font-weight:700;cursor:pointer;font-size:13px">Tutup</button>
    </div>
    <p class="sub">Akun baru aktif setelah diverifikasi admin. Rider karyawan menyusul setelah rincian data siap.</p>

    <div class="tabs" role="tablist">
      <button type="button" id="tabMitra" class="tab-btn {{ $oldRegType === 'mitra' ? 'active' : '' }}" data-reg="mitra">Mitra Rider</button>
      <button type="button" id="tabSeller" class="tab-btn {{ $oldRegType === 'seller' ? 'active' : '' }}" data-reg="seller">Seller</button>
    </div>

    {{-- Form Pendaftaran Mitra Rider (selaras App\Models\Rider) --}}
    <form id="formMitra" method="POST" action="{{ url('/register') }}" style="{{ $oldRegType === 'mitra' ? '' : 'display:none' }}">
      @csrf
      <input type="hidden" name="reg_type" value="mitra">
      <input type="hidden" name="role" value="rider">

      <label>Nama lengkap rider</label>
      <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Sesuai KTP">

      <div class="grid2">
        <div>
          <label>No. HP / WhatsApp</label>
          <input type="text" name="hp" value="{{ old('hp') }}" required placeholder="08xxxxxxxxxx">
        </div>
        <div>
          <label>Area operasional</label>
          <select name="area" required>
            @foreach(['Banjarbaru', 'Martapura', 'Banjarmasin'] as $area)
              <option value="{{ $area }}" {{ old('area') === $area ? 'selected' : '' }}>{{ $area }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <label>Email akun</label>
      <input type="email" name="email" value="{{ old('email') }}" required>

      <label>Password</label>
      <input type="password" name="password" required>

      <div class="grid2">
        <div>
          <label>Kendaraan</label>
          <input type="text" name="kendaraan" value="{{ old('kendaraan') }}" required placeholder="Contoh: Honda Beat / Yamaha Fino">
        </div>
        <div>
          <label>Nomor plat</label>
          <input type="text" name="plat" value="{{ old('plat') }}" required placeholder="Contoh: DA 1234 ABC">
        </div>
      </div>

      <div class="grid2">
        <div>
          <label>SIM berlaku sampai</label>
          <input type="date" name="sim_berlaku_sampai" value="{{ old('sim_berlaku_sampai') }}" required>
        </div>
        <div>
          <label>STNK berlaku sampai</label>
          <input type="date" name="stnk_berlaku_sampai" value="{{ old('stnk_berlaku_sampai') }}" required>
        </div>
      </div>
      <p class="hint">Dokumen wajib aktif. Peringatan H-30, penahanan otomatis pada H-7 / kedaluwarsa.</p>

      <button type="submit" class="btn b-pri">Kirim Pendaftaran Mitra Rider</button>
    </form>

    {{-- Form Pendaftaran Seller (variasi paket/tipe usaha) --}}
    <form id="formSeller" method="POST" action="{{ url('/register') }}" style="{{ $oldRegType === 'seller' ? '' : 'display:none' }}">
      @csrf
      <input type="hidden" name="reg_type" value="seller">
      <input type="hidden" name="role" value="seller">

      <label>Nama usaha / toko</label>
      <input type="text" name="usaha_nama" value="{{ old('usaha_nama') }}" required placeholder="Contoh: Warung Mama Rina">

      <div class="grid2">
        <div>
          <label>Nama PIC / pemilik</label>
          <input type="text" name="name" value="{{ old('name') }}" required>
        </div>
        <div>
          <label>No. HP / WhatsApp</label>
          <input type="text" name="hp" value="{{ old('hp') }}" required placeholder="08xxxxxxxxxx">
        </div>
      </div>

      <label>Email akun</label>
      <input type="email" name="email" value="{{ old('email') }}" required>

      <label>Password</label>
      <input type="password" name="password" required>

      <div class="grid2">
        <div>
          <label>Tipe kerjasama seller</label>
          <select name="seller_tier">
            <option value="kontrak" {{ old('seller_tier') === 'kontrak' ? 'selected' : '' }}>Seller Kontrak (Rutin)</option>
            <option value="harian" {{ old('seller_tier') === 'harian' ? 'selected' : '' }}>Seller Harian / UMKM</option>
            <option value="outlet" {{ old('seller_tier') === 'outlet' ? 'selected' : '' }}>Multi-Outlet / Cabang</option>
          </select>
        </div>
        <div>
          <label>Area utama toko</label>
          <select name="area">
            @foreach(['Banjarbaru', 'Martapura', 'Banjarmasin'] as $area)
              <option value="{{ $area }}" {{ old('area') === $area ? 'selected' : '' }}>{{ $area }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <label>Alamat toko / titik pickup</label>
      <textarea name="alamat_toko" rows="2" required placeholder="Jalan, nomor, patokan pickup">{{ old('alamat_toko') }}</textarea>

      <button type="submit" class="btn b-pri">Kirim Pendaftaran Seller</button>
    </form>
  </div>
</div>

<script>
(function () {
  const box = document.getElementById('daftarBox');
  const btnMitra = document.getElementById('btnDaftarMitra');
  const btnSeller = document.getElementById('btnDaftarSeller');
  const btnClose = document.getElementById('btnTutupDaftar');
  const tabMitra = document.getElementById('tabMitra');
  const tabSeller = document.getElementById('tabSeller');
  const formMitra = document.getElementById('formMitra');
  const formSeller = document.getElementById('formSeller');
  if (!box || !formMitra || !formSeller) return;

  function switchTab(type) {
    const isMitra = type !== 'seller';
    formMitra.style.display = isMitra ? '' : 'none';
    formSeller.style.display = isMitra ? 'none' : '';
    tabMitra?.classList.toggle('active', isMitra);
    tabSeller?.classList.toggle('active', !isMitra);
  }

  function openBox(type) {
    switchTab(type);
    box.classList.add('open');
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  btnMitra?.addEventListener('click', () => openBox('mitra'));
  btnSeller?.addEventListener('click', () => openBox('seller'));
  tabMitra?.addEventListener('click', () => switchTab('mitra'));
  tabSeller?.addEventListener('click', () => switchTab('seller'));
  btnClose?.addEventListener('click', () => box.classList.remove('open'));

  if (window.location.hash === '#daftar-seller') openBox('seller');
  else if (window.location.hash === '#daftar' || window.location.hash === '#daftar-mitra') openBox('mitra');
})();
</script>
</body>
</html>