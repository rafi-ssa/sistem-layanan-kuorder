<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'titik_jemput_list')) {
                $col = $table->json('titik_jemput_list')->nullable();
                if (Schema::hasColumn('orders', 'pengirim_lng')) {
                    $col->after('pengirim_lng');
                }
            }

            if (! Schema::hasColumn('orders', 'alamat_tujuan_list')) {
                $col = $table->json('alamat_tujuan_list')->nullable();
                if (Schema::hasColumn('orders', 'penerima_lng')) {
                    $col->after('penerima_lng');
                }
            }

            if (! Schema::hasColumn('orders', 'nama_pemesan')) {
                $table->string('nama_pemesan', 120)->nullable();
            }

            if (! Schema::hasColumn('orders', 'hp_pemesan')) {
                $table->string('hp_pemesan', 30)->nullable();
            }

            if (! Schema::hasColumn('orders', 'email_pemesan')) {
                $table->string('email_pemesan', 150)->nullable();
            }

            if (! Schema::hasColumn('orders', 'catatan_pemesan')) {
                $table->string('catatan_pemesan', 500)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columns = array_values(array_filter([
                'titik_jemput_list',
                'alamat_tujuan_list',
                'nama_pemesan',
                'hp_pemesan',
                'email_pemesan',
                'catatan_pemesan',
            ], static fn (string $col): bool => Schema::hasColumn('orders', $col)));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
