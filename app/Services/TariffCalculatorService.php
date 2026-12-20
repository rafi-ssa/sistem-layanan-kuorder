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

        $total = $this->tarifJarak($setting, $kmBulat, $isExpress);

        // Biaya beban per paket (kompatibel dengan berat_list comma/semicolon/space separated)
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
            if ($layanan === 'reguler') {
                $total += $idx === 0 ? $tier($w) : $nextFee($w);
            } elseif ($isExpress) {
                $freePair = $idx < 2 && count($weights) >= 2 && (($weights[0] + $weights[1]) <= $wFree);
                if (! $freePair) {
                    $total += $tier($w);
                }
            } else {
                $total += $tier($w);
            }
        }

        // Biaya item belanja di atas batas gratis
        if ($isBelanja) {
            $lines = preg_split('/\r\n|\r|\n/', (string) ($data['daftar_belanja'] ?? '')) ?: [];
            $items = count(array_filter(array_map('trim', $lines), static fn (string $s): bool => $s !== ''));
            $iFree = max(0, (int) ($setting->i_free ?? 5));
            $iFee = max(0, (int) ($setting->i_fee ?? 500));
            $total += max(0, $items - $iFree) * $iFee;
        }

        // Extra stops dari titik_jemput_list & alamat_tujuan_list (plus kompatibilitas titik_tambahan legacy)
        $jemputList = is_array($data['titik_jemput_list'] ?? null) ? $data['titik_jemput_list'] : [];
        $tujuanList = is_array($data['alamat_tujuan_list'] ?? null) ? $data['alamat_tujuan_list'] : [];

        $extraJemput = max(0, count($jemputList) - 1);
        $extraTujuan = max(0, count($tujuanList) - 1);
        $extraStops = (int) ($data['extra_stops'] ?? ($extraJemput + $extraTujuan));

        if ($extraStops > 0) {
            $perStop = $this->tarifExtraStop($setting, $layanan);
            $total += $extraStops * $perStop;
        } elseif (! empty($data['titik_tambahan'])) {
            $total += $this->tarifExtraStop($setting, $layanan);
        }

        // Tambahan jarak titik tambahan jika diisi
        $titikKm = max(0.0, (float) ($data['titik_km'] ?? 0));
        if ($titikKm > 0) {
            $titikKmBulat = (int) ceil($titikKm - 1e-9);
            $perKm = $isExpress
                ? (int) ($setting->je_per ?? 2500)
                : ($layanan === 'shop'
                    ? (int) ($setting->sh_tt_per ?? 500)
                    : (int) ($setting->rg_pk_per ?? 500));
            $total += $titikKmBulat * max(0, $perKm);
        }

        if (! empty($data['is_kue'])) {
            $total += max(0, (int) ($setting->kue ?? 5000));
        }

        if (! empty($data['is_kaca'])) {
            $total += max(0, (int) ($setting->kaca ?? 5000));
        }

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
