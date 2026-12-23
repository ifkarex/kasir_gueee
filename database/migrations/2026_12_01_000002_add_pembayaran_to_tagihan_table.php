<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pembayaran QRIS dinamis (mode demo): ID pembayaran + batas waktu bayar per tagihan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->string('payment_id', 40)->nullable()->unique()->after('kode');
            $table->string('metode', 20)->default('qris')->after('payment_id');
            $table->timestamp('kedaluwarsa_pada')->nullable()->after('metode');
        });
    }

    public function down(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropUnique(['payment_id']);
            $table->dropColumn(['payment_id', 'metode', 'kedaluwarsa_pada']);
        });
    }
};
