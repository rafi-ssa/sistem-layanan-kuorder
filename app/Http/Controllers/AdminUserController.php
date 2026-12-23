<?php

namespace App\Http\Controllers;

use App\Models\Rider;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminUserController extends Controller
{
    public function verify(int $id)
    {
        $target = User::findOrFail($id);

        $riderNote = '';

        DB::transaction(function () use ($target, &$riderNote) {
            $target->update(['is_verified' => true]);

            if ($target->role === 'rider') {
                $rider = $this->findLinkedRider($target);

                if ($rider) {
                    $riderUpdate = [];

                    if (Schema::hasColumn('riders', 'user_id') && empty($rider->user_id)) {
                        $riderUpdate['user_id'] = $target->id;
                    }
                    if (Schema::hasColumn('riders', 'is_verified')) {
                        $riderUpdate['is_verified'] = true;
                    }
                    if (Schema::hasColumn('riders', 'verified_at')) {
                        $riderUpdate['verified_at'] = now();
                    }

                    if ($riderUpdate !== []) {
                        $rider->update($riderUpdate);
                    }

                    $eval = $rider->evaluasiDokumen();
                    if ($eval['status'] === 'ditahan') {
                        $riderNote = ' (Catatan: SIM/STNK dalam status DITAHAN — cek dokumen rider.)';
                    } elseif ($eval['status'] === 'peringatan') {
                        $riderNote = ' (Catatan: SIM/STNK mendekati masa berlaku H-30.)';
                    }
                }
            }
        });

        return redirect()->back()
            ->with('toast', 'Akun ' . $target->name . ' (' . strtoupper($target->role) . ') berhasil diverifikasi.' . $riderNote);
    }

    public function reject(int $id)
    {
        $target = User::findOrFail($id);
        if ($target->role === 'admin') {
            return redirect()->back()->with('toast', 'Akun admin tidak dapat dihapus.');
        }

        $nama = $target->name;

        DB::transaction(function () use ($target) {
            if ($target->role === 'rider') {
                $rider = $this->findLinkedRider($target);
                if ($rider) {
                    $rider->delete();
                }
            }

            $target->delete();
        });

        return redirect()->back()
            ->with('toast', 'Pendaftaran akun ' . $nama . ' ditolak & dihapus.');
    }

    private function findLinkedRider(User $user): ?Rider
    {
        if (Schema::hasColumn('riders', 'user_id')) {
            $linked = $user->rider()->first();
            if ($linked) {
                return $linked;
            }
        }

        if (Schema::hasColumn('riders', 'email')) {
            $byEmail = Rider::where('email', $user->email)->first();
            if ($byEmail) {
                return $byEmail;
            }
        }

        if (Schema::hasColumn('users', 'hp') && filled($user->hp)) {
            $byHp = Rider::where('hp', $user->hp)->first();
            if ($byHp) {
                return $byHp;
            }
        }

        return Rider::where('nama', $user->name)->latest('id')->first();
    }
}