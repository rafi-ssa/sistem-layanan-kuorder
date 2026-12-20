<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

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
        'titik_jemput_list',
        'penerima_nama',
        'penerima_hp',
        'penerima_area',
        'penerima_alamat',
        'penerima_maps_url',
        'penerima_lat',
        'penerima_lng',
        'alamat_tujuan_list',
        'nama_pemesan',
        'hp_pemesan',
        'email_pemesan',
        'catatan_pemesan',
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
        'catatan',
        'cod',
        'ongkir',
        'ongkir_sistem',
        'ongkir_dikonfirmasi',
        'pendapatan_rider',
        'diterima_oleh',
        'bayar',
        'metode_bayar',
        'kasir_metode',
        'kasir_diterima',
        'kasir_kembali',
        'foto_ambil',
        'foto_antar',
        'rider_lat',
        'rider_lng',
        'rider_maps_url',
        'rider_lokasi_update_at',
        'catatan_admin',
        'alasan_batal',
        'ditolak',
        'log_waktu',
    ];

    protected $casts = [
        'dibuat' => 'integer',
        'jarak_km' => 'float',
        'rider_id' => 'integer',
        'dibuat_oleh' => 'integer',
        'pengirim_lat' => 'float',
        'pengirim_lng' => 'float',
        'titik_jemput_list' => 'array',
        'penerima_lat' => 'float',
        'penerima_lng' => 'float',
        'alamat_tujuan_list' => 'array',
        'estimasi_belanja' => 'integer',
        'is_kue' => 'boolean',
        'is_kaca' => 'boolean',
        'titik_tambahan' => 'boolean',
        'titik_lat' => 'float',
        'titik_lng' => 'float',
        'titik_km' => 'float',
        'cod' => 'integer',
        'ongkir' => 'integer',
        'ongkir_sistem' => 'integer',
        'ongkir_dikonfirmasi' => 'boolean',
        'pendapatan_rider' => 'integer',
        'kasir_diterima' => 'integer',
        'kasir_kembali' => 'integer',
        'rider_lat' => 'float',
        'rider_lng' => 'float',
        'rider_lokasi_update_at' => 'integer',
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
        return $this->hasMany(OrderMessage::class);
    }

    public function getTitikJemputEfektifAttribute(): array
    {
        $list = is_array($this->titik_jemput_list) ? array_values($this->titik_jemput_list) : [];
        if ($list !== []) {
            return $list;
        }

        if (
            filled($this->pengirim_alamat)
            || filled($this->pengirim_maps_url)
            || (! is_null($this->pengirim_lat) && ! is_null($this->pengirim_lng))
        ) {
            return [[
                'nama' => $this->pengirim_nama,
                'hp' => $this->pengirim_hp,
                'area' => $this->pengirim_area,
                'alamat' => $this->pengirim_alamat,
                'maps_url' => $this->pengirim_maps_url,
                'lat' => $this->pengirim_lat,
                'lng' => $this->pengirim_lng,
            ]];
        }

        return [];
    }

    public function getAlamatTujuanEfektifAttribute(): array
    {
        $list = is_array($this->alamat_tujuan_list) ? array_values($this->alamat_tujuan_list) : [];
        if ($list !== []) {
            return $list;
        }

        if (
            filled($this->penerima_alamat)
            || filled($this->penerima_maps_url)
            || (! is_null($this->penerima_lat) && ! is_null($this->penerima_lng))
        ) {
            return [[
                'nama' => $this->penerima_nama,
                'hp' => $this->penerima_hp,
                'area' => $this->penerima_area,
                'alamat' => $this->penerima_alamat,
                'maps_url' => $this->penerima_maps_url,
                'lat' => $this->penerima_lat,
                'lng' => $this->penerima_lng,
            ]];
        }

        return [];
    }
}
