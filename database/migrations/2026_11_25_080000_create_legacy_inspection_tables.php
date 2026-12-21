<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasTable('asisten')) {
            Schema::create('asisten', function (Blueprint $table): void {
                $table->string('username', 50)->primary();
                $table->string('nama_asisten', 100);
                $table->string('password');
            });
        }

        if (! Schema::hasTable('alat_inventaris')) {
            Schema::create('alat_inventaris', function (Blueprint $table): void {
                $table->string('id_alat', 50)->primary();
                $table->string('nama_alat', 100);
                $table->string('lokasi_meja', 50);
            });
        }

        if (! Schema::hasTable('log_inspeksi')) {
            Schema::create('log_inspeksi', function (Blueprint $table): void {
                $table->id('id_log');
                $table->string('id_alat', 50)->index();
                $table->string('username', 50)->nullable();
                $table->timestamp('waktu_inspeksi')->nullable()->useCurrent();
                $table->enum('status', ['Lengkap', 'Hilang', 'Rusak']);
                $table->text('catatan')->nullable();

                $table->foreign('id_alat')
                    ->references('id_alat')
                    ->on('alat_inventaris');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::dropIfExists('log_inspeksi');
        Schema::dropIfExists('alat_inventaris');
        Schema::dropIfExists('asisten');
    }
};
