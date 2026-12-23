<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rider extends Model
{
    protected $guarded = [];

    protected $casts = [
        'online' => 'boolean',
        'sim_berlaku_sampai' => 'date',
        'stnk_berlaku_sampai' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Evaluasi status dokumen rider (SIM & STNK):
     * - ditahan: sisa hari <= 7 atau sudah kadaluarsa (<= 0 hari)
     * - peringatan: sisa hari antara 8 s.d. 30 hari
     * - aman: sisa hari > 30 hari atau belum diisi tanggalnya
     *
     * @return array{
     *     status: string,
     *     ditahan: bool,
     *     peringatan: bool,
     *     items: array<int, array{dokumen: string, tanggal: string|null, sisa_hari: int|null, level: string, pesan: string}>
     * }
     */
    public function evaluasiDokumen(): array
    {
        $today = Carbon::today();
        $checks = [
            ['dokumen' => 'SIM', 'tanggal' => $this->sim_berlaku_sampai],
            ['dokumen' => 'STNK', 'tanggal' => $this->stnk_berlaku_sampai],
        ];

        $items = [];
        $ditahan = false;
        $peringatan = false;

        foreach ($checks as $c) {
            /** @var Carbon|null $tgl */
            $tgl = $c['tanggal'];
            if (! $tgl) {
                continue;
            }

            $sisaHari = $today->diffInDays($tgl, false);

            if ($sisaHari <= 7) {
                $ditahan = true;
                $level = 'ditahan';
                $pesan = $sisaHari < 0
                    ? "{$c['dokumen']} sudah mati/kedaluwarsa " . abs($sisaHari) . " hari lalu (" . $tgl->format('d/m/Y') . "). Akun ditahan sementara hingga diperbarui."
                    : "{$c['dokumen']} akan habis dalam {$sisaHari} hari (" . $tgl->format('d/m/Y') . "). Akun ditahan sementara (batas <= 7 hari) hingga diperbarui.";
            } elseif ($sisaHari <= 30) {
                $peringatan = true;
                $level = 'peringatan';
                $pesan = "Peringatan: {$c['dokumen']} akan habis dalam {$sisaHari} hari (" . $tgl->format('d/m/Y') . "). Segera perpanjang sebelum H-7 agar akun tidak ditahan.";
            } else {
                $level = 'aman';
                $pesan = "{$c['dokumen']} aktif s.d. " . $tgl->format('d/m/Y') . " (sisa {$sisaHari} hari).";
            }

            $items[] = [
                'dokumen' => $c['dokumen'],
                'tanggal' => $tgl->format('Y-m-d'),
                'sisa_hari' => $sisaHari,
                'level' => $level,
                'pesan' => $pesan,
            ];
        }

        $status = $ditahan ? 'ditahan' : ($peringatan ? 'peringatan' : 'aman');

        return [
            'status' => $status,
            'ditahan' => $ditahan,
            'peringatan' => $peringatan,
            'items' => $items,
        ];
    }
}