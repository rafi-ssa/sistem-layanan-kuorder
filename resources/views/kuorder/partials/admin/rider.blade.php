<style>
  .doc-summary-card { margin-bottom: 10px; }
  .doc-meta-row { margin-top: 8px; }
  .doc-badge-group {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    justify-content: flex-end;
  }
  .doc-detail-row { margin-top: 8px; }
  .doc-links-row { margin-top: 6px; }
  .doc-note-row { margin-top: 4px; }
  .doc-alert-ditahan {
    margin-top: 4px;
    color: #991b1b;
    font-weight: 500;
  }
  .doc-alert-peringatan {
    margin-top: 4px;
    color: #92400e;
    font-weight: 500;
  }
  .doc-saldo-row { margin-top: 8px; }
  .doc-setoran-form { margin-top: 8px; }
  .doc-verify-form {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px solid var(--line);
  }
  .doc-verify-btn { margin-top: 8px; }
</style>

@php
  $riderList = $riders instanceof \Illuminate\Support\Collection ? $riders->values() : collect($riders ?? []);

  $evaluatedRows = $riderList->map(function ($r) {
      $eval = method_exists($r, 'evaluasiDokumen')
          ? $r->evaluasiDokumen()
          : ['status' => 'aman', 'ditahan' => false, 'peringatan' => false, 'items' => []];

      return [
          'rider' => $r,
          'eval' => $eval,
      ];
  });

  $ditahanCount = $evaluatedRows->where('eval.ditahan', true)->count();
  $peringatanCount = $evaluatedRows->filter(fn ($row) => ! $row['eval']['ditahan'] && $row['eval']['peringatan'])->count();
  $amanCount = $evaluatedRows->filter(fn ($row) => ! $row['eval']['ditahan'] && ! $row['eval']['peringatan'])->count();
@endphp

@if($riderList->isNotEmpty())
  <div class="card doc-summary-card">
    <div class="oid">📋 Status Dokumen Rider (SIM & STNK)</div>
    <div class="osub">Peringatan mulai H-30 hari · Akun ditahan otomatis mulai H-7 hari atau sudah lewat masa berlaku.</div>
    <div class="meta doc-meta-row">
      <span class="pill p-wa">⛔ Ditahan: {{ $ditahanCount }}</span>
      <span class="pill p-wa">⚠️ Peringatan H-30: {{ $peringatanCount }}</span>
      <span class="pill p-gr">✅ Aman: {{ $amanCount }}</span>
    </div>
  </div>
@endif

