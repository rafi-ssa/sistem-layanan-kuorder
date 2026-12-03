<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'log_waktu'      => 'array',
        'is_kue'         => 'boolean',
        'is_kaca'        => 'boolean',
        'titik_tambahan' => 'boolean',
    ];
}