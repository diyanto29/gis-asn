<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel riwayat_topsis untuk merekam snapshot hasil perhitungan SPK TOPSIS
     * (Mode 1 PNS->Dinas & Mode 2 Dinas->PNS) guna keperluan arsip & export laporan PDF/Excel.
     */
    public function up(): void
    {
        Schema::create('riwayat_topsis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('mode', ['pns_to_dinas', 'dinas_to_pns'])->index();
            $table->unsignedBigInteger('target_id')->index();
            $table->string('target_label', 255);
            $table->string('target_sublabel', 255)->nullable();
            $table->string('radius_label', 120)->nullable();
            $table->unsignedInteger('total_alternatif')->default(0);
            $table->string('top1_label', 255)->nullable();
            $table->decimal('top1_vi', 10, 6)->nullable();
            $table->json('kriteria_snapshot');
            $table->json('hasil_ranking');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_topsis');
    }
};
