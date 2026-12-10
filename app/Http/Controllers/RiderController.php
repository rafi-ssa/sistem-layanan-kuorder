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
            'nama'               => ['required', 'string', 'max:120'],
            'hp'                 => ['required', 'string', 'max:30'],
            'kendaraan'          => ['required', 'in:Motor,Mobil'],
            'plat'               => ['nullable', 'string', 'max:20'],
            'area'               => ['required', 'string', 'max:120'],
            'nik_ktp'            => ['nullable', 'string', 'max:32'],
            'foto_ktp'           => ['nullable', 'image', 'max:4096'],
            'no_sim'             => ['nullable', 'string', 'max:32'],
            'jenis_sim'          => ['nullable', 'string', 'max:16'],
            'sim_berlaku_sampai' => ['nullable', 'date'],
            'foto_sim'           => ['nullable', 'image', 'max:4096'],
            'no_stnk'            => ['nullable', 'string', 'max:40'],
            'stnk_berlaku_sampai'=> ['nullable', 'date'],
            'foto_stnk'          => ['nullable', 'image', 'max:4096'],
            'catatan_dokumen'    => ['nullable', 'string', 'max:255'],
        ]);

        $now = (int) round(microtime(true) * 1000);
        $existing = Rider::where('user_id', $user->id)->first();

        $fotoKtp = $existing?->foto_ktp;
        if ($request->hasFile('foto_ktp')) {
            $fotoKtp = $request->file('foto_ktp')->store('rider-docs', 'public');
        }

        $fotoSim = $existing?->foto_sim;
        if ($request->hasFile('foto_sim')) {
            $fotoSim = $request->file('foto_sim')->store('rider-docs', 'public');
        }

        $fotoStnk = $existing?->foto_stnk;
        if ($request->hasFile('foto_stnk')) {
            $fotoStnk = $request->file('foto_stnk')->store('rider-docs', 'public');
        }

        $payload = [
            'nama'               => trim($data['nama']),
            'hp'                 => trim($data['hp']),
            'kendaraan'          => $data['kendaraan'],
            'plat'               => strtoupper(trim($data['plat'] ?? '')),
            'area'               => $data['area'],
            'nik_ktp'            => trim($data['nik_ktp'] ?? '') ?: null,
            'foto_ktp'           => $fotoKtp,
            'no_sim'             => trim($data['no_sim'] ?? '') ?: null,
            'jenis_sim'          => strtoupper(trim($data['jenis_sim'] ?? '')) ?: null,
            'sim_berlaku_sampai' => $data['sim_berlaku_sampai'] ?? null,
            'foto_sim'           => $fotoSim,
            'no_stnk'            => strtoupper(trim($data['no_stnk'] ?? '')) ?: null,
            'stnk_berlaku_sampai'=> $data['stnk_berlaku_sampai'] ?? null,
            'foto_stnk'          => $fotoStnk,
            'catatan_dokumen'    => trim($data['catatan_dokumen'] ?? '') ?: null,
            'online'             => $existing?->online ?? false,
            'daftar'             => $existing?->daftar ?? $now,
        ];

        $rider = Rider::updateOrCreate(
            ['user_id' => $user->id],
            $payload
        );

        $cekDok = $rider->evaluasiDokumen();
        if ($cekDok['ditahan']) {
            $rider->update(['online' => false]);
            $pesan = collect($cekDok['items'])
                ->where('level', 'ditahan')
                ->pluck('pesan')
                ->implode(' ');

            return redirect()->back()->with('toast', 'Profil disimpan, namun akun ditahan: ' . ($pesan ?: 'masa berlaku dokumen <= 7 hari atau sudah lewat.'));
        }

        if ($cekDok['peringatan']) {
            $pesan = collect($cekDok['items'])
                ->where('level', 'peringatan')
                ->pluck('pesan')
                ->implode(' ');

            return redirect()->back()->with('toast', 'Profil disimpan. Peringatan: ' . $pesan);
        }

        return redirect()->back()->with('toast', 'Profil & dokumen rider disimpan.');
    }

    public function toggleOnline(Request $request)
    {
        $rider = Rider::where('user_id', $request->user()->id)->first();
        if (! $rider) {
            return redirect()->back()->with('toast', 'Lengkapi profil rider dulu.');
        }

        $cekDok = $rider->evaluasiDokumen();
        if ($cekDok['ditahan']) {
            $rider->update(['online' => false]);
            $pesan = collect($cekDok['items'])
                ->where('level', 'ditahan')
                ->pluck('pesan')
                ->implode(' ');

            return redirect()->back()->with('toast', 'Tidak bisa Online — akun ditahan: ' . ($pesan ?: 'dokumen mendekati/sudah habis masa berlakunya.'));
        }

        $rider->update([
            'online'   => ! $rider->online,
            'terakhir' => (int) round(microtime(true) * 1000),
        ]);

        return redirect()->back()->with('toast', $rider->online ? 'Kamu sekarang Online' : 'Kamu sekarang Offline');
    }

    public function verifikasiDokumen(Request $request, int $id)
    {
        $data = $request->validate([
            'status_dokumen'        => ['required', 'in:menunggu,terverifikasi,ditolak'],
            'catatan_admin_dokumen' => ['nullable', 'string', 'max:500'],
        ]);

        $rider = Rider::findOrFail($id);
        $cekDok = method_exists($rider, 'evaluasiDokumen')
            ? $rider->evaluasiDokumen()
            : ['ditahan' => false];

        $onlineBaru = $rider->online;
        if ($data['status_dokumen'] === 'ditolak' || ($cekDok['ditahan'] ?? false)) {
            $onlineBaru = false;
        }

        $rider->update([
            'status_dokumen'          => $data['status_dokumen'],
            'catatan_admin_dokumen'   => trim($data['catatan_admin_dokumen'] ?? '') ?: null,
            'dokumen_diverifikasi_at' => now(),
            'dokumen_diverifikasi_oleh' => $request->user()?->id,
            'online'                  => $onlineBaru,
        ]);

        $label = match ($data['status_dokumen']) {
            'terverifikasi' => 'Dokumen rider diverifikasi.',
            'ditolak'       => 'Dokumen rider ditolak & akun dipaksa Offline.',
            default         => 'Status verifikasi dokumen dikembalikan ke Menunggu.',
        };

        return redirect()->back()->with('toast', $label);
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
            'jumlah'       => $s['net'] ?? 0,
            'cod'          => $s['cod'] ?? 0,
            'ongkir'       => $s['ong'] ?? 0,
            'hak_rider'    => $s['hak'] ?? 0,
            'jumlah_order' => $s['n'] ?? 0,
            'waktu'        => $now,
            'sampai'       => $now,
        ]);

        return redirect()->back()->with('toast', 'Setoran dicatat.');
    }
}