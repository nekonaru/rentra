<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat status setiap pemesanan.
        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemesanan_id')->constrained('pemesanan')->cascadeOnDelete();
            $table->string('status', 32);
            $table->string('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['pemesanan_id', 'created_at']);
        });

        // Bukti DP dapat diverifikasi satu per satu.
        Schema::table('bukti_dp', function (Blueprint $table) {
            $table->string('status', 20)->default('menunggu')->after('nominal');
            $table->string('catatan', 255)->nullable()->after('status');
        });

        Schema::table('rental', function (Blueprint $table) {
            $table->unsignedSmallInteger('batas_verifikasi_jam')->default(24)->after('durasi_tahan_menit');
        });

        Schema::table('pemesanan', function (Blueprint $table) {
            $table->unsignedSmallInteger('perpanjangan_hold')->default(0)->after('tahan_sampai');
            $table->boolean('denda_lunas')->default(false)->after('denda_nominal');
        });

        // Blok unit berulang.
        Schema::table('blok_unit', function (Blueprint $table) {
            $table->string('pengulangan', 16)->default('sekali')->after('alasan');
            $table->date('sampai_tanggal')->nullable()->after('pengulangan');
        });
    }

    public function down(): void
    {
        Schema::table('blok_unit', function (Blueprint $table) {
            $table->dropColumn(['pengulangan', 'sampai_tanggal']);
        });
        Schema::table('pemesanan', function (Blueprint $table) {
            $table->dropColumn(['perpanjangan_hold', 'denda_lunas']);
        });
        Schema::table('rental', function (Blueprint $table) {
            $table->dropColumn('batas_verifikasi_jam');
        });
        Schema::table('bukti_dp', function (Blueprint $table) {
            $table->dropColumn(['status', 'catatan']);
        });
        Schema::dropIfExists('riwayat_status');
    }
};
