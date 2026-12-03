<?php

namespace App\Services;

use App\Models\Setting;

class TariffCalculatorService
{
    public function tarifJarak(Setting $t, int $km, bool $express): int
    {
        if ($km <= 0) {
            return 0;
        }

        $jrBase   = (int) ($t->jr_base ?? 10000);
        $jrBaseKm = (int) ($t->jr_base_km ?? 5);
        $jrMid    = (int) ($t->jr_mid ?? 1000);
        $jrMidKm  = (int) ($t->jr_mid_km ?? 10);
        $jrFar    = (int) ($t->jr_far ?? 500);

        $jeBase   = (int) ($t->je_base ?? 10000);
        $jeBaseKm = (int) ($t->je_base_km ?? 2);
        $jePer    = (int) ($t->je_per ?? 2500);

        if ($express) {
            return $km <= $jeBaseKm ? $jeBase : $jeBase + ($km - $jeBaseKm) * $jePer;
        }
        if ($km <= $jrBaseKm) {
            return $jrBase;
        }
        if ($km <= $jrMidKm) {
            return $jrBase + ($km - $jrBaseKm) * $jrMid;
        }

        return $jrBase + ($jrMidKm - $jrBaseKm) * $jrMid + ($km - $jrMidKm) * $jrFar;
    }

    public function hitungOngkir(Setting $t, array $x): int
    {
        $lay = $x['layanan'] ?? 'reguler';
        $ex  = in_array($lay, ['express', 'express_belanja'], true);
        $bel = in_array($lay, ['express_belanja', 'shop'], true);
        $km  = max(0, (int) ceil(((float) ($x['jarak_km'] ?? 0)) - 1e-9));

        $wFree = max(1, (int) ($t->w_free ?? 10));
        $wStep = max(1, (int) ($t->w_step ?? 5));
        $wFee  = (int) ($t->w_fee ?? 3000);
        $wNext = (int) ($t->w_next ?? 3000);
        $iFree = max(0, (int) ($t->i_free ?? 5));
        $iFee  = (int) ($t->i_fee ?? 500);

        $total = $this->tarifJarak($t, $km, $ex);

        $weights = array_values(array_filter(array_map(
            fn($v) => (int) ceil(((float) trim($v)) - 1e-9),
            preg_split('/[,;\s]+/', (string) ($x['berat_list'] ?? '1'))
        ), fn($w) => $w > 0));

        $tier = fn(int $w) => $w <= $wFree ? 0 : (int) ceil(($w - $wFree) / $wStep) * $wFee;
        $nxt  = fn(int $w) => (int) ceil($w / $wStep) * $wNext;

        $bw = 0;
        foreach ($weights as $i => $w) {
            if ($lay === 'reguler') {
                $bw += $i === 0 ? $tier($w) : $nxt($w);
            } elseif ($ex) {
                $freePair = ($i < 2 && count($weights) >= 2 && ($weights[0] + $weights[1]) <= $wFree);
                if (!$freePair) {
                    $bw += $tier($w);
                }
            } else {
                $bw += $tier($w);
            }
        }
        $total += $bw;

        if ($bel) {
            $items = count(array_filter(array_map('trim', explode("\n", (string) ($x['daftar_belanja'] ?? '')))));
            $total += max(0, $items - $iFree) * $iFee;
        }

        if (!empty($x['titik_tambahan'])) {
            $tk = (int) ceil((float) ($x['titik_km'] ?? 0));
            $antarKm = (int) ($t->antar_km ?? 20);
            if ($ex) {
                $f = (int) ($t->ex_titik ?? 8000);
            } elseif ($km >= $antarKm) {
                $f = $lay === 'shop' ? (int) ($t->sh_tt_antar ?? 10000) : (int) ($t->rg_pk_antar ?? 10000);
            } elseif ($lay === 'shop') {
                $shFee = (int) ($t->sh_tt_fee ?? 5000);
                $shKm  = (int) ($t->sh_tt_km ?? 3);
                $shPer = (int) ($t->sh_tt_per ?? 500);
                $f = $tk <= $shKm ? $shFee : $shFee + ($tk - $shKm) * $shPer;
            } else {
                $rgFee = (int) ($t->rg_pk_fee ?? 3000);
                $rgKm  = (int) ($t->rg_pk_km ?? 3);
                $rgPer = (int) ($t->rg_pk_per ?? 500);
                $f = $tk <= $rgKm ? $rgFee : $rgFee + ($tk - $rgKm) * $rgPer;
            }
            $total += $f;
        }

        if (!empty($x['is_kue'])) {
            $total += (int) ($t->kue ?? 5000);
        }
        if (!empty($x['is_kaca'])) {
            $total += (int) ($t->kaca ?? 5000);
        }

        return max(0, $total);
    }
}