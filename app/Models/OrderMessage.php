<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderMessage extends Model
{
    protected $fillable = [
        'order_id',
        'sender_user_id',
        'sender_role',
        'sender_name',
        'pesan',
        'dikirim_at',
    ];

    protected $casts = [
        'order_id'       => 'integer',
        'sender_user_id' => 'integer',
        'dikirim_at'     => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}