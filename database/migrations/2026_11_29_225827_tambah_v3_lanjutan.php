<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_musim', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_id')->constrained('rental')->cascadeOnDelete();
            $table->string('nama', 80);
            $table->date('mulai');
            $table->date('selesai');
            $table->decimal('tarif_per_hari', 12, 2);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['rental_id', 'mulai', 'selesai']);
        });

        Schema::create('log_admin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->string('aktivitas', 120);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::table('pengumuman', function (Blueprint $table) {
            $table->dateTime('ditampilkan_dari')->nullable()->after('isi');
        });
    }

    public function down(): void
    {
        Schema::table('pengumuman', function (Blueprint $table) {
            $table->dropColumn('ditampilkan_dari');
        });
        Schema::dropIfExists('log_admin');
        Schema::dropIfExists('tarif_musim');
    }
};
