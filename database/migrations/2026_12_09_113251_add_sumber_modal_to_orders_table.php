<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'sumber_modal')) {
                $table->string('sumber_modal', 20)->default('kantor')->after('estimasi_belanja'); // kantor | rider | tanpa_modal
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'sumber_modal')) {
                $table->dropColumn('sumber_modal');
            }
        });
    }
};