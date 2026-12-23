<?php

namespace App\Services;

use App\Models\Setting;

class TariffCalculatorService
{
    public function hitungOngkir(Setting $setting, array $data): int
    {
        $layanan = (string) ($data['layanan'] ?? 'reguler');
        $isExpress = in_array($layanan, ['express', 'express_belanja'], true);
        $isBelanja = in_array($layanan, ['express_belanja', 'shop'], true);

        $jarakKm = max(0.0, (float) ($data['jarak_km'] ?? 0));
        $kmBulat = $jarakKm > 0 ? (int) ceil($jarakKm - 1e-9) : 0;

        // 1. Tarif dasar jarak: Reguler == Shopping, Express == Express Shopping
        $total = $this->tarifJarak($setting, $kmBulat, $isExpress);

        // 2. Biaya beban per paket: disamakan per tier (Reguler == Shopping, Express == Express Shopping)
        $weights = $this->parseWeights((string) ($data['berat_list'] ?? '1'));
        $wFree = max(0, (int) ($setting->w_free ?? 10));
        $wStep = max(1, (int) ($setting->w_step ?? 5));
        $wFee = max(0, (int) ($setting->w_fee ?? 3000));
        $wNext = max(0, (int) ($setting->w_next ?? 3000));

        $tier = static function (int $w) use ($wFree, $wStep, $wFee): int {
            if ($w <= $wFree) {
                return 0;
            }

            return (int) ceil(($w - $wFree) / $wStep) * $wFee;
        };

        $nextFee = static function (int $w) use ($wStep, $wNext): int {
            return (int) ceil($w / $wStep) * $wNext;
        };

        foreach ($weights as $idx => $w) {
            if ($isExpress) {
                $freePair = $idx < 2 && count($weights) >= 2 && (($weights[0] + $weights[1]) <= $wFree);
                if (! $freePair) {
                    $total += $tier($w);
                }
            } else {
                // Reguler & Shopping sama
                $total += $idx === 0 ? $tier($w) : $nextFee($w);
            }
        }

        // 3. Biaya item belanja di atas batas gratis (khusus Shopping / Express Shopping)
        if ($isBelanja) {
            $lines = preg_split('/\r\n|\r|\n/', (string) ($data['daftar_belanja'] ?? '')) ?: [];
            $items = count(array_filter(array_map('trim', $lines), static fn (string $s): bool => $s !== ''));
            $iFree = max(0, (int) ($setting->i_free ?? 5));
            $iFee = max(0, (int) ($setting->i_fee ?? 500));
            $total += max(0, $items - $iFree) * $iFee;
        }

        // 4. Extra stops:
        // - Shopping / Express Shopping: maks. 2 titik belanja, 1 tujuan
        // - Reguler / Express: (maks. 2 jemput & 1 tujuan) ATAU (1 jemput & banyak tujuan)
        $jemputList = is_array($data['titik_jemput_list'] ?? null) ? $data['titik_jemput_list'] : [];
        $tujuanList = is_array($data['alamat_tujuan_list'] ?? null) ? $data['alamat_tujuan_list'] : [];

        $jemputCount = count($jemputList);
        $tujuanCount = count($tujuanList);

        if ($isBelanja) {
            $extraJemput = min(1, max(0, $jemputCount - 1));
            $extraTujuan = 0;
        } else {
            $extraJemput = max(0, $jemputCount - 1);
            $extraTujuan = max(0, $tujuanCount - 1);
        }

        $extraStops = isset($data['extra_stops'])
            ? max(0, (int) $data['extra_stops'])
            : ($extraJemput + $extraTujuan);

        if ($extraStops > 0) {
            $total += $extraStops * $this->tarifExtraStop($setting, $layanan);
        } elseif (! empty($data['titik_tambahan'])) {
            $total += $this->tarifExtraStop($setting, $layanan);
        }

        // 5. Tambahan jarak titik tambahan jika diisi
        $titikKm = max(0.0, (float) ($data['titik_km'] ?? 0));
        if ($titikKm > 0) {
            $titikKmBulat = (int) ceil($titikKm - 1e-9);
            $perKm = $isExpress
                ? (int) ($setting->je_per ?? 2500)
                : (int) ($setting->rg_pk_per ?? $setting->jr_mid ?? 500);
            $total += $titikKmBulat * max(0, $perKm);
        }

        // Biaya khusus kue & kaca dinonaktifkan sesuai kesepakatan
        return max(0, (int) round($total));
    }

    private function tarifJarak(Setting $setting, int $km, bool $isExpress): int
    {
        if ($km <= 0) {
            return 0;
        }

        if ($isExpress) {
            $base = (int) ($setting->je_base ?? 10000);
            $baseKm = max(1, (int) ($setting->je_base_km ?? 2));
            $per = (int) ($setting->je_per ?? 2500);

            if ($km <= $baseKm) {
                return $base;
            }

            return $base + (($km - $baseKm) * $per);
        }

        $base = (int) ($setting->jr_base ?? 10000);
        $baseKm = max(1, (int) ($setting->jr_base_km ?? 5));
        $mid = (int) ($setting->jr_mid ?? 1000);
        $midKm = max($baseKm, (int) ($setting->jr_mid_km ?? 10));
        $far = (int) ($setting->jr_far ?? 500);

        if ($km <= $baseKm) {
            return $base;
        }

        if ($km <= $midKm) {
            return $base + (($km - $baseKm) * $mid);
        }

        return $base + (($midKm - $baseKm) * $mid) + (($km - $midKm) * $far);
    }

    private function tarifExtraStop(Setting $setting, string $layanan): int
    {
        if (in_array($layanan, ['express', 'express_belanja'], true)) {
            return max(0, (int) ($setting->ex_titik ?? 8000));
        }

        if ($layanan === 'shop') {
            return max(0, (int) ($setting->sh_tt_fee ?? 5000));
        }

        return max(0, (int) ($setting->rg_pk_fee ?? 3000));
    }

    /**
     * @return array<int, int>
     */
    private function parseWeights(string $raw): array
    {
        $parts = preg_split('/[,;\s]+/', trim($raw)) ?: [];
        $weights = [];

        foreach ($parts as $part) {
            if ($part === '' || ! is_numeric($part)) {
                continue;
            }
            $val = (int) ceil((float) $part - 1e-9);
            if ($val > 0) {
                $weights[] = $val;
            }
        }

        return $weights;
    }
}