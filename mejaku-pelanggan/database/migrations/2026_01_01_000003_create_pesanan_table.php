<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 12)->unique();
            $table->enum('tipe', ['reservasi', 'di_tempat']);
            $table->string('nama', 60);
            $table->string('no_wa', 20);
            $table->foreignId('meja_id')->constrained('meja')->restrictOnDelete();
            $table->dateTime('waktu')->index();
            $table->unsignedTinyInteger('jumlah_tamu');
            $table->string('catatan', 255)->nullable();
            $table->unsignedInteger('total');
            $table->enum('status', ['menunggu', 'diterima', 'ditolak', 'selesai', 'dibatalkan'])->default('menunggu')->index();
            $table->enum('pembayaran', ['belum_dibayar', 'lunas'])->default('belum_dibayar')->index();
            $table->enum('metode_bayar', ['tunai', 'qris'])->nullable();
            $table->unsignedInteger('uang_diterima')->nullable();
            $table->string('bukti_bayar')->nullable();
            $table->string('alasan', 255)->nullable();
            $table->dateTime('duduk_pada')->nullable();
            $table->dateTime('dibayar_pada')->nullable()->index();
            $table->dateTime('selesai_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('pesanan_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
            $table->foreignId('menu_id')->nullable()->constrained('menus')->nullOnDelete();
            // nama dan harga disalin agar riwayat penjualan tidak berubah saat menu diedit
            $table->string('nama_menu', 100);
            $table->unsignedInteger('harga');
            $table->unsignedSmallInteger('qty');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_item');
        Schema::dropIfExists('pesanan');
    }
};
