@php
  $showContact = $showContact ?? true;
  $riderWa = $riderObj->hp ? preg_replace('/^0/', '62', preg_replace('/\D/', '', $riderObj->hp)) : '';
@endphp

<div style="margin-top:10px;padding:11px 12px;border-radius:12px;border:1px solid var(--line);background:#FFF9F9">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px">
    <div style="font-size:12px;font-weight:800;text-transform:uppercase;color:var(--brand-d)">🛵 Profil Rider</div>
    <span class="pill {{ $riderObj->online ? 's-selesai' : 'p-gr' }}">
      <span class="dot {{ $riderObj->online ? 'on' : '' }}" style="margin-right:5px"></span>{{ $riderObj->online ? 'Online' : 'Offline' }}
    </span>
  </div>

  <div class="kv"><span>Nama</span><span>{{ $riderObj->nama }}</span></div>
  <div class="kv"><span>Kendaraan / Plat</span><span>{{ $riderObj->kendaraan }}{{ $riderObj->plat ? ' · ' . $riderObj->plat : '' }}</span></div>
  <div class="kv"><span>Area Tugas</span><span>{{ $riderObj->area }}</span></div>
  @if($showContact && $riderObj->hp)
    <div class="kv"><span>No. HP / WA</span><span>{{ $riderObj->hp }}</span></div>
  @endif

  @if($showContact && $riderWa !== '')
    <div class="links" style="margin:8px 0 0">
      <a href="https://wa.me/{{ $riderWa }}" target="_blank" rel="noopener">💬 WhatsApp Rider</a>
      <a href="tel:{{ preg_replace('/\s+/', '', $riderObj->hp) }}">📞 Telepon</a>
    </div>
  @endif
</div>
