<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SettingController extends Controller
{
    private function hasAdminAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $adminEmails = array_map('strtolower', config('kuorder.admin_emails', []));

        return $user->role === 'admin'
            || in_array(strtolower((string) $user->email), $adminEmails, true);
    }

    public function update(Request $request)
    {
        if (! $this->hasAdminAccess($request->user())) {
            abort(403, 'Hanya admin yang dapat mengubah pengaturan tarif.');
        }

        $data = $request->validate([
            // Tarif jarak Reguler & Express
            'jr_base'     => ['required', 'numeric', 'min:0'],
            'jr_base_km'  => ['required', 'numeric', 'min:1'],
            'jr_mid'      => ['required', 'numeric', 'min:0'],
            'jr_mid_km'   => ['required', 'numeric', 'min:1'],
            'jr_far'      => ['required', 'numeric', 'min:0'],
            'je_base'     => ['required', 'numeric', 'min:0'],
            'je_base_km'  => ['required', 'numeric', 'min:1'],
            'je_per'      => ['required', 'numeric', 'min:0'],

            // Biaya beban per paket
            'w_free'      => ['required', 'numeric', 'min:0'],
            'w_step'      => ['required', 'numeric', 'min:1'],
            'w_fee'       => ['required', 'numeric', 'min:0'],
            'w_next'      => ['required', 'numeric', 'min:0'],

            // Biaya item belanja
            'i_free'      => ['required', 'numeric', 'min:0'],
            'i_fee'       => ['required', 'numeric', 'min:0'],

            // Extra stops & tambahan jarak titik
            'ex_titik'    => ['nullable', 'numeric', 'min:0'],
            'rg_pk_fee'   => ['nullable', 'numeric', 'min:0'],
            'rg_pk_per'   => ['nullable', 'numeric', 'min:0'],
            'sh_tt_fee'   => ['nullable', 'numeric', 'min:0'],

            // Komisi rider
            'komisi'      => ['required', 'numeric', 'min:0', 'max:100'],

            // Kompatibilitas field lama yang dinonaktifkan
            'kue'         => ['nullable', 'numeric', 'min:0'],
            'kaca'        => ['nullable', 'numeric', 'min:0'],
        ]);

        $setting = Setting::current();

        $defaults = [
            'ex_titik'  => $setting->ex_titik ?? 8000,
            'rg_pk_fee' => $setting->rg_pk_fee ?? 3000,
            'rg_pk_per' => $setting->rg_pk_per ?? ($setting->jr_mid ?? 500),
            'sh_tt_fee' => $setting->sh_tt_fee ?? 5000,
        ];

        $payload = [];
        foreach ($data as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $payload[$key] = (int) $value;
        }

        foreach ($defaults as $key => $fallback) {
            if (! array_key_exists($key, $payload)) {
                $payload[$key] = (int) $fallback;
            }
        }

        // Biaya khusus kue & kaca dinonaktifkan sesuai kesepakatan
        $payload['kue'] = 0;
        $payload['kaca'] = 0;

        if (Schema::hasTable('settings')) {
            $payload = array_filter(
                $payload,
                static fn (string $col): bool => Schema::hasColumn('settings', $col),
                ARRAY_FILTER_USE_KEY
            );
        }

        $setting->update($payload);

        return redirect()->back()->with('toast', 'Tarif & kebijakan disimpan.');
    }
}