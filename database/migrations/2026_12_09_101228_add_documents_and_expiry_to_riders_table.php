<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->string('nik_ktp', 32)->nullable()->after('plat');
            $table->string('foto_ktp')->nullable()->after('nik_ktp');

            $table->string('no_sim', 32)->nullable()->after('foto_ktp');
            $table->string('jenis_sim', 16)->nullable()->after('no_sim'); // C, A, dll.
            $table->date('sim_berlaku_sampai')->nullable()->after('jenis_sim');
            $table->string('foto_sim')->nullable()->after('sim_berlaku_sampai');

            $table->string('no_stnk', 40)->nullable()->after('foto_sim');
            $table->date('stnk_berlaku_sampai')->nullable()->after('no_stnk');
            $table->string('foto_stnk')->nullable()->after('stnk_berlaku_sampai');

            $table->string('catatan_dokumen')->nullable()->after('foto_stnk');
        });
    }

    public function down(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->dropColumn([
                'nik_ktp',
                'foto_ktp',
                'no_sim',
                'jenis_sim',
                'sim_berlaku_sampai',
                'foto_sim',
                'no_stnk',
                'stnk_berlaku_sampai',
                'foto_stnk',
                'catatan_dokumen',
            ]);
        });
    }
};