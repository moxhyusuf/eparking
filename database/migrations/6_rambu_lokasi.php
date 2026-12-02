<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rambu_lokasi', function (Blueprint $table) {
            $table->id();
            $table->string('keterangan')->nullable();
            $table->enum('jenis_rambu', ['parkir', 'parkir_motor', 'parkir_mobil', 'parkir_disabilitas', 'dilarang_parkir']);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('kode_inventori')->nullable()->unique();
            $table->string('kode_rambu')->nullable();
            $table->string('kode_kecamatan')->nullable();
            $table->string('status_jalan')->nullable();
            $table->string('lokasi')->nullable();
            $table->string('kondisi_rambu')->nullable();
            $table->string('status_rambu')->nullable();
            $table->string('tahun_anggaran')->nullable();
            $table->string('tindak_lanjut')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rambu_lokasi');
    }
};