@forelse($evaluatedRows as $row)
  @php
    $r = $row['rider'];
    $eval = $row['eval'];
    $s = $saldosRider[(int) $r->id] ?? ['cod' => 0, 'ong' => 0, 'hak' => 0, 'net' => 0, 'n' => 0];
    $simItem = collect($eval['items'] ?? [])->firstWhere('dokumen', 'SIM');
    $stnkItem = collect($eval['items'] ?? [])->firstWhere('dokumen', 'STNK');
    $net = (int) ($s['net'] ?? 0);
    $jumlahOrder = (int) ($s['n'] ?? $s['jumlah_order'] ?? 0);
    $verStatus = $r->status_dokumen ?? 'menunggu';
  @endphp

  <div class="card">
    <div class="ohead">
      <div>
        <div class="oid">
          <span class="dot {{ $r->online ? 'on' : '' }}"></span>{{ $r->nama }}
        </div>
        <div class="osub">
          {{ $r->kendaraan }} · {{ $r->plat }} · {{ $r->area }} · {{ $r->hp }}
        </div>
      </div>

      <div class="doc-badge-group">
        @if($verStatus === 'terverifikasi')
          <span class="pill p-gr">✔ Terverifikasi</span>
        @elseif($verStatus === 'ditolak')
          <span class="pill p-wa">✖ Ditolak</span>
        @else
          <span class="pill p-wa">⏳ Menunggu Cek</span>
        @endif

        @if($eval['ditahan'])
          <span class="pill p-wa">⛔ Ditahan</span>
        @elseif($eval['peringatan'])
          <span class="pill p-wa">⚠️ H-30</span>
        @else
          <span class="pill p-gr">✅ Dokumen Aman</span>
        @endif

        <span class="pill {{ $r->online ? 's-selesai' : 'p-gr' }}">
          {{ $r->online ? 'Online' : 'Offline' }}
        </span>
      </div>
    </div>

    <div class="osub doc-detail-row">
      <b>NIK:</b> {{ $r->nik_ktp ?: '-' }} ·
      <b>SIM ({{ $r->no_sim ?: '-' }}):</b>
      @if($r->sim_berlaku_sampai)
        s.d. {{ $r->sim_berlaku_sampai->format('d/m/Y') }}
        @if($simItem && !is_null($simItem['sisa_hari']))
          ({{ $simItem['sisa_hari'] < 0 ? 'lewat ' . abs($simItem['sisa_hari']) . ' hr' : 'sisa ' . $simItem['sisa_hari'] . ' hr' }})
        @endif
      @else
        belum diisi
      @endif
      ·
      <b>STNK ({{ $r->no_stnk ?: '-' }}):</b>
      @if($r->stnk_berlaku_sampai)
        s.d. {{ $r->stnk_berlaku_sampai->format('d/m/Y') }}
        @if($stnkItem && !is_null($stnkItem['sisa_hari']))
          ({{ $stnkItem['sisa_hari'] < 0 ? 'lewat ' . abs($stnkItem['sisa_hari']) . ' hr' : 'sisa ' . $stnkItem['sisa_hari'] . ' hr' }})
        @endif
      @else
        belum diisi
      @endif
    </div>

    <div class="osub doc-links-row">
      <b>Foto Dokumen:</b>
      @if(!empty($r->foto_ktp))
        <a href="{{ asset('storage/' . $r->foto_ktp) }}" target="_blank" rel="noopener">Lihat KTP</a>
      @else
        <span>KTP belum ada</span>
      @endif
      ·
      @if(!empty($r->foto_sim))
        <a href="{{ asset('storage/' . $r->foto_sim) }}" target="_blank" rel="noopener">Lihat SIM</a>
      @else
        <span>SIM belum ada</span>
      @endif
      ·
      @if(!empty($r->foto_stnk))
        <a href="{{ asset('storage/' . $r->foto_stnk) }}" target="_blank" rel="noopener">Lihat STNK</a>
      @else
        <span>STNK belum ada</span>
      @endif
    </div>

    @if(!empty($r->catatan_dokumen))
      <div class="osub doc-note-row">
        <b>Catatan Rider:</b> {{ $r->catatan_dokumen }}
      </div>
    @endif

    @if(!empty($r->catatan_admin_dokumen))
      <div class="osub doc-note-row">
        <b>Catatan Admin:</b> {{ $r->catatan_admin_dokumen }}
      </div>
    @endif

    @foreach(($eval['items'] ?? []) as $docAlert)
      @if($docAlert['level'] !== 'aman')
        <div class="osub {{ $docAlert['level'] === 'ditahan' ? 'doc-alert-ditahan' : 'doc-alert-peringatan' }}">
          {{ $docAlert['pesan'] }}
        </div>
      @endif
    @endforeach

    <div class="kv doc-saldo-row">
      <span>{{ $net >= 0 ? 'Saldo harus disetor' : 'Kantor bayar ke rider' }}</span>
      <span>{{ $rp(abs($net)) }} ({{ $jumlahOrder }} order)</span>
    </div>

    @if($jumlahOrder > 0)
      <form method="POST" action="{{ route('setoran.store') }}" class="doc-setoran-form">
        @csrf
        <input type="hidden" name="rider_id" value="{{ $r->id }}">
        <button class="btn b-pri b-sm">Catat setoran</button>
      </form>
    @endif

    <form method="POST" action="{{ route('admin.riders.verifikasi_dokumen', $r->id) }}" class="doc-verify-form">
      @csrf
      <div class="row2">
        <div>
          <label>Verifikasi KTP / SIM / STNK</label>
          <select name="status_dokumen" required>
            <option value="menunggu" {{ $verStatus === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
            <option value="terverifikasi" {{ $verStatus === 'terverifikasi' ? 'selected' : '' }}>Terverifikasi</option>
            <option value="ditolak" {{ $verStatus === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
          </select>
        </div>
        <div>
          <label>Catatan Admin</label>
          <input type="text" name="catatan_admin_dokumen" value="{{ old('catatan_admin_dokumen', $r->catatan_admin_dokumen ?? '') }}" maxlength="500" placeholder="Misal: Foto SIM buram, upload ulang">
        </div>
      </div>
      <button type="submit" class="btn b-ghost b-sm doc-verify-btn">Simpan Verifikasi & Catatan</button>
    </form>
  </div>
@empty
  <div class="card empty"><h3>Belum ada rider</h3></div>
@endforelse