<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('pengirim_maps_url')->nullable()->after('pengirim_alamat');
            $table->decimal('pengirim_lat', 10, 7)->nullable()->after('pengirim_maps_url');
            $table->decimal('pengirim_lng', 10, 7)->nullable()->after('pengirim_lat');

            $table->text('penerima_maps_url')->nullable()->after('penerima_alamat');
            $table->decimal('penerima_lat', 10, 7)->nullable()->after('penerima_maps_url');
            $table->decimal('penerima_lng', 10, 7)->nullable()->after('penerima_lat');

            $table->text('titik_maps_url')->nullable()->after('titik_alamat');
            $table->decimal('titik_lat', 10, 7)->nullable()->after('titik_maps_url');
            $table->decimal('titik_lng', 10, 7)->nullable()->after('titik_lat');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'pengirim_maps_url',
                'pengirim_lat',
                'pengirim_lng',
                'penerima_maps_url',
                'penerima_lat',
                'penerima_lng',
                'titik_maps_url',
                'titik_lat',
                'titik_lng',
            ]);
        });
    }
};
