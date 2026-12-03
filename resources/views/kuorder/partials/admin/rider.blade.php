@forelse($riders as $r)
  @php $s = $saldosRider[(int) $r->id] ?? ['cod' => 0, 'ong' => 0, 'hak' => 0, 'net' => 0, 'n' => 0]; @endphp
  <div class="card">
    <div class="ohead">
      <div><div class="oid"><span class="dot {{ $r->online ? 'on' : '' }}"></span>{{ $r->nama }}</div><div class="osub">{{ $r->kendaraan }} · {{ $r->plat }} · {{ $r->area }} · {{ $r->hp }}</div></div>
      <span class="pill {{ $r->online ? 's-selesai' : 'p-gr' }}">{{ $r->online ? 'Online' : 'Offline' }}</span>
    </div>
    <div class="kv"><span>Saldo setoran</span><span>{{ $rp(abs($s['net'])) }} ({{ $s['n'] }} order)</span></div>
    @if($s['n'] > 0)
      <form method="POST" action="{{ route('setoran.store') }}" style="margin-top:8px">
        @csrf
        <input type="hidden" name="rider_id" value="{{ $r->id }}">
        <button class="btn b-pri b-sm">Catat setoran</button>
      </form>
    @endif
  </div>
@empty
  <div class="card empty"><h3>Belum ada rider</h3></div>
@endforelse