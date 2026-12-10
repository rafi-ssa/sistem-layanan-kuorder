<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->string('status_dokumen', 24)->default('menunggu')->after('catatan_dokumen'); // menunggu | terverifikasi | ditolak
            $table->text('catatan_admin_dokumen')->nullable()->after('status_dokumen');
            $table->timestamp('dokumen_diverifikasi_at')->nullable()->after('catatan_admin_dokumen');
            $table->unsignedBigInteger('dokumen_diverifikasi_oleh')->nullable()->after('dokumen_diverifikasi_at');
        });
    }

    public function down(): void
    {
        Schema::table('riders', function (Blueprint $table) {
            $table->dropColumn([
                'status_dokumen',
                'catatan_admin_dokumen',
                'dokumen_diverifikasi_at',
                'dokumen_diverifikasi_oleh',
            ]);
        });
    }
};