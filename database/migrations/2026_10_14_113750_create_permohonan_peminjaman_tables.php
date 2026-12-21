<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permohonan_peminjaman')) {
            Schema::create('permohonan_peminjaman', function (Blueprint $table): void {
                $table->id();
                $table->string('nim', 30);
                $table->string('nama_peminjam', 100);
                $table->string('keperluan', 200);
                $table->date('tanggal_kembali');
                $table->string('status', 20)->default('menunggu');
                $table->string('ditinjau_oleh', 50)->nullable();
                $table->timestamp('ditinjau_pada')->nullable();
                $table->foreignId('peminjaman_id')->nullable()->constrained('peminjaman')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permohonan_peminjaman_alat')) {
            Schema::create('permohonan_peminjaman_alat', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('permohonan_peminjaman_id')
                    ->constrained('permohonan_peminjaman')
                    ->cascadeOnDelete();
                $table->string('id_alat', 50)->index();
                $table->timestamps();
            });
        }

        Schema::whenTableDoesntHaveIndex(
            'permohonan_peminjaman_alat',
            ['permohonan_peminjaman_id', 'id_alat'],
            fn (Blueprint $table) => $table->unique(
                ['permohonan_peminjaman_id', 'id_alat'],
                'permohonan_alat_unique',
            ),
            'unique',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan_peminjaman_alat');
        Schema::dropIfExists('permohonan_peminjaman');
    }
};
