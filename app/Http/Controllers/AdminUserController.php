<?php

namespace App\Http\Controllers;

use App\Models\User;

class AdminUserController extends Controller
{
    public function verify(int $id)
    {
        $target = User::findOrFail($id);
        $target->update(['is_verified' => true]);

        return redirect()->back()->with('toast', 'Akun ' . $target->name . ' (' . strtoupper($target->role) . ') berhasil diverifikasi.');
    }

    public function reject(int $id)
    {
        $target = User::findOrFail($id);
        if ($target->role === 'admin') {
            return redirect()->back()->with('toast', 'Akun admin tidak dapat dihapus.');
        }

        $nama = $target->name;
        $target->delete();

        return redirect()->back()->with('toast', 'Pendaftaran akun ' . $nama . ' ditolak & dihapus.');
    }
}