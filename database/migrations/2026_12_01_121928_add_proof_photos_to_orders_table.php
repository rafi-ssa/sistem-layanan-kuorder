<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'foto_ambil')) {
                $table->string('foto_ambil')->nullable()->after('catatan_admin');
            }
            if (!Schema::hasColumn('orders', 'foto_antar')) {
                $table->string('foto_antar')->nullable()->after('foto_ambil');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['foto_ambil', 'foto_antar']);
        });
    }
};