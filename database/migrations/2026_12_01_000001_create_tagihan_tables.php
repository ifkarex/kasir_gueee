<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Langganan & tagihan (pembayaran QRIS manual) + pengaturan sederhana (kunci-nilai). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->timestamp('langganan_sampai')->nullable()->after('trial_ends_at');
        });

        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->string('kode', 24)->unique();
            $table->string('paket', 10);                        // bulanan | tahunan
            $table->unsignedTinyInteger('jumlah_bulan');
            $table->unsignedInteger('nominal');                  // rupiah, dikunci saat tagihan dibuat
            $table->string('status', 12)->default('menunggu');   // menunggu|diperiksa|lunas|ditolak|batal
            $table->string('catatan_owner', 200)->nullable();
            $table->string('catatan_admin', 200)->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->foreignId('dikonfirmasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dikonfirmasi_pada')->nullable();
            $table->date('periode_mulai')->nullable();
            $table->date('periode_selesai')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index('status');
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 60)->primary();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('tagihan');
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('langganan_sampai');
        });
    }
};
