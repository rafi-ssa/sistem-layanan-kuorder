<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'kode',
        'dibuat',
        'sumber',
        'layanan',
        'jarak_km',
        'berat_list',
        'status',
        'rider_id',
        'dibuat_oleh',
        'pengirim_nama',
        'pengirim_hp',
        'pengirim_area',
        'pengirim_alamat',
        'pengirim_maps_url',
        'pengirim_lat',
        'pengirim_lng',
        'penerima_nama',
        'penerima_hp',
        'penerima_area',
        'penerima_alamat',
        'penerima_maps_url',
        'penerima_lat',
        'penerima_lng',
        'barang',
        'toko',
        'daftar_belanja',
        'estimasi_belanja',
        'jika_kosong',
        'is_kue',
        'is_kaca',
        'titik_tambahan',
        'titik_alamat',
        'titik_maps_url',
        'titik_lat',
        'titik_lng',
        'titik_kontak',
        'titik_km',
        'rider_lat',
        'rider_lng',
        'rider_maps_url',
        'rider_lokasi_update_at',
        'catatan',
        'cod',
        'ongkir',
        'ongkir_sistem',
        'ongkir_dikonfirmasi',
        'bayar',
        'metode_bayar',
        'kasir_metode',
        'kasir_diterima',
        'kasir_kembali',
        'pendapatan_rider',
        'diterima_oleh',
        'foto_ambil',
        'foto_antar',
        'alasan_batal',
        'catatan_admin',
        'ditolak',
        'log_waktu',
    ];

    protected $casts = [
        'dibuat' => 'integer',
        'jarak_km' => 'float',
        'titik_km' => 'float',
        'pengirim_lat' => 'float',
        'pengirim_lng' => 'float',
        'penerima_lat' => 'float',
        'penerima_lng' => 'float',
        'titik_lat' => 'float',
        'titik_lng' => 'float',
        'rider_lat' => 'float',
        'rider_lng' => 'float',
        'rider_lokasi_update_at' => 'integer',
        'estimasi_belanja' => 'integer',
        'is_kue' => 'boolean',
        'is_kaca' => 'boolean',
        'titik_tambahan' => 'boolean',
        'ongkir_dikonfirmasi' => 'boolean',
        'cod' => 'integer',
        'ongkir' => 'integer',
        'ongkir_sistem' => 'integer',
        'kasir_diterima' => 'integer',
        'kasir_kembali' => 'integer',
        'pendapatan_rider' => 'integer',
        'ditolak' => 'integer',
        'log_waktu' => 'array',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class)->orderBy('dikirim_at');
    }
}