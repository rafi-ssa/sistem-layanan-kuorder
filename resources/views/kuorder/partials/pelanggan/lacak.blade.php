<div class="card">
  <div class="oid">📍 Lacak Pesanan</div>
  <div class="osub">Masukkan kode order Anda untuk melihat status dan chat dengan rider/admin.</div>

  <form method="GET" action="{{ route('kuorder.app') }}" style="margin-top:10px">
    <input type="hidden" name="tab" value="lacak">
    <div class="row2">
      <input type="text" name="kode" value="{{ $kodeCari ?? '' }}" placeholder="Contoh: KU1A2B3C" maxlength="20" style="text-transform:uppercase">
      <button type="submit" class="btn b-pri b-sm">Cari</button>
    </div>
  </form>
</div>

@if(($kodeCari ?? '') !== '')
  @if($trackedOrder ?? null)
    @php $o = $trackedOrder; @endphp
    <div class="card">
      <div class="ohead">
        <div>
          <div class="oid">{{ $o->kode }}</div>
          <div class="osub">{{ $tgl($o->dibuat) }} {{ $jam($o->dibuat) }} · {{ strtoupper($o->layanan ?? 'reguler') }} · {{ $o->jarak_km ?? 0 }} km</div>
        </div>
        <div class="fare">{{ $rp($o->ongkir) }}</div>
      </div>

      @include('kuorder.partials.shared.order_locations', ['o' => $o, 'showContacts' => false])

      <div class="meta">
        <span class="pill s-{{ $o->status }}">{{ $statusMap[$o->status] ?? $o->status }}</span>
        @if($o->rider_id)
          <span class="pill p-gr">🛵 {{ $riderNama($o->rider_id) }}</span>
        @endif
      </div>

      @include('kuorder.partials.shared.rider_live_location', ['o' => $o])

      @if($o->rider_id && ($assignedRider = $riders->get($o->rider_id)))
        @include('kuorder.partials.shared.rider_profile_card', ['riderObj' => $assignedRider])
      @endif

      @include('kuorder.partials.shared.chat_box', [
        'order' => $o,
        'messages' => ($messagesByOrder[$o->id] ?? collect()),
        'kodeLacak' => $o->kode,
      ])
    </div>
  @else
    <div class="card empty">
      <h3>Kode order tidak ditemukan</h3>
      <p class="osub">Pastikan kode lacak yang Anda masukkan sudah benar.</p>
    </div>
  @endif
@endif