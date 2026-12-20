<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    protected $casts = [
        'dikirim_at' => 'integer',
    ];

    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}