<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setoran;
use Illuminate\Support\Collection;

class RiderBalanceService
{
    /**
     * @param  Collection<int, Order>  $orders
     * @param  Collection<int, Setoran>  $setorans
     * @return array{
     *   n: int,
     *   cod: int,
     *   cod_talangan_rider_tunai: int,
     *   modal_talangan_reimburse: int,
     *   ong: int,
     *   ong_kantor_atau_tf: int,
     *   hak: int,
     *   net: int
     * }
     */
    public function hitungSaldo(int $riderId, Collection $orders, Collection $setorans): array
    {
        $lastSetoran = $setorans
            ->where('rider_id', $riderId)
            ->sortByDesc('sampai')
            ->first();

        $batasWaktu = $lastSetoran ? (int) $lastSetoran->sampai : 0;

        $selesaiPeriode = $orders->filter(function ($o) use ($riderId, $batasWaktu) {
            if ((int) $o->rider_id !== $riderId || $o->status !== 'selesai') {
                return false;
            }

            $log = is_array($o->log_waktu) ? $o->log_waktu : [];
            $waktuSelesai = (int) ($log['selesai'] ?? $o->dibuat ?? 0);

            return $waktuSelesai > $batasWaktu;
        });

        $codKantorTunai = 0;          // COD modal kantor yang diterima tunai oleh rider (wajib disetor)
        $codTalanganRiderTunai = 0;   // Talangan uang pribadi rider yang sudah diganti tunai oleh customer
        $modalTalanganReimburse = 0;  // Talangan uang pribadi rider tapi customer bayar lunas ke kantor (kantor ganti ke rider)
        $ongTunai = 0;                // Ongkir dibayar tunai ke rider
        $ongKantorAtauTf = 0;         // Ongkir dibayar ke kantor / Transfer / QRIS
        $hakRider = 0;                // Total komisi rider

        foreach ($selesaiPeriode as $o) {
            $cod = (int) ($o->cod ?? 0);
            $ong = (int) ($o->ongkir ?? 0);
            $hak = (int) ($o->pendapatan_rider ?? 0);
            $sumberModal = $o->sumber_modal ?? 'kantor';
            $isTunaiKurir = ($o->bayar ?? 'tunai_kurir') === 'tunai_kurir';

            $hakRider += $hak;

            if ($isTunaiKurir) {
                $ongTunai += $ong;
                if ($cod > 0) {
                    if ($sumberModal === 'rider') {
                        $codTalanganRiderTunai += $cod;
                    } else {
                        $codKantorTunai += $cod;
                    }
                }
            } else {
                $ongKantorAtauTf += $ong;
                if ($cod > 0 && $sumberModal === 'rider') {
                    $modalTalanganReimburse += $cod;
                }
            }
        }

        // Net positif = rider setor ke kantor; Net negatif = kantor bayar ke rider
        $net = ($codKantorTunai + $ongTunai) - ($hakRider + $modalTalanganReimburse);

        return [
            'n' => $selesaiPeriode->count(),
            'cod' => $codKantorTunai,
            'cod_talangan_rider_tunai' => $codTalanganRiderTunai,
            'modal_talangan_reimburse' => $modalTalanganReimburse,
            'ong' => $ongTunai,
            'ong_kantor_atau_tf' => $ongKantorAtauTf,
            'hak' => $hakRider,
            'net' => $net,
        ];
    }
}