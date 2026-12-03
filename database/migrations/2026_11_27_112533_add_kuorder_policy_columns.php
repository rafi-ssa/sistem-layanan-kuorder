<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'jr_base')) {
                $table->integer('jr_base')->default(10000);
                $table->integer('jr_base_km')->default(5);
                $table->integer('jr_mid')->default(1000);
                $table->integer('jr_mid_km')->default(10);
                $table->integer('jr_far')->default(500);

                $table->integer('je_base')->default(10000);
                $table->integer('je_base_km')->default(2);
                $table->integer('je_per')->default(2500);

                $table->integer('w_free')->default(10);
                $table->integer('w_step')->default(5);
                $table->integer('w_fee')->default(3000);
                $table->integer('w_next')->default(3000);
                $table->integer('w_max')->default(50);
                $table->integer('w_div')->default(6000);

                $table->integer('i_free')->default(5);
                $table->integer('i_fee')->default(500);

                $table->integer('ex_titik')->default(8000);
                $table->integer('rg_pk_fee')->default(3000);
                $table->integer('rg_pk_km')->default(3);
                $table->integer('rg_pk_per')->default(500);
                $table->integer('rg_pk_antar')->default(10000);
                $table->integer('sh_tt_fee')->default(5000);
                $table->integer('sh_tt_km')->default(3);
                $table->integer('sh_tt_per')->default(500);
                $table->integer('sh_tt_antar')->default(10000);
                $table->integer('antar_km')->default(20);

                $table->integer('kue')->default(5000);
                $table->integer('kaca')->default(5000);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'layanan')) {
                $table->string('layanan', 30)->default('reguler')->after('sumber');
                $table->decimal('jarak_km', 8, 2)->default(0)->after('layanan');
                $table->string('berat_list', 120)->nullable()->after('jarak_km');
                $table->string('toko', 150)->nullable()->after('barang');
                $table->text('daftar_belanja')->nullable()->after('toko');
                $table->integer('estimasi_belanja')->default(0)->after('cod');
                $table->string('jika_kosong', 80)->nullable()->after('estimasi_belanja');
                $table->boolean('is_kue')->default(false)->after('jika_kosong');
                $table->boolean('is_kaca')->default(false)->after('is_kue');
                $table->boolean('titik_tambahan')->default(false)->after('is_kaca');
                $table->text('titik_alamat')->nullable()->after('titik_tambahan');
                $table->string('titik_kontak', 150)->nullable()->after('titik_alamat');
                $table->decimal('titik_km', 8, 2)->default(0)->after('titik_kontak');
                $table->string('metode_bayar', 30)->default('Tunai')->after('bayar');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'layanan', 'jarak_km', 'berat_list', 'toko', 'daftar_belanja',
                'estimasi_belanja', 'jika_kosong', 'is_kue', 'is_kaca',
                'titik_tambahan', 'titik_alamat', 'titik_kontak', 'titik_km',
                'metode_bayar',
            ]);
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'jr_base', 'jr_base_km', 'jr_mid', 'jr_mid_km', 'jr_far',
                'je_base', 'je_base_km', 'je_per',
                'w_free', 'w_step', 'w_fee', 'w_next', 'w_max', 'w_div',
                'i_free', 'i_fee',
                'ex_titik', 'rg_pk_fee', 'rg_pk_km', 'rg_pk_per', 'rg_pk_antar',
                'sh_tt_fee', 'sh_tt_km', 'sh_tt_per', 'sh_tt_antar', 'antar_km',
                'kue', 'kaca',
            ]);
        });
    }
};