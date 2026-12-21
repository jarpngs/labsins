<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->string('username', 50);
            $table->string('nama_peminjam', 100);
            $table->string('keperluan', 200);
            $table->date('tanggal_kembali');
            $table->timestamps();
        });

        Schema::create('peminjaman_alat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $table->string('id_alat', 50)->index();
            $table->timestamp('dikembalikan_pada')->nullable();
            $table->timestamps();
            $table->unique(['peminjaman_id', 'id_alat']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('peminjaman_alat');
        Schema::dropIfExists('peminjaman');
    }
};
