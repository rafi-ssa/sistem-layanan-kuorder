<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'ongkir_sistem')) {
                $table->integer('ongkir_sistem')->default(0)->after('ongkir');
            }
            if (!Schema::hasColumn('orders', 'ongkir_dikonfirmasi')) {
                $table->boolean('ongkir_dikonfirmasi')->default(false)->after('ongkir_sistem');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'ongkir_dikonfirmasi')) {
                $table->dropColumn('ongkir_dikonfirmasi');
            }
            if (Schema::hasColumn('orders', 'ongkir_sistem')) {
                $table->dropColumn('ongkir_sistem');
            }
        });
    }
};