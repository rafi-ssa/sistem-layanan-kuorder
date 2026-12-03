<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Rider;
use App\Models\Setoran;
use App\Services\RiderBalanceService;
use Illuminate\Http\Request;

class RiderController extends Controller
{
    public function __construct(private readonly RiderBalanceService $balanceService) {}

    public function saveProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'nama'      => ['required', 'string', 'max:120'],
            'hp'        => ['required', 'string', 'max:30'],
            'kendaraan' => ['required', 'in:Motor,Mobil'],
            'plat'      => ['nullable', 'string', 'max:20'],
            'area'      => ['required', 'string', 'max:120'],
        ]);

        $now = (int) round(microtime(true) * 1000);
        $existing = Rider::where('user_id', $user->id)->first();

        Rider::updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama'      => trim($data['nama']),
                'hp'        => trim($data['hp']),
                'kendaraan' => $data['kendaraan'],
                'plat'      => strtoupper(trim($data['plat'] ?? '')),
                'area'      => $data['area'],
                'online'    => $existing?->online ?? false,
                'daftar'    => $existing?->daftar ?? $now,
            ]
        );

        return redirect()->back()->with('toast', 'Profil rider disimpan.');
    }

    public function toggleOnline(Request $request)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        if (!$rider) {
            return redirect()->back()->with('toast', 'Lengkapi profil rider dulu.');
        }

        $rider->update([
            'online'   => !$rider->online,
            'terakhir' => (int) round(microtime(true) * 1000),
        ]);

        return redirect()->back()->with('toast', $rider->online ? 'Kamu sekarang Online' : 'Kamu sekarang Offline');
    }

    public function catatSetoran(Request $request)
    {
        $data = $request->validate(['rider_id' => ['required', 'exists:riders,id']]);
        $riderId = (int) $data['rider_id'];

        $orders = Order::all();
        $setorans = Setoran::all();
        $s = $this->balanceService->hitungSaldo($riderId, $orders, $setorans);

        $now = (int) round(microtime(true) * 1000);
        Setoran::create([
            'rider_id'     => $riderId,
            'oleh_admin'   => $request->user()?->id,
            'jumlah'       => $s['net'],
            'cod'          => $s['cod'],
            'ongkir'       => $s['ong'],
            'hak_rider'    => $s['hak'],
            'jumlah_order' => $s['n'],
            'waktu'        => $now,
            'sampai'       => $now,
        ]);

        return redirect()->back()->with('toast', 'Setoran dicatat.');
    }
}