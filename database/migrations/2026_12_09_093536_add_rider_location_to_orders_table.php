<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'rider_lat')) {
                $table->decimal('rider_lat', 10, 7)->nullable()->after('titik_lng');
            }
            if (! Schema::hasColumn('orders', 'rider_lng')) {
                $table->decimal('rider_lng', 10, 7)->nullable()->after('rider_lat');
            }
            if (! Schema::hasColumn('orders', 'rider_maps_url')) {
                $table->string('rider_maps_url', 500)->nullable()->after('rider_lng');
            }
            if (! Schema::hasColumn('orders', 'rider_lokasi_update_at')) {
                $table->bigInteger('rider_lokasi_update_at')->nullable()->after('rider_maps_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('orders', 'rider_lokasi_update_at') ? 'rider_lokasi_update_at' : null,
                Schema::hasColumn('orders', 'rider_maps_url') ? 'rider_maps_url' : null,
                Schema::hasColumn('orders', 'rider_lng') ? 'rider_lng' : null,
                Schema::hasColumn('orders', 'rider_lat') ? 'rider_lat' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};