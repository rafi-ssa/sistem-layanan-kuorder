<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Rider;
use App\Models\Setoran;
use App\Models\User;
use App\Services\RiderBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RiderController extends Controller
{
    public function __construct(private readonly RiderBalanceService $balanceService) {}

    private function hasStaffAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (in_array($user->role, ['admin', 'kasir'], true)) {
            return true;
        }

        $adminEmails = array_map('strtolower', config('kuorder.admin_emails', []));

        return in_array(strtolower((string) $user->email), $adminEmails, true);
    }

    public function saveProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'nama'                => ['required', 'string', 'max:120'],
            'hp'                  => ['required', 'string', 'max:30'],
            'kendaraan'           => ['required', 'in:Motor,Mobil'],
            'plat'                => ['nullable', 'string', 'max:20'],
            'area'                => ['required', 'string', 'max:120'],
            'nik_ktp'             => ['nullable', 'string', 'max:32'],
            'foto_ktp'            => ['nullable', 'image', 'max:4096'],
            'no_sim'              => ['nullable', 'string', 'max:32'],
            'jenis_sim'           => ['nullable', 'string', 'max:16'],
            'sim_berlaku_sampai'  => ['nullable', 'date'],
            'foto_sim'            => ['nullable', 'image', 'max:4096'],
            'no_stnk'             => ['nullable', 'string', 'max:40'],
            'stnk_berlaku_sampai' => ['nullable', 'date'],
            'foto_stnk'           => ['nullable', 'image', 'max:4096'],
            'catatan_dokumen'     => ['nullable', 'string', 'max:255'],
        ]);

        $now = (int) round(microtime(true) * 1000);
        $existing = Rider::where('user_id', $user->id)->first();

        $replaceDoc = static function (Request $req, string $field, ?string $oldPath, bool &$changed): ?string {
            if (! $req->hasFile($field)) {
                return $oldPath;
            }

            if ($oldPath && ! filter_var($oldPath, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete(ltrim($oldPath, '/'));
            }

            $changed = true;

            return $req->file($field)->store('rider-docs', 'public');
        };

        $docChanged = false;
        $fotoKtp = $replaceDoc($request, 'foto_ktp', $existing?->foto_ktp, $docChanged);
        $fotoSim = $replaceDoc($request, 'foto_sim', $existing?->foto_sim, $docChanged);
        $fotoStnk = $replaceDoc($request, 'foto_stnk', $existing?->foto_stnk, $docChanged);

        $nikBaru = trim($data['nik_ktp'] ?? '') ?: null;
        $noSimBaru = strtoupper(trim($data['no_sim'] ?? '')) ?: null;
        $simExpBaru = $data['sim_berlaku_sampai'] ?? null;
        $noStnkBaru = strtoupper(trim($data['no_stnk'] ?? '')) ?: null;
        $stnkExpBaru = $data['stnk_berlaku_sampai'] ?? null;

        if ($existing && (
            $docChanged
            || $nikBaru !== $existing->nik_ktp
            || $noSimBaru !== $existing->no_sim
            || (string) $simExpBaru !== (string) optional($existing->sim_berlaku_sampai)->format('Y-m-d')
            || $noStnkBaru !== $existing->no_stnk
            || (string) $stnkExpBaru !== (string) optional($existing->stnk_berlaku_sampai)->format('Y-m-d')
        )) {
            $docChanged = true;
        }

        $payload = [
            'nama'                => trim($data['nama']),
            'hp'                  => trim($data['hp']),
            'kendaraan'           => $data['kendaraan'],
            'plat'                => strtoupper(trim($data['plat'] ?? '')),
            'area'                => trim($data['area']),
            'nik_ktp'             => $nikBaru,
            'foto_ktp'            => $fotoKtp,
            'no_sim'              => $noSimBaru,
            'jenis_sim'           => strtoupper(trim($data['jenis_sim'] ?? '')) ?: null,
            'sim_berlaku_sampai'  => $simExpBaru,
            'foto_sim'            => $fotoSim,
            'no_stnk'             => $noStnkBaru,
            'stnk_berlaku_sampai' => $stnkExpBaru,
            'foto_stnk'           => $fotoStnk,
            'catatan_dokumen'     => trim($data['catatan_dokumen'] ?? '') ?: null,
            'online'              => $existing?->online ?? false,
            'daftar'              => $existing?->daftar ?? $now,
        ];

        if (! $existing) {
            $payload['status_dokumen'] = 'menunggu';
        } elseif ($docChanged && in_array($existing->status_dokumen, ['terverifikasi', 'ditolak'], true)) {
            $payload['status_dokumen'] = 'menunggu';
            $payload['catatan_admin_dokumen'] = null;
        }

        $rider = Rider::updateOrCreate(
            ['user_id' => $user->id],
            $payload
        );

        $cekDok = method_exists($rider, 'evaluasiDokumen')
            ? $rider->evaluasiDokumen()
            : ['ditahan' => false, 'peringatan' => false, 'items' => []];

        if (! empty($cekDok['ditahan'])) {
            $rider->update(['online' => false]);
            $pesan = collect($cekDok['items'] ?? [])
                ->where('level', 'ditahan')
                ->pluck('pesan')
                ->implode(' ');

            return redirect()->back()->with('toast', 'Profil disimpan, namun akun ditahan: ' . ($pesan ?: 'masa berlaku dokumen <= 7 hari atau sudah lewat.'));
        }

        if (! empty($cekDok['peringatan'])) {
            $pesan = collect($cekDok['items'] ?? [])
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

        $cekDok = method_exists($rider, 'evaluasiDokumen')
            ? $rider->evaluasiDokumen()
            : ['ditahan' => false, 'items' => []];

        if (! empty($cekDok['ditahan'])) {
            $rider->update(['online' => false]);
            $pesan = collect($cekDok['items'] ?? [])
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
        if (! $this->hasStaffAccess($request->user())) {
            abort(403, 'Hanya admin atau kasir yang dapat memverifikasi dokumen rider.');
        }

        $data = $request->validate([
            'status_dokumen'        => ['required', 'in:menunggu,terverifikasi,ditolak'],
            'catatan_admin_dokumen' => ['nullable', 'string', 'max:500'],
        ]);

        $rider = Rider::findOrFail($id);
        $cekDok = method_exists($rider, 'evaluasiDokumen')
            ? $rider->evaluasiDokumen()
            : ['ditahan' => false];

        $onlineBaru = $rider->online;
        if ($data['status_dokumen'] === 'ditolak' || ! empty($cekDok['ditahan'])) {
            $onlineBaru = false;
        }

        $rider->update([
            'status_dokumen'            => $data['status_dokumen'],
            'catatan_admin_dokumen'     => trim($data['catatan_admin_dokumen'] ?? '') ?: null,
            'dokumen_diverifikasi_at'   => now(),
            'dokumen_diverifikasi_oleh' => $request->user()?->id,
            'online'                    => $onlineBaru,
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
        if (! $this->hasStaffAccess($request->user())) {
            abort(403, 'Hanya admin atau kasir yang dapat mencatat setoran.');
        }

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