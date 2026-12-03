<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('pelanggan')->after('email'); // pelanggan, kasir, rider, admin
            $table->string('google_id')->nullable()->after('role');
            $table->string('password')->nullable()->change();
        });

        Schema::create('riders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama');
            $table->string('hp', 30);
            $table->string('kendaraan', 30)->default('Motor'); // Motor, Mobil
            $table->string('plat', 20)->nullable();
            $table->string('area', 50)->default('Banjarbaru');
            $table->boolean('online')->default(false);
            $table->unsignedBigInteger('daftar')->nullable();
            $table->unsignedBigInteger('terakhir')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 24)->unique();
            $table->unsignedBigInteger('dibuat');
            $table->string('sumber', 20)->default('online'); // online, kasir, admin
            $table->string('status', 20)->default('baru');   // baru, ditugaskan, jemput, diambil, selesai, batal
            $table->foreignId('rider_id')->nullable()->constrained('riders')->nullOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();

            $table->string('pengirim_nama');
            $table->string('pengirim_hp', 30);
            $table->string('pengirim_area', 50);
            $table->text('pengirim_alamat');

            $table->string('penerima_nama');
            $table->string('penerima_hp', 30);
            $table->string('penerima_area', 50);
            $table->text('penerima_alamat');

            $table->string('barang')->default('Paket');
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('cod')->default(0);
            $table->unsignedBigInteger('ongkir')->default(0);
            $table->string('bayar', 20)->default('tunai_kurir'); // tunai_kurir, lunas
            $table->unsignedBigInteger('pendapatan_rider')->default(0);

            $table->string('kasir_metode', 20)->nullable();
            $table->unsignedBigInteger('kasir_diterima')->nullable();
            $table->unsignedBigInteger('kasir_kembali')->nullable();

            $table->json('log_waktu')->nullable();
            $table->string('diterima_oleh')->nullable();
            $table->string('alasan_batal')->nullable();
            $table->string('catatan_admin')->nullable();
            $table->unsignedBigInteger('ditolak')->nullable();
            $table->timestamps();
        });

        Schema::create('setorans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rider_id')->constrained('riders')->cascadeOnDelete();
            $table->foreignId('oleh_admin')->nullable()->constrained('users')->nullOnDelete();
            $table->bigInteger('jumlah')->default(0);
            $table->unsignedBigInteger('cod')->default(0);
            $table->unsignedBigInteger('ongkir')->default(0);
            $table->unsignedBigInteger('hak_rider')->default(0);
            $table->unsignedInteger('jumlah_order')->default(0);
            $table->unsignedBigInteger('waktu');
            $table->unsignedBigInteger('sampai');
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dalam_kota')->default(10000);
            $table->unsignedBigInteger('bjb_mtp')->default(15000);
            $table->unsignedBigInteger('bjb_bjm')->default(30000);
            $table->unsignedBigInteger('mtp_bjm')->default(25000);
            $table->unsignedTinyInteger('komisi')->default(80);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setorans');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('riders');
        Schema::dropIfExists('settings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'google_id']);
        });
    }
};