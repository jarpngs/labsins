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
        Schema::create('aspraks', function (Blueprint $table): void {
            $table->string('nim', 30)->primary();
            $table->string('nama_asprak', 100);
            $table->string('mata_kuliah', 120);
            $table->string('password');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aspraks');
    }
};
