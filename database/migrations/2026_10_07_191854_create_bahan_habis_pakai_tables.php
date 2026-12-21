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
        Schema::create('bahan_habis_pakai', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->string('satuan', 30);
            $table->decimal('stok', 12, 2)->default(0);
            $table->decimal('stok_minimum', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('pemakaian_bhp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bahan_habis_pakai_id')->constrained('bahan_habis_pakai');
            $table->string('username', 50);
            $table->string('nama_praktikan', 100);
            $table->string('kegiatan', 150);
            $table->decimal('jumlah', 12, 2);
            $table->timestamp('waktu_pemakaian')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemakaian_bhp');
        Schema::dropIfExists('bahan_habis_pakai');
    }
};
