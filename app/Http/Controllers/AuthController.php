<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        if (!$user->is_verified) {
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
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:120'],
            'email'    => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role'     => ['required', 'in:rider,seller'],
        ]);

        User::create([
            'name'        => trim($data['name']),
            'email'       => strtolower(trim($data['email'])),
            'password'    => Hash::make($data['password']),
            'role'        => $data['role'],
            'is_verified' => false,
        ]);

        return redirect()->route('login')
            ->with('toast', 'Pendaftaran terkirim! Akun akan aktif setelah diverifikasi admin.');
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