<?php

namespace App\Models;

use App\Services\MapsLinkService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'log_waktu' => 'array',
        'is_kue' => 'boolean',
        'is_kaca' => 'boolean',
        'titik_tambahan' => 'boolean',
        'ongkir_dikonfirmasi' => 'boolean',
        'jarak_km' => 'float',
        'titik_km' => 'float',
        'pengirim_lat' => 'float',
        'pengirim_lng' => 'float',
        'penerima_lat' => 'float',
        'penerima_lng' => 'float',
        'titik_lat' => 'float',
        'titik_lng' => 'float',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }

    public function pengirimMapsUrl(): string
    {
        if (! empty($this->pengirim_maps_url)) {
            return $this->pengirim_maps_url;
        }

        return app(MapsLinkService::class)->generateSearchUrl(
            (string) $this->pengirim_alamat,
            (string) $this->pengirim_area,
            $this->pengirim_lat,
            $this->pengirim_lng,
        );
    }

    public function penerimaMapsUrl(): string
    {
        if (! empty($this->penerima_maps_url)) {
            return $this->penerima_maps_url;
        }

        return app(MapsLinkService::class)->generateSearchUrl(
            (string) $this->penerima_alamat,
            (string) $this->penerima_area,
            $this->penerima_lat,
            $this->penerima_lng,
        );
    }

    public function titikMapsUrl(): ?string
    {
        if (! $this->titik_tambahan && empty($this->titik_alamat) && empty($this->titik_maps_url)) {
            return null;
        }

        if (! empty($this->titik_maps_url)) {
            return $this->titik_maps_url;
        }

        if (empty($this->titik_alamat)) {
            return null;
        }

        return app(MapsLinkService::class)->generateSearchUrl(
            (string) $this->titik_alamat,
            (string) $this->penerima_area,
            $this->titik_lat,
            $this->titik_lng,
        );
    }

    public function ruteMapsUrl(): string
    {
        return app(MapsLinkService::class)->generateDirectionsUrl(
            (string) $this->pengirim_alamat,
            (string) $this->pengirim_area,
            $this->pengirim_lat,
            $this->pengirim_lng,
            (string) $this->penerima_alamat,
            (string) $this->penerima_area,
            $this->penerima_lat,
            $this->penerima_lng,
        );
    }
}
