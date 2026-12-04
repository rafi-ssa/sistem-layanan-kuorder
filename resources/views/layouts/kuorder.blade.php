<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $title ?? 'Kuorder.id — Layanan Kurir Lokal' }}</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --brand:#e40000;--brand-d:#b30000;--brand-l:#FFEEEE;
  --ink:#0E2333;--mute:#5C6B77;--line:#E6E8EC;--bg:#FFF9F9;
  --ok:#15A36B;--ok-l:#E3F7EE;--warn:#E8A317;--warn-l:#FFF6DF;
  --bad:#D93B3B;--bad-l:#FDE8E8
}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink);font-size:15px;line-height:1.45}
.app{max-width:620px;margin:0 auto;min-height:100vh;background:#fff}
header{background:linear-gradient(135deg,var(--brand),var(--brand-d));color:#fff;padding:14px 16px;position:sticky;top:0;z-index:5}
.hrow{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.logo{font-weight:800;font-size:18px}
.logo small{display:block;font-weight:500;font-size:12px;opacity:.92}
.hbtn{background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.35);color:#fff;font-family:inherit;font-weight:700;font-size:12px;padding:7px 11px;border-radius:20px;cursor:pointer;text-decoration:none;display:inline-block}
.hbtn-on{background:var(--ok);border-color:var(--ok)}
.hbtn-adm{background:#0E2333;border-color:rgba(255,255,255,.45)}
main{padding:14px 14px 92px;background:var(--bg);min-height:calc(100vh - 70px)}
nav{position:fixed;bottom:0;left:50%;transform:translateX(-50%);width:100%;max-width:620px;background:#fff;border-top:1.5px solid var(--line);display:flex;padding:6px 4px;z-index:6}
nav a{flex:1;text-decoration:none;font-size:11px;font-weight:700;color:var(--mute);display:flex;flex-direction:column;align-items:center;gap:2px;padding:5px 0;position:relative}
nav a .i{font-size:20px;line-height:1.1}
nav a.act{color:var(--brand)}
.badge{position:absolute;top:0;left:calc(50% + 6px);background:var(--brand);color:#fff;font-size:10px;min-width:17px;height:17px;border-radius:9px;display:grid;place-items:center;padding:0 4px}
.card{background:#fff;border-radius:16px;padding:15px;margin-bottom:12px;border:1px solid var(--line)}
.sec-t{font-size:12px;font-weight:800;color:var(--ink);text-transform:uppercase;letter-spacing:.5px;margin:18px 2px 9px}
.sec-t:first-child{margin-top:2px}
.pill{display:inline-flex;align-items:center;font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:20px}
.s-baru{background:var(--warn-l);color:#946300}.s-ditugaskan{background:var(--brand-l);color:var(--brand-d)}.s-jemput,.s-diambil{background:#FFE2E2;color:var(--brand-d)}.s-selesai{background:var(--ok-l);color:var(--ok)}.s-batal{background:var(--bad-l);color:var(--bad)}.p-gr{background:#F3F4F6;color:var(--ink)}.p-wa{background:var(--warn-l);color:#946300}
.btn{border:none;font-family:inherit;font-weight:700;font-size:14.5px;border-radius:12px;padding:11px 14px;cursor:pointer;width:100%;text-decoration:none;display:inline-block;text-align:center}
.b-pri{background:var(--brand);color:#fff}.b-ok{background:var(--ok);color:#fff}.b-ghost{background:#fff;color:var(--ink);border:1.5px solid var(--line)}.b-bad{background:var(--bad-l);color:var(--bad)}.b-sm{padding:8px 12px;font-size:13px;width:auto;border-radius:10px}
.row2{display:flex;gap:10px}.row2>*{flex:1}
.route{position:relative;padding-left:24px;margin:10px 0}
.route::before{content:'';position:absolute;left:7px;top:13px;bottom:13px;border-left:2px dashed #D1D5DB}
.stop{position:relative;margin-bottom:10px}.stop:last-child{margin-bottom:0}
.stop::before{content:'';position:absolute;left:-23px;top:4px;width:13px;height:13px;border-radius:50%;border:3px solid var(--brand);background:#fff}
.stop.drop::before{background:var(--brand)}
.stop .lb{font-size:10.5px;font-weight:800;color:var(--mute);text-transform:uppercase}.stop .ad{font-weight:600;font-size:14px}.stop .nm{font-size:13px;color:var(--mute)}
.ohead{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.oid{font-weight:800}.osub{font-size:12px;color:var(--mute)}.fare{font-weight:800;font-size:17px;color:var(--brand-d);text-align:right}
.meta{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}
.links{display:flex;gap:8px;margin:10px 0}.links a{flex:1;text-align:center;text-decoration:none;font-size:13px;font-weight:700;padding:9px 6px;border-radius:10px;background:var(--brand-l);color:var(--ink)}
.kv{display:flex;justify-content:space-between;gap:10px;padding:9px 0;border-bottom:1px solid var(--line);font-size:14px}.kv:last-child{border-bottom:none}.kv span:first-child{color:var(--mute)}.kv span:last-child{font-weight:700;text-align:right}
.empty{text-align:center;padding:28px 16px;color:var(--mute)}.empty h3{color:var(--ink);font-size:16px;margin-bottom:4px}
.stats{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px}.stats.s3{grid-template-columns:1fr 1fr 1fr}
.stat{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px}.stat .k{font-size:11.5px;color:var(--mute);font-weight:700}.stat .v{font-size:18px;font-weight:800;margin-top:2px}
.hero{background:linear-gradient(135deg,var(--brand),var(--brand-d));color:#fff;border:none}.hero .v{font-size:26px;font-weight:800;margin:2px 0 4px}.hero .s{font-size:13px;opacity:.95}
.li{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:11px 0;border-bottom:1px solid var(--line)}.li:last-child{border-bottom:none}.li .t{font-weight:700;font-size:14px}.li .s{font-size:12px;color:var(--mute)}.li .r{text-align:right;font-weight:800}
.chips{display:flex;gap:7px;overflow-x:auto;margin-bottom:12px}.chip{border:1.5px solid var(--line);background:#fff;border-radius:20px;padding:6px 13px;font-size:13px;font-weight:700;text-decoration:none;color:var(--ink)}.chip.a{background:var(--brand);color:#fff;border-color:var(--brand)}
label{display:block;font-size:13px;font-weight:700;margin:10px 0 4px}
input,select,textarea{width:100%;font-family:inherit;font-size:14.5px;padding:9px 12px;border:1.5px solid var(--line);border-radius:10px;background:#fff;color:var(--ink)}
textarea{resize:vertical;min-height:54px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.fs{border:1px solid var(--line);background:#fff;border-radius:12px;padding:6px 12px 12px;margin-top:10px}.fs legend{font-weight:800;font-size:14px;padding:0 6px;color:var(--brand-d)}
.check{display:flex;gap:8px;align-items:center;font-weight:600;margin-top:8px;cursor:pointer}.check input{width:auto}
.hint{font-size:12px;color:var(--mute);margin-top:5px}
.total{display:flex;justify-content:space-between;align-items:center;background:var(--brand-l);border:1px solid #FFC9C9;border-radius:12px;padding:12px 14px;margin:12px 0}.total b{font-size:19px;color:var(--brand-d)}
.flash-ok{background:var(--ok);color:#fff;padding:11px 14px;border-radius:12px;font-weight:700;font-size:13.5px;margin-bottom:12px}
.notice{background:var(--brand-l);border-left:4px solid var(--brand);border-radius:12px;padding:11px 13px;font-size:13px;margin-bottom:12px}
.dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#C5C8CE;margin-right:6px}.dot.on{background:var(--ok)}
.admin-chat-modal{display:none;position:fixed;inset:0;background:rgba(14,35,51,.55);z-index:50;padding:14px;align-items:flex-end;justify-content:center}
.admin-chat-box{width:100%;max-width:540px;background:#fff;border-radius:18px;overflow:hidden;border:1px solid var(--line);box-shadow:0 12px 32px rgba(0,0,0,.22)}
.admin-chat-head{background:linear-gradient(135deg,var(--brand),var(--brand-d));color:#fff;padding:12px 15px;display:flex;justify-content:space-between;align-items:center}
.admin-chat-close{background:rgba(255,255,255,.2);border:none;color:#fff;font-weight:800;border-radius:10px;padding:6px 10px;cursor:pointer}
.admin-chat-threads{display:none;padding:8px 14px;background:#FFF9F9;border-bottom:1px solid var(--line)}
.admin-chat-name-wrap{padding:10px 14px 0}
.admin-chat-msgs{height:260px;overflow-y:auto;padding:12px 14px;background:#FFF9F9;margin:10px 14px 0;border:1px solid var(--line);border-radius:12px}
.admin-chat-bubble{margin-bottom:8px;padding:8px 10px;border-radius:10px;background:#FFFFFF;border:1px solid var(--line)}
.admin-chat-bubble.is-admin{background:#EEF4FF;border-color:#C7DCFF}
.admin-chat-meta{display:flex;justify-content:space-between;gap:8px;font-size:11px;color:var(--mute);margin-bottom:2px}
.admin-chat-text{font-size:13.5px;color:var(--ink);white-space:pre-line}
.admin-chat-status{font-size:12px;color:var(--bad);margin-top:6px;min-height:16px}
@media (max-width:767px){.grid2{grid-template-columns:1fr}}
</style>
</head>
<body>
@php
  $navTabs = [
    'pelanggan' => [['pesan', '📝', 'Pesan'], ['lacak', '📍', 'Lacak']],
    'seller'    => [['pesan', '📝', 'Pesan'], ['lacak', '📍', 'Lacak'], ['riwayat', '📦', 'Order Saya']],
    'kasir'     => [['baru', '➕', 'Transaksi'], ['hariini', '📊', 'Hari ini']],
    'rider'     => [['order', '📦', 'Order'], ['antar', '🛵', 'Antaran'], ['riwayat', '🕒', 'Riwayat'], ['dompet', '💰', 'Pendapatan'], ['akun', '👤', 'Akun']],
    'admin'     => [['order', '📦', 'Order'], ['rider', '🛵', 'Rider'], ['akun', '✅', 'Akun'], ['laporan', '📈', 'Laporan'], ['tarif', '⚙️', 'Tarif']],
  ];

  $adminEmails = array_map('strtolower', config('kuorder.admin_emails', []));
  $canOpenAdmin = ($user ?? null) && (($user->role ?? '') === 'admin' || in_array(strtolower($user->email ?? ''), $adminEmails, true));
  $adminUrl = $canOpenAdmin
    ? route('kuorder.app', ['role' => 'admin', 'tab' => 'order'])
    : route('login');
  $chatIndexRoute = \Illuminate\Support\Facades\Route::has('admin_chat.index')
    ? route('admin_chat.index')
    : url('/admin-chat');
  $chatStoreRoute = \Illuminate\Support\Facades\Route::has('admin_chat.store')
    ? route('admin_chat.store')
    : url('/admin-chat');
@endphp

<div class="app">
  <header>
    <div class="hrow">
      <div class="logo">
        KUORDER.ID
        <small>
          @if($user ?? null)
            {{ $user->name }} · {{ ($role ?? '') === 'seller' ? 'Seller Kontrak' : 'Role ' . ucfirst($role ?? 'pelanggan') }}
          @else
            Banjarmasin · Banjarbaru · Martapura & Sekitarnya
          @endif
        </small>
      </div>
      <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
        @if($user ?? null)
          @if(($role ?? '') === 'rider' && ($riderMe ?? null))
            <form method="POST" action="{{ route('rider.online') }}" style="display:inline">
              @csrf
              <button type="submit" class="hbtn {{ $riderMe->online ? 'hbtn-on' : '' }}">
                {{ $riderMe->online ? '● Online' : '○ Offline' }}
              </button>
            </form>
          @endif
          <button type="button" class="hbtn btn-open-admin-chat">💬 Chat Admin</button>
          @if($canOpenAdmin)
            <a href="{{ $adminUrl }}" class="hbtn hbtn-adm">🛡️ Admin</a>
          @endif
          <a href="{{ route('kuorder.app', ['tab' => $tab ?? 'pesan']) }}" class="hbtn">↻ Refresh</a>
          <form method="POST" action="{{ route('logout') }}" style="display:inline">
            @csrf
            <button type="submit" class="hbtn">Keluar</button>
          </form>
        @else
          <button type="button" class="hbtn btn-open-admin-chat">💬 Chat Admin</button>
          <a href="{{ route('login') }}" class="hbtn">Masuk Seller / Mitra</a>
          <a href="{{ $adminUrl }}" class="hbtn hbtn-adm">🛡️ Admin</a>
        @endif
      </div>
    </div>
  </header>

  <main>
    @if(session('toast'))
      <div class="flash-ok">{{ session('toast') }}</div>
    @endif

    @if(isset($errors) && $errors->any())
      <div class="card" style="background:var(--bad-l);color:var(--bad);font-weight:700">
        {{ $errors->first() }}
      </div>
    @endif

    @yield('content')
  </main>

  @if(isset($navTabs[$role ?? '']))
    <nav>
      @foreach($navTabs[$role] as [$tk, $tic, $tl])
        <a href="{{ route('kuorder.app', ['tab' => $tk]) }}" class="{{ ($tab ?? '') === $tk ? 'act' : '' }}">
          <span class="i">{{ $tic }}</span>{{ $tl }}
          @if(($role ?? '') === 'admin' && $tk === 'akun' && ($pendingUsers ?? collect())->count() > 0)
            <span class="badge">{{ $pendingUsers->count() }}</span>
          @endif
        </a>
      @endforeach
    </nav>
  @endif
</div>

<div id="adminChatConfig"
  data-index-url="{{ $chatIndexRoute }}"
  data-store-url="{{ $chatStoreRoute }}"
  data-csrf="{{ csrf_token() }}"
  style="display:none"></div>

<div id="adminChatModal" class="admin-chat-modal">
  <div class="admin-chat-box">
    <div class="admin-chat-head">
      <div>
        <div style="font-weight:800;font-size:15px">💬 Room Chat Admin Kuorder.id</div>
        <div style="font-size:11.5px;opacity:.92">Tanya ongkir, alamat, belanja, atau kendala pengiriman</div>
      </div>
      <button type="button" id="btnCloseAdminChat" class="admin-chat-close">✕</button>
    </div>

    <div id="adminChatThreadBar" class="admin-chat-threads">
      <label style="margin:0 0 4px;font-size:11.5px">Pilih Room Pelanggan</label>
      <select id="adminChatThreadSelect"></select>
    </div>

    <div id="adminChatNamaWrap" class="admin-chat-name-wrap">
      <input id="adminChatNama" type="text" maxlength="120" placeholder="Nama Anda (opsional, misal: Budi)" value="{{ session('ku_chat_nama', $user->name ?? '') }}">
    </div>

    <div id="adminChatMessages" class="admin-chat-msgs">
      <div class="osub" style="text-align:center;padding:16px 0">Belum ada pesan. Silakan mulai chat dengan admin.</div>
    </div>

    <form id="adminChatForm" style="padding:12px 14px 14px">
      <div class="row2">
        <input id="adminChatInput" type="text" required maxlength="1000" autocomplete="off" placeholder="Tulis pesan ke admin...">
        <button type="submit" id="btnSendAdminChat" class="btn b-pri b-sm">Kirim</button>
      </div>
      <div id="adminChatStatus" class="admin-chat-status"></div>
    </form>
  </div>
</div>

<script>
(function () {
  const cfgEl = document.getElementById('adminChatConfig');
  const openBtns = document.querySelectorAll('.btn-open-admin-chat');
  const closeBtn = document.getElementById('btnCloseAdminChat');
  const modal = document.getElementById('adminChatModal');
  const msgBox = document.getElementById('adminChatMessages');
  const form = document.getElementById('adminChatForm');
  const inputEl = document.getElementById('adminChatInput');
  const sendBtn = document.getElementById('btnSendAdminChat');
  const statusEl = document.getElementById('adminChatStatus');
  const namaWrap = document.getElementById('adminChatNamaWrap');
  const namaEl = document.getElementById('adminChatNama');
  const threadBar = document.getElementById('adminChatThreadBar');
  const threadSelect = document.getElementById('adminChatThreadSelect');

  if (!modal) return;

  const indexUrl = (cfgEl && cfgEl.dataset.indexUrl) ? cfgEl.dataset.indexUrl : '/admin-chat';
  const storeUrl = (cfgEl && cfgEl.dataset.storeUrl) ? cfgEl.dataset.storeUrl : '/admin-chat';
  const csrfToken = (cfgEl && cfgEl.dataset.csrf) ? cfgEl.dataset.csrf : '';

  let activeToken = '';
  let isAdminView = false;
  let pollTimer = null;

  function setStatus(text, isError = true) {
    if (!statusEl) return;
    statusEl.textContent = text || '';
    statusEl.style.color = isError ? 'var(--bad)' : 'var(--ok)';
  }

  function formatJam(ms) {
    if (!ms) return '';
    const d = new Date(Number(ms));
    return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
  }

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&')
      .replace(/</g, '<')
      .replace(/>/g, '>')
      .replace(/"/g, '"');
  }

  function renderMessages(list) {
    if (!msgBox) return;
    if (!Array.isArray(list) || list.length === 0) {
      msgBox.innerHTML = '<div class="osub" style="text-align:center;padding:16px 0">Belum ada pesan. Silakan mulai chat dengan admin.</div>';
      return;
    }

    msgBox.innerHTML = list.map(m => {
      const isAdm = m.sender_role === 'admin';
      return `
        <div class="admin-chat-bubble ${isAdm ? 'is-admin' : ''}">
          <div class="admin-chat-meta">
            <b>${escapeHtml(m.sender_name)} (${escapeHtml((m.sender_role || '').toUpperCase())})</b>
            <span>${formatJam(m.dikirim_at)}</span>
          </div>
          <div class="admin-chat-text">${escapeHtml(m.pesan)}</div>
        </div>
      `;
    }).join('');
    msgBox.scrollTop = msgBox.scrollHeight;
  }

  async function loadChat(tokenOverride = '') {
    const query = tokenOverride ? ('?token=' + encodeURIComponent(tokenOverride)) : '';
    try {
      const res = await fetch(indexUrl + query, {
        headers: { 'Accept': 'application/json' }
      });
      if (!res.ok) {
        setStatus('Gagal memuat chat (HTTP ' + res.status + ').');
        return;
      }
      const data = await res.json();
      isAdminView = !!data.is_admin;
      activeToken = data.active_token || '';

      if (isAdminView) {
        if (namaWrap) namaWrap.style.display = 'none';
        if (threadBar) threadBar.style.display = 'block';
        if (threadSelect && Array.isArray(data.threads)) {
          const currentVal = tokenOverride || activeToken;
          threadSelect.innerHTML = data.threads.length
            ? data.threads.map(t => `<option value="${escapeHtml(t.guest_token)}" ${t.guest_token === currentVal ? 'selected' : ''}>${escapeHtml(t.sender_name || 'Pelanggan')} (${escapeHtml((t.guest_token || '').slice(0, 6))})</option>`).join('')
            : '<option value="">Belum ada chat pelanggan</option>';
        }
      } else {
        if (namaWrap) namaWrap.style.display = 'block';
        if (threadBar) threadBar.style.display = 'none';
      }

      renderMessages(data.messages || []);
    } catch (_) {
      setStatus('Koneksi ke server chat gagal.');
    }
  }

  function openModal() {
    setStatus('');
    modal.style.display = 'flex';
    loadChat(activeToken);
    clearInterval(pollTimer);
    pollTimer = setInterval(() => loadChat(activeToken), 5000);
  }

  function closeModal() {
    modal.style.display = 'none';
    clearInterval(pollTimer);
  }

  openBtns.forEach(btn => btn.addEventListener('click', openModal));
  if (closeBtn) closeBtn.addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });

  if (threadSelect) {
    threadSelect.addEventListener('change', () => {
      activeToken = threadSelect.value;
      loadChat(activeToken);
    });
  }

  if (form) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const pesan = inputEl ? inputEl.value.trim() : '';
      if (!pesan) {
        setStatus('Tulis pesan terlebih dahulu.');
        return;
      }

      if (sendBtn) sendBtn.disabled = true;
      setStatus('Mengirim...', false);

      try {
        const res = await fetch(storeUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
          body: JSON.stringify({
            pesan,
            nama: namaEl ? namaEl.value.trim() : '',
            guest_token: activeToken,
          }),
        });

        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) {
          setStatus(data.message || ('Gagal mengirim (HTTP ' + res.status + '). Pastikan migrasi & route sudah ada.'));
          return;
        }

        if (inputEl) inputEl.value = '';
        setStatus('');
        await loadChat(activeToken);
      } catch (_) {
        setStatus('Gagal menghubungi server saat mengirim pesan.');
      } finally {
        if (sendBtn) sendBtn.disabled = false;
      }
    });
  }
})();
</script>
</body>
</html>