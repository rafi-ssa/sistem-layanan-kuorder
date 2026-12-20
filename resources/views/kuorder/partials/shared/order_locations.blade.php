@php
    $showContacts = $showContacts ?? false;

    $buildMapsUrl = static function (?string $mapsUrl, $lat, $lng, ?string $alamat, ?string $area): string {
        if (! empty($mapsUrl)) {
            return $mapsUrl;
        }
        if (! is_null($lat) && $lat !== '' && ! is_null($lng) && $lng !== '') {
            return 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng;
        }
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim(($alamat ?? '') . ' ' . ($area ?? '')));
    };

    $jemputList = is_array($o->titik_jemput_efektif ?? null) && count($o->titik_jemput_efektif) > 0
        ? $o->titik_jemput_efektif
        : (is_array($o->titik_jemput_list ?? null) ? $o->titik_jemput_list : []);

    $tujuanList = is_array($o->alamat_tujuan_efektif ?? null) && count($o->alamat_tujuan_efektif) > 0
        ? $o->alamat_tujuan_efektif
        : (is_array($o->alamat_tujuan_list ?? null) ? $o->alamat_tujuan_list : []);

    $pMapsUrl = $buildMapsUrl(
        $o->pengirim_maps_url ?? null,
        $o->pengirim_lat ?? null,
        $o->pengirim_lng ?? null,
        $o->pengirim_alamat ?? '',
        $o->pengirim_area ?? ''
    );

    $rMapsUrl = $buildMapsUrl(
        $o->penerima_maps_url ?? null,
        $o->penerima_lat ?? null,
        $o->penerima_lng ?? null,
        $o->penerima_alamat ?? '',
        $o->penerima_area ?? ''
    );

    $hasTitik = ! empty($o->titik_tambahan) || ! empty($o->titik_alamat) || ! empty($o->titik_maps_url);
    $tMapsUrl = $hasTitik
        ? $buildMapsUrl(
            $o->titik_maps_url ?? null,
            $o->titik_lat ?? null,
            $o->titik_lng ?? null,
            $o->titik_alamat ?? '',
            $o->penerima_area ?? ''
        )
        : null;
@endphp

<div class="locs" style="margin-top:8px">
    <div class="loc-item">
        <div class="k">Jemput · {{ $o->pengirim_area }}{{ count($jemputList) > 1 ? ' (' . count($jemputList) . ' titik)' : '' }}</div>
        <div class="v">{{ $o->pengirim_alamat }}</div>
        @if($showContacts)
            <div class="osub">{{ $o->pengirim_nama }} · {{ $o->pengirim_hp }}</div>
        @endif
        @if(! empty($o->pengirim_alamat) || ! empty($o->pengirim_maps_url) || (! is_null($o->pengirim_lat) && ! is_null($o->pengirim_lng)))
            <div class="osub"><a href="{{ $pMapsUrl }}" target="_blank" rel="noopener">📍 Buka Maps Jemput</a></div>
        @endif

        @if(count($jemputList) > 1)
            <div class="osub" style="margin-top:4px;padding-left:8px;border-left:2px solid var(--line,#e2e8f0)">
                @foreach($jemputList as $idx => $pt)
                    @php
                        $ptUrl = $buildMapsUrl(
                            $pt['maps_url'] ?? null,
                            $pt['lat'] ?? null,
                            $pt['lng'] ?? null,
                            $pt['alamat'] ?? '',
                            $pt['area'] ?? ($o->pengirim_area ?? '')
                        );
                    @endphp
                    <div>
                        <b>Jemput #{{ $idx + 1 }}:</b> {{ $pt['area'] ?? '' }} — {{ $pt['alamat'] ?? '' }}
                        @if($showContacts && ! empty($pt['hp'])) ({{ $pt['hp'] }}) @endif
                        @if(! empty($pt['alamat']) || ! empty($pt['maps_url']) || (! is_null($pt['lat'] ?? null) && ! is_null($pt['lng'] ?? null)))
                            · <a href="{{ $ptUrl }}" target="_blank" rel="noopener">Maps</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if($hasTitik)
        <div class="loc-item">
            <div class="k">Titik Tambahan</div>
            <div class="v">{{ $o->titik_alamat ?: '-' }}</div>
            @if($showContacts && ! empty($o->titik_kontak))
                <div class="osub">{{ $o->titik_kontak }}</div>
            @endif
            @if($tMapsUrl)
                <div class="osub"><a href="{{ $tMapsUrl }}" target="_blank" rel="noopener">📍 Buka Maps Titik Tambahan</a></div>
            @endif
        </div>
    @endif

    <div class="loc-item">
        <div class="k">Antar · {{ $o->penerima_area }}{{ count($tujuanList) > 1 ? ' (' . count($tujuanList) . ' titik)' : '' }}</div>
        <div class="v">{{ $o->penerima_alamat }}</div>
        @if($showContacts)
            <div class="osub">{{ $o->penerima_nama }} · {{ $o->penerima_hp }}</div>
        @endif
        @if(! empty($o->penerima_alamat) || ! empty($o->penerima_maps_url) || (! is_null($o->penerima_lat) && ! is_null($o->penerima_lng)))
            <div class="osub"><a href="{{ $rMapsUrl }}" target="_blank" rel="noopener">📍 Buka Maps Antar</a></div>
        @endif

        @if(count($tujuanList) > 1)
            <div class="osub" style="margin-top:4px;padding-left:8px;border-left:2px solid var(--line,#e2e8f0)">
                @foreach($tujuanList as $idx => $pt)
                    @php
                        $ptUrl = $buildMapsUrl(
                            $pt['maps_url'] ?? null,
                            $pt['lat'] ?? null,
                            $pt['lng'] ?? null,
                            $pt['alamat'] ?? '',
                            $pt['area'] ?? ($o->penerima_area ?? '')
                        );
                    @endphp
                    <div>
                        <b>Antar #{{ $idx + 1 }}:</b> {{ $pt['area'] ?? '' }} — {{ $pt['alamat'] ?? '' }}
                        @if($showContacts && (! empty($pt['nama']) || ! empty($pt['hp'])))
                            ({{ trim(($pt['nama'] ?? '') . ' ' . ($pt['hp'] ?? '')) }})
                        @endif
                        @if(! empty($pt['alamat']) || ! empty($pt['maps_url']) || (! is_null($pt['lat'] ?? null) && ! is_null($pt['lng'] ?? null)))
                            · <a href="{{ $ptUrl }}" target="_blank" rel="noopener">Maps</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if($showContacts && (! empty($o->nama_pemesan) || ! empty($o->hp_pemesan) || ! empty($o->email_pemesan) || ! empty($o->catatan_pemesan)))
        <div class="loc-item">
            <div class="k">Pemesan</div>
            <div class="v">
                {{ $o->nama_pemesan ?: '-' }}
                @if(! empty($o->hp_pemesan)) · {{ $o->hp_pemesan }} @endif
                @if(! empty($o->email_pemesan)) · {{ $o->email_pemesan }} @endif
            </div>
            @if(! empty($o->catatan_pemesan))
                <div class="osub">{{ $o->catatan_pemesan }}</div>
            @endif
        </div>
    @endif
</div>
