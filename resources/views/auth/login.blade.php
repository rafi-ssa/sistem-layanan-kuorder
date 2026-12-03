<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — Kuorder.id</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--brand:#e40000;--brand-d:#b30000;--ink:#0E2333;--mute:#5C6B77;--line:#E6E8EC;--bg:#FFF9F9}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink);padding:20px 14px}
.wrap{max-width:440px;margin:0 auto}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px;margin-bottom:14px}
h1{font-size:20px;font-weight:800;color:var(--brand-d);margin-bottom:4px}
p.sub{font-size:13px;color:var(--mute);margin-bottom:14px}
label{display:block;font-size:13px;font-weight:700;margin:10px 0 4px}
input,select{width:100%;font-family:inherit;font-size:14.5px;padding:9px 12px;border:1.5px solid var(--line);border-radius:10px}
.btn{margin-top:14px;width:100%;border:none;border-radius:12px;padding:11px 14px;font-family:inherit;font-weight:700;font-size:14.5px;cursor:pointer;text-decoration:none;display:inline-block;text-align:center}
.b-pri{background:var(--brand);color:#fff}
.b-ghost{background:#fff;color:var(--ink);border:1.5px solid var(--line)}
.err{background:#FDE8E8;color:#D93B3B;padding:10px 12px;border-radius:10px;font-size:13px;font-weight:700;margin-bottom:12px}
.ok{background:#E3F7EE;color:#15A36B;padding:10px 12px;border-radius:10px;font-size:13px;font-weight:700;margin-bottom:12px}
.reg-box{display:none}
.reg-box.open{display:block}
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

    <button type="button" id="btnToggleDaftar" class="btn b-ghost" style="margin-top:10px">
      Daftar Akun Mitra / Seller
    </button>
    <a href="{{ route('kuorder.app') }}" class="btn b-ghost" style="margin-top:8px">
      ← Kembali ke Halaman Pelanggan
    </a>
  </div>

  <div id="daftarBox" class="card reg-box {{ old('name') ? 'open' : '' }}">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
      <h2 style="font-size:17px;font-weight:800">Daftar Akun Mitra / Seller</h2>
      <button type="button" id="btnTutupDaftar" style="background:none;border:none;color:var(--mute);font-weight:700;cursor:pointer;font-size:13px">Tutup</button>
    </div>
    <p class="sub">Akun baru akan aktif setelah diverifikasi admin.</p>
    <form method="POST" action="{{ url('/register') }}">
      @csrf
      <label>Nama lengkap / usaha</label>
      <input type="text" name="name" value="{{ old('name') }}" required>
      <label>Email</label>
      <input type="email" name="email" required>
      <label>Password</label>
      <input type="password" name="password" required>
      <label>Mendaftar sebagai</label>
      <select name="role">
        <option value="rider" {{ old('role') === 'rider' ? 'selected' : '' }}>Rider</option>
        <option value="seller" {{ old('role') === 'seller' ? 'selected' : '' }}>Seller Kontrak</option>
      </select>
      <button type="submit" class="btn b-pri">Kirim Pendaftaran</button>
    </form>
  </div>
</div>

<script>
(function () {
  const box = document.getElementById('daftarBox');
  const btnOpen = document.getElementById('btnToggleDaftar');
  const btnClose = document.getElementById('btnTutupDaftar');
  if (!box || !btnOpen) return;

  function toggleBox(forceOpen) {
    const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !box.classList.contains('open');
    box.classList.toggle('open', shouldOpen);
    if (shouldOpen) {
      box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }

  btnOpen.addEventListener('click', () => toggleBox());
  if (btnClose) btnClose.addEventListener('click', () => toggleBox(false));
  if (window.location.hash === '#daftar') toggleBox(true);
})();
</script>
</body>
</html>