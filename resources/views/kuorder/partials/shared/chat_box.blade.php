@php
  $chatOrder = $foundOrOrder ?? $order ?? null;
  $chatMessages = $messages ?? ($chatOrder && isset($messagesByOrder) ? ($messagesByOrder[$chatOrder->id] ?? collect()) : collect());
  $chatKodeLacak = $kodeLacak ?? ($chatOrder->kode ?? '');
  $chatRoute = \Illuminate\Support\Facades\Route::has('orders.chat.store')
    ? route('orders.chat.store', $chatOrder->id)
    : url('/orders/' . $chatOrder->id . '/chat');
@endphp

@if($chatOrder)
  <div class="chat-box" style="margin-top:12px;padding-top:10px;border-top:1px solid var(--line)">
    <div class="oid" style="font-size:13px">💬 Chat Order {{ $chatOrder->kode }}</div>

    <div class="chat-list" style="margin-top:8px;display:flex;flex-direction:column;gap:6px;max-height:240px;overflow-y:auto">
      @forelse($chatMessages as $msg)
        <div style="padding:8px 10px;border-radius:10px;background:#f8fafc;border:1px solid var(--line)">
          <div style="display:flex;justify-content:space-between;gap:8px;font-size:12px">
            <strong>{{ $msg->sender_name }}</strong>
            <span class="osub">
              {{ strtoupper($msg->sender_role ?? 'user') }}
              @if(!empty($msg->dikirim_at) && isset($jam))
                · {{ $jam($msg->dikirim_at) }}
              @endif
            </span>
          </div>
          <div style="margin-top:4px;font-size:13px;white-space:pre-line">{{ $msg->pesan }}</div>
        </div>
      @empty
        <div class="osub">Belum ada pesan pada order ini.</div>
      @endforelse
    </div>

    <form method="POST" action="{{ $chatRoute }}" style="margin-top:8px">
      @csrf
      <input type="hidden" name="kode_lacak" value="{{ $chatKodeLacak }}">
      <div class="row2">
        <input type="text" name="pesan" maxlength="1000" required placeholder="Tulis pesan...">
        <button type="submit" class="btn b-pri b-sm">Kirim</button>
      </div>
    </form>
  </div>
@endif