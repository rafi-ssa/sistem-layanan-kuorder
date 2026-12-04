@php
  $chatList = ($messagesByOrder ?? collect())->get($foundOrOrder->id, collect());
  $currentRole = $role ?? 'pelanggan';
  $chatPlaceholder = match($currentRole) {
    'rider' => 'Tulis pesan ke customer / admin...',
    'admin', 'kasir' => 'Tulis balasan chat order...',
    default => 'Tulis pesan ke rider / admin...',
  };
@endphp

<style>
  .ku-chat-msg {
    margin-bottom: 8px;
    padding: 8px 10px;
    border-radius: 10px;
    background: #FFFFFF;
    border: 1px solid var(--line);
  }
  .ku-chat-msg.is-rider {
    background: #FFEEEE;
    border-color: #FFC9C9;
  }
  .ku-chat-msg.is-admin {
    background: #EEF4FF;
    border-color: #C7DCFF;
  }
</style>

<div style="margin-top:12px;padding-top:12px;border-top:1.5px solid var(--line)">
  <div style="font-size:12px;font-weight:800;text-transform:uppercase;color:var(--brand-d);margin-bottom:8px">
    💬 Chat Order, Customer & Admin ({{ $chatList->count() }})
  </div>

  <div id="chatBoxList-{{ $foundOrOrder->id }}" style="max-height:220px;overflow-y:auto;background:#FFF9F9;border:1px solid var(--line);border-radius:12px;padding:10px;margin-bottom:8px">
    @forelse($chatList as $msg)
      @php
        $senderRole = strtolower((string) ($msg->sender_role ?? 'pelanggan'));
        $roleClass = match(true) {
          $senderRole === 'rider' => 'is-rider',
          in_array($senderRole, ['admin', 'kasir'], true) => 'is-admin',
          default => '',
        };

        $waktuLabel = isset($jam) && is_callable($jam)
          ? $jam($msg->dikirim_at)
          : (is_numeric($msg->dikirim_at) ? date('H:i', (int) floor($msg->dikirim_at / 1000)) : '');
      @endphp
      <div class="ku-chat-msg {{ $roleClass }}">
        <div style="display:flex;justify-content:space-between;gap:8px;font-size:11px;color:var(--mute);margin-bottom:2px">
          <b>{{ $msg->sender_name }} ({{ strtoupper($senderRole) }})</b>
          <span>{{ $waktuLabel }}</span>
        </div>
        <div style="font-size:13.5px;color:var(--ink);white-space:pre-line">{{ $msg->pesan }}</div>
      </div>
    @empty
      <div class="osub" style="text-align:center;padding:10px 0">Belum ada pesan pada order ini.</div>
    @endforelse
  </div>

  <form method="POST" action="{{ route('orders.chat.store', $foundOrOrder->id) }}">
    @csrf
    <input type="hidden" name="kode_lacak" value="{{ $foundOrOrder->kode }}">
    <div class="row2">
      <input name="pesan" required maxlength="1000" autocomplete="off" placeholder="{{ $chatPlaceholder }}">
      <button type="submit" class="btn b-pri b-sm">Kirim</button>
    </div>
  </form>
</div>

<script>
(function () {
  const box = document.getElementById('chatBoxList-{{ $foundOrOrder->id }}');
  if (box) {
    box.scrollTop = box.scrollHeight;
  }
})();
</script>