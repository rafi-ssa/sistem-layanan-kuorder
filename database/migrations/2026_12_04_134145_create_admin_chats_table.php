<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_chats', function (Blueprint $table) {
            $table->id();
            $table->string('guest_token', 64)->index();
            $table->string('sender_name', 120);
            $table->string('sender_role', 20)->default('pelanggan'); // pelanggan | admin
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('pesan');
            $table->unsignedBigInteger('dikirim_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_chats');
    }
};