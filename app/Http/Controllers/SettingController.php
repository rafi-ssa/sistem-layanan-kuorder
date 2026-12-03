<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'jr_base'    => ['required', 'numeric', 'min:0'],
            'jr_base_km' => ['required', 'numeric', 'min:1'],
            'jr_mid'     => ['required', 'numeric', 'min:0'],
            'jr_mid_km'  => ['required', 'numeric', 'min:1'],
            'jr_far'     => ['required', 'numeric', 'min:0'],
            'je_base'    => ['required', 'numeric', 'min:0'],
            'je_base_km' => ['required', 'numeric', 'min:1'],
            'je_per'     => ['required', 'numeric', 'min:0'],
            'w_free'     => ['required', 'numeric', 'min:0'],
            'w_step'     => ['required', 'numeric', 'min:1'],
            'w_fee'      => ['required', 'numeric', 'min:0'],
            'w_next'     => ['required', 'numeric', 'min:0'],
            'i_free'     => ['required', 'numeric', 'min:0'],
            'i_fee'      => ['required', 'numeric', 'min:0'],
            'kue'        => ['required', 'numeric', 'min:0'],
            'kaca'       => ['required', 'numeric', 'min:0'],
            'komisi'     => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $setting = Setting::current();
        $setting->update(array_map(fn($v) => (int) $v, $data));

        return redirect()->back()->with('toast', 'Tarif & kebijakan disimpan.');
    }
}