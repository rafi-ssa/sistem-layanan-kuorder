<?php

namespace App\Http\Controllers;

use App\Models\Rider;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        if (! $user->is_verified) {
            throw ValidationException::withMessages([
                'email' => 'Akun Anda masih menunggu verifikasi admin.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $allowedRoles = ['seller', 'kasir', 'rider', 'admin'];
        $role = in_array($user->role, $allowedRoles, true) ? $user->role : 'seller';
        $request->session()->put('ku_role', $role);

        return redirect()->route('kuorder.app')->with('toast', 'Selamat datang, ' . $user->name);
    }

    public function register(Request $request)
    {
        $regType = $request->input('reg_type') === 'seller' ? 'seller' : 'mitra';

        if ($regType === 'mitra') {
            $data = $request->validate([
                'nama'               => ['required', 'string', 'max:120'],
                'hp'                 => ['required', 'string', 'max:30'],
                'area'               => ['required', 'string', 'max:80'],
                'email'              => ['required', 'email', 'max:150', 'unique:users,email'],
                'password'           => ['required', 'string', 'min:6'],
                'kendaraan'          => ['required', 'string', 'max:100'],
                'plat'               => ['required', 'string', 'max:30'],
                'sim_berlaku_sampai' => ['required', 'date'],
                'stnk_berlaku_sampai'=> ['required', 'date'],
            ]);

            DB::transaction(function () use ($data) {
                $userPayload = [
                    'name'        => trim($data['nama']),
                    'email'       => strtolower(trim($data['email'])),
                    'password'    => Hash::make($data['password']),
                    'role'        => 'rider',
                    'is_verified' => false,
                ];

                if (Schema::hasColumn('users', 'hp')) {
                    $userPayload['hp'] = trim($data['hp']);
                }
                if (Schema::hasColumn('users', 'area')) {
                    $userPayload['area'] = trim($data['area']);
                }

                $user = User::create($userPayload);

                $riderPayload = [
                    'nama'                => trim($data['nama']),
                    'hp'                  => trim($data['hp']),
                    'area'                => trim($data['area']),
                    'kendaraan'           => trim($data['kendaraan']),
                    'plat'                => strtoupper(trim($data['plat'])),
                    'sim_berlaku_sampai'  => $data['sim_berlaku_sampai'],
                    'stnk_berlaku_sampai' => $data['stnk_berlaku_sampai'],
                    'online'              => false,
                ];

                if (Schema::hasColumn('riders', 'user_id')) {
                    $riderPayload['user_id'] = $user->id;
                }
                if (Schema::hasColumn('riders', 'email')) {
                    $riderPayload['email'] = $user->email;
                }

                Rider::create($riderPayload);
            });

            return redirect()->route('login')
                ->with('toast', 'Pendaftaran Mitra Rider terkirim! Akun & dokumen akan diverifikasi admin.');
        }

        $data = $request->validate([
            'usaha_nama'  => ['required', 'string', 'max:150'],
            'name'        => ['required', 'string', 'max:120'],
            'hp'          => ['required', 'string', 'max:30'],
            'email'       => ['required', 'email', 'max:150', 'unique:users,email'],
            'password'    => ['required', 'string', 'min:6'],
            'seller_tier' => ['nullable', 'in:kontrak,harian,outlet'],
            'area'        => ['nullable', 'string', 'max:80'],
            'alamat_toko' => ['required', 'string', 'max:500'],
        ]);

        $userPayload = [
            'name'        => trim($data['name']),
            'email'       => strtolower(trim($data['email'])),
            'password'    => Hash::make($data['password']),
            'role'        => 'seller',
            'is_verified' => false,
        ];

        $optionalSellerCols = [
            'hp'          => trim($data['hp']),
            'usaha_nama'  => trim($data['usaha_nama']),
            'seller_tier' => $data['seller_tier'] ?? 'kontrak',
            'area'        => trim((string) ($data['area'] ?? '')),
            'alamat_toko' => trim($data['alamat_toko']),
        ];

        foreach ($optionalSellerCols as $col => $val) {
            if ($val !== '' && Schema::hasColumn('users', $col)) {
                $userPayload[$col] = $val;
            }
        }

        User::create($userPayload);

        return redirect()->route('login')
            ->with('toast', 'Pendaftaran Seller terkirim! Akun akan aktif setelah diverifikasi admin.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->forget('ku_role');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('kuorder.app')->with('toast', 'Anda telah keluar.');
    }
}