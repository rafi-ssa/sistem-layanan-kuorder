<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    public static function current(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'dalam_kota' => 10000,
                'bjb_mtp'    => 15000,
                'mtp_bjm'    => 25000,
                'bjb_bjm'    => 30000,
                'komisi'     => 80,
            ]
        );
    }
}