<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminChat extends Model
{
    protected $fillable = [
        'guest_token',
        'sender_name',
        'sender_role',
        'sender_user_id',
        'pesan',
        'dikirim_at',
    ];
}