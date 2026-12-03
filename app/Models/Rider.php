<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rider extends Model
{
    protected $fillable = [
        'user_id', 'nama', 'hp', 'kendaraan', 'plat', 'area', 'online', 'daftar', 'terakhir'
    ];

    protected $casts = [
        'online'   => 'boolean',
        'daftar'   => 'integer',
        'terakhir' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}