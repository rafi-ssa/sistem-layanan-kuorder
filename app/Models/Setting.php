<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'komisi'     => 'integer',
        'jr_base'    => 'integer',
        'jr_base_km' => 'integer',
        'jr_mid'     => 'integer',
        'jr_mid_km'  => 'integer',
        'jr_far'     => 'integer',
        'je_base'    => 'integer',
        'je_base_km' => 'integer',
        'je_per'     => 'integer',
        'w_free'     => 'integer',
        'w_step'     => 'integer',
        'w_fee'      => 'integer',
        'w_next'     => 'integer',
        'i_free'     => 'integer',
        'i_fee'      => 'integer',
        'ex_titik'   => 'integer',
        'rg_pk_fee'  => 'integer',
        'rg_pk_per'  => 'integer',
        'sh_tt_fee'  => 'integer',
        'kue'        => 'integer',
        'kaca'       => 'integer',
    ];

    public static function current(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'komisi'     => 80,
                'jr_base'    => 10000,
                'jr_base_km' => 5,
                'jr_mid'     => 1000,
                'jr_mid_km'  => 10,
                'jr_far'     => 500,
                'je_base'    => 10000,
                'je_base_km' => 2,
                'je_per'     => 2500,
                'w_free'     => 10,
                'w_step'     => 5,
                'w_fee'      => 3000,
                'w_next'     => 3000,
                'i_free'     => 5,
                'i_fee'      => 500,
                'ex_titik'   => 8000,
                'rg_pk_fee'  => 3000,
                'rg_pk_per'  => 500,
                'sh_tt_fee'  => 5000,
                'kue'        => 0,
                'kaca'       => 0,
            ]
        );
    }
}