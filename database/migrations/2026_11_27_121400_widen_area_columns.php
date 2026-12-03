<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->string('area', 120)->change();
        });

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'pengirim_area')) {
                    $table->string('pengirim_area', 120)->change();
                }
                if (Schema::hasColumn('orders', 'penerima_area')) {
                    $table->string('penerima_area', 120)->change();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->string('area', 50)->change();
        });

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'pengirim_area')) {
                    $table->string('pengirim_area', 50)->change();
                }
                if (Schema::hasColumn('orders', 'penerima_area')) {
                    $table->string('penerima_area', 50)->change();
                }
            });
        }
    }
};