@php
  $chatList = ($messagesByOrder ?? collect())->get($foundOrOrder->id, collect());
@endphp

<div style="margin-top:12px;padding-top:12px;border-top:1.5px solid var(--line)">
  <div style="font-size:12px;font-weight:800;text-transform:uppercase;color:var(--brand-d);margin-bottom:8px">
    💬 Chat Customer & Rider ({{ $chatList->count() }})
  </div>

  <div style="max-height:220px;overflow-y:auto;background:#FFF9F9;border:1px solid var(--line);border-radius:12px;padding:10px;margin-bottom:8px">
    @forelse($chatList as $msg)
      @php
        $isRiderMsg = $msg->sender_role === 'rider';
      @endphp
      <div style="margin-bottom:8px;padding:8px 10px;border-radius:10px;background:{{ $isRiderMsg ? '#FFEEEE' : '#FFFFFF' }};border:1px solid {{ $isRiderMsg ? '#FFC9C9' : 'var(--line)' }}">
        <div style="display:flex;justify-content:space-between;gap:8px;font-size:11px;color:var(--mute);margin-bottom:2px">
          <b>{{ $msg->sender_name }} ({{ strtoupper($msg->sender_role) }})</b>
          <span>{{ $jam($msg->dikirim_at) }}</span>
        </div>
        <div style="font-size:13.5px;color:var(--ink);white-space:pre-line">{{ $msg->pesan }}</div>
      </div>
    @empty
      <div class="osub" style="text-align:center;padding:10px 0">Belum ada pesan pada order ini.</div>
    @endforelse
  </div>

  <form method="POST" action="{{ route('orders.chat.store', $foundOrOrder->id) }}">
    @csrf
    @if(!$user)
      <input type="hidden" name="kode_lacak" value="{{ $foundOrOrder->kode }}">
    @endif
    <div class="row2">
      <input name="pesan" required maxlength="1000" placeholder="Tulis pesan ke {{ $role === 'rider' ? 'customer' : 'rider' }}...">
      <button type="submit" class="btn b-pri b-sm">Kirim</button>
    </div>
  </form>
</div>