<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setoran extends Model
{
    protected $fillable = [
        'rider_id', 'oleh_admin', 'jumlah', 'cod', 'ongkir',
        'hak_rider', 'jumlah_order', 'waktu', 'sampai'
    ];

    protected $casts = [
        'jumlah'       => 'integer',
        'cod'          => 'integer',
        'ongkir'       => 'integer',
        'hak_rider'    => 'integer',
        'jumlah_order' => 'integer',
        'waktu'        => 'integer',
        'sampai'       => 'integer',
    ];

    public function toFrontendArray(): array
    {
        return [
            '_id'         => (string) $this->id,
            'riderId'     => (string) $this->rider_id,
            'olehAdmin'   => $this->oleh_admin ? (string) $this->oleh_admin : null,
            'jumlah'      => (int) $this->jumlah,
            'cod'         => (int) $this->cod,
            'ongkir'      => (int) $this->ongkir,
            'hakRider'    => (int) $this->hak_rider,
            'jumlahOrder' => (int) $this->jumlah_order,
            'waktu'       => (int) $this->waktu,
            'sampai'      => (int) $this->sampai,
        ];
    }
}