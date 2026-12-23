@php
  $docEval = ($riderMe && method_exists($riderMe, 'evaluasiDokumen'))
    ? $riderMe->evaluasiDokumen()
    : ['status' => 'aman', 'ditahan' => false, 'peringatan' => false, 'items' => []];

  $verStatus = $riderMe->status_dokumen ?? 'menunggu';
  $catatanAdmin = $riderMe->catatan_admin_dokumen ?? null;

  $formatDateInput = static function ($value): string {
      if (empty($value)) {
          return '';
      }
      if ($value instanceof \DateTimeInterface) {
          return $value->format('Y-m-d');
      }
      try {
          return \Illuminate\Support\Carbon::parse((string) $value)->format('Y-m-d');
      } catch (\Throwable) {
          return '';
      }
  };

  $docUrl = static function (?string $path): ?string {
      if (empty($path)) {
          return null;
      }
      return filter_var($path, FILTER_VALIDATE_URL) ? $path : asset('storage/' . ltrim($path, '/'));
  };
@endphp

@if($riderMe)
  @if($verStatus === 'ditolak')
    <div class="card" style="border-color:#dc2626;background:#fef2f2;margin-bottom:10px">
      <div class="oid" style="color:#991b1b">✖ Verifikasi Dokumen Ditolak Admin</div>
      <div class="osub" style="color:#7f1d1d;margin-top:4px">
        {{ $catatanAdmin ?: 'Dokumen Anda ditolak oleh admin. Silakan perbarui data atau foto dokumen lalu simpan kembali.' }}
      </div>
    </div>
  @elseif($verStatus === 'terverifikasi')
    <div class="card" style="border-color:#16a34a;background:#f0fdf4;margin-bottom:10px">
      <div class="oid" style="color:#166534">✔ Dokumen Terverifikasi Admin</div>
      <div class="osub" style="color:#14532d;margin-top:4px">
        {{ $catatanAdmin ?: 'Data dan dokumen identitas/kendaraan Anda telah diverifikasi.' }}
      </div>
    </div>
  @else
    <div class="card" style="border-color:#d97706;background:#fffbeb;margin-bottom:10px">
      <div class="oid" style="color:#92400e">⏳ Status Verifikasi Dokumen: Menunggu Pengecekan Admin</div>
      <div class="osub" style="color:#78350f;margin-top:4px">
        {{ $catatanAdmin ?: 'Dokumen Anda sedang menunggu pengecekan admin.' }}
      </div>
    </div>
  @endif
@endif

@if($riderMe && !empty($docEval['items']))
  @foreach($docEval['items'] as $item)
    @if(($item['level'] ?? '') === 'ditahan')
      <div class="card" style="border-color:#dc2626;background:#fef2f2;margin-bottom:10px">
        <div class="oid" style="color:#991b1b">⛔ Akun Ditahan Sementara — {{ $item['dokumen'] ?? 'Dokumen' }}</div>
        <div class="osub" style="color:#7f1d1d;margin-top:4px">{{ $item['pesan'] ?? '' }}</div>
      </div>
    @elseif(($item['level'] ?? '') === 'peringatan')
      <div class="card" style="border-color:#d97706;background:#fffbeb;margin-bottom:10px">
        <div class="oid" style="color:#92400e">⚠️ Peringatan Masa Berlaku — {{ $item['dokumen'] ?? 'Dokumen' }}</div>
        <div class="osub" style="color:#78350f;margin-top:4px">{{ $item['pesan'] ?? '' }}</div>
      </div>
    @endif
  @endforeach
@endif

<div class="card">
  <div class="ohead">
    <div>
      <div class="oid">🪪 Profil &amp; Dokumen Rider</div>
      <div class="osub">
        Lengkapi data diri, KTP, SIM, dan STNK. Peringatan muncul H-30 hari; akun ditahan otomatis mulai H-7 hari sebelum masa berlaku habis.
      </div>
    </div>
    @if($riderMe)
      <span class="pill {{ !empty($docEval['ditahan']) ? 'p-wa' : ($riderMe->online ? 'p-gr' : 'p-gy') }}">
        {{ !empty($docEval['ditahan']) ? 'Ditahan' : ($riderMe->online ? 'Online' : 'Offline') }}
      </span>
    @endif
  </div>

  @if($errors->any())
    <div class="card" style="border-color:#dc2626;background:#fef2f2;margin-top:10px">
      <div class="osub" style="color:#991b1b">
        @foreach($errors->all() as $err)
          <div>• {{ $err }}</div>
        @endforeach
      </div>
    </div>
  @endif

  @if($riderMe)
    <div class="kv" style="margin-top:8px">
      <span>Status verifikasi admin</span>
      <span>
        @if($verStatus === 'terverifikasi')
          Terverifikasi
        @elseif($verStatus === 'ditolak')
          Ditolak
        @else
          Menunggu
        @endif
      </span>
    </div>
    @if(!empty($catatanAdmin))
      <div class="osub" style="margin-top:4px">
        <b>Catatan Admin:</b> {{ $catatanAdmin }}
      </div>
    @endif

    <form method="POST" action="{{ route('rider.online') }}" style="margin-top:10px">
      @csrf
      <button type="submit" class="btn {{ $riderMe->online ? 'b-ghost' : 'b-pri' }} b-sm" style="width:100%" @disabled(!empty($docEval['ditahan']))>
        @if(!empty($docEval['ditahan']))
          Status Online Dikunci (Dokumen &le; 7 Hari / Habis)
        @elseif($riderMe->online)
          Ubah ke Offline
        @else
          Ubah ke Online
        @endif
      </button>
    </form>
  @endif

  <form method="POST" action="{{ route('rider.profile') }}" enctype="multipart/form-data" style="margin-top:12px">
    @csrf

    <div class="row2">
      <div>
        <label>Nama Lengkap</label>
        <input type="text" name="nama" value="{{ old('nama', $riderMe->nama ?? (auth()->user()->name ?? '')) }}" required>
      </div>
      <div>
        <label>No. HP / WhatsApp</label>
        <input type="text" name="hp" value="{{ old('hp', $riderMe->hp ?? '') }}" required>
      </div>
    </div>

    <div class="row2" style="margin-top:8px">
      <div>
        <label>Kendaraan</label>
        @php $kendaraanVal = old('kendaraan', $riderMe->kendaraan ?? 'Motor'); @endphp
        <select name="kendaraan" required>
          <option value="Motor" @selected($kendaraanVal === 'Motor')>Motor</option>
          <option value="Mobil" @selected($kendaraanVal === 'Mobil')>Mobil</option>
        </select>
      </div>
      <div>
        <label>No. Plat Kendaraan</label>
        <input type="text" name="plat" value="{{ old('plat', $riderMe->plat ?? '') }}" placeholder="Contoh: DA 4521 BJB" style="text-transform:uppercase">
      </div>
    </div>

    <div style="margin-top:8px">
      <label>Area Operasional</label>
      <input type="text" name="area" value="{{ old('area', $riderMe->area ?? '') }}" placeholder="Contoh: Banjarbaru / Martapura" required>
    </div>

    <hr style="margin:14px 0;border:0;border-top:1px solid var(--line)">
    <div class="oid" style="font-size:13px">Dokumen Identitas &amp; Kendaraan</div>

    <div class="row2" style="margin-top:8px">
      <div>
        <label>NIK KTP</label>
        <input type="text" name="nik_ktp" value="{{ old('nik_ktp', $riderMe->nik_ktp ?? '') }}" maxlength="32" placeholder="16 digit NIK">
      </div>
      <div>
        <label>Foto KTP</label>
        <input type="file" name="foto_ktp" accept="image/*" capture="environment">
        @if($url = $docUrl($riderMe->foto_ktp ?? null))
          <div class="osub" style="margin-top:4px">
            <a href="{{ $url }}" target="_blank" rel="noopener">Lihat Foto KTP</a>
          </div>
        @endif
      </div>
    </div>

    <div class="row2" style="margin-top:8px">
      <div>
        <label>No. SIM</label>
        <input type="text" name="no_sim" value="{{ old('no_sim', $riderMe->no_sim ?? '') }}" maxlength="32" placeholder="Nomor SIM">
      </div>
      <div>
        <label>Golongan / Jenis SIM</label>
        <input type="text" name="jenis_sim" value="{{ old('jenis_sim', $riderMe->jenis_sim ?? 'C') }}" maxlength="16" placeholder="Contoh: C">
      </div>
    </div>

    <div class="row2" style="margin-top:8px">
      <div>
        <label>SIM Berlaku Sampai</label>
        <input type="date" name="sim_berlaku_sampai" value="{{ old('sim_berlaku_sampai', $formatDateInput($riderMe->sim_berlaku_sampai ?? null)) }}">
      </div>
      <div>
        <label>Foto SIM</label>
        <input type="file" name="foto_sim" accept="image/*" capture="environment">
        @if($url = $docUrl($riderMe->foto_sim ?? null))
          <div class="osub" style="margin-top:4px">
            <a href="{{ $url }}" target="_blank" rel="noopener">Lihat Foto SIM</a>
          </div>
        @endif
      </div>
    </div>

    <div class="row2" style="margin-top:8px">
      <div>
        <label>No. STNK</label>
        <input type="text" name="no_stnk" value="{{ old('no_stnk', $riderMe->no_stnk ?? '') }}" maxlength="40" placeholder="Nomor STNK">
      </div>
      <div>
        <label>STNK Berlaku Sampai</label>
        <input type="date" name="stnk_berlaku_sampai" value="{{ old('stnk_berlaku_sampai', $formatDateInput($riderMe->stnk_berlaku_sampai ?? null)) }}">
      </div>
    </div>

    <div style="margin-top:8px">
      <label>Foto STNK</label>
      <input type="file" name="foto_stnk" accept="image/*" capture="environment">
      @if($url = $docUrl($riderMe->foto_stnk ?? null))
        <div class="osub" style="margin-top:4px">
          <a href="{{ $url }}" target="_blank" rel="noopener">Lihat Foto STNK</a>
        </div>
      @endif
    </div>

    <div style="margin-top:8px">
      <label>Catatan Dokumen (opsional)</label>
      <input type="text" name="catatan_dokumen" value="{{ old('catatan_dokumen', $riderMe->catatan_dokumen ?? '') }}" maxlength="255" placeholder="Misal: Sedang perpanjangan SIM/STNK">
    </div>

    <button type="submit" class="btn b-pri b-sm" style="margin-top:12px;width:100%">Simpan Profil &amp; Dokumen</button>
  </form>
</div>