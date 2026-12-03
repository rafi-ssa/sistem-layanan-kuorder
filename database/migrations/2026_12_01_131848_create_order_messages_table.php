<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('sender_user_id')->nullable()->index();
            $table->string('sender_role', 20); // 'pelanggan', 'seller', 'rider', 'admin'
            $table->string('sender_name', 120);
            $table->text('pesan');
            $table->bigInteger('dikirim_at')->index();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_messages');
    }
};