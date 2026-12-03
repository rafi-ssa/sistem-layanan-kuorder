<?php

namespace App\Services;

use Illuminate\Support\Collection;

class RiderBalanceService
{
    public function hitungSaldo(int $riderId, Collection $orders, Collection $setorans): array
    {
        $last = (int) ($setorans->where('rider_id', $riderId)->max('sampai') ?? 0);
        $list = $orders->filter(function ($o) use ($riderId, $last) {
            $selesaiAt = (int) ($o->log_waktu['selesai'] ?? 0);
            return (int) $o->rider_id === $riderId && $o->status === 'selesai' && $selesaiAt > $last;
        });

        $cod = (int) $list->sum('cod');
        $ong = (int) $list->where('bayar', 'tunai_kurir')->sum('ongkir');
        $hak = (int) $list->sum('pendapatan_rider');
        $net = $cod + $ong - $hak;

        return [
            'cod' => $cod,
            'ong' => $ong,
            'hak' => $hak,
            'net' => $net,
            'n'   => $list->count(),
        ];
    }
}