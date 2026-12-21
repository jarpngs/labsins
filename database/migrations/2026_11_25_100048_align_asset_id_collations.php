<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
         if (DB::getDriverName() !== 'mysql') {
             return;
         }

         Schema::table('peminjaman_alat', function (Blueprint $table): void {
             $table->string('id_alat', 50)->collation('utf8mb4_0900_ai_ci')->change();
         });

         Schema::table('permohonan_peminjaman_alat', function (Blueprint $table): void {
             $table->string('id_alat', 50)->collation('utf8mb4_0900_ai_ci')->change();
         });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         if (DB::getDriverName() !== 'mysql') {
             return;
         }

         Schema::table('peminjaman_alat', function (Blueprint $table): void {
             $table->string('id_alat', 50)->collation('utf8mb4_unicode_ci')->change();
         });

         Schema::table('permohonan_peminjaman_alat', function (Blueprint $table): void {
             $table->string('id_alat', 50)->collation('utf8mb4_unicode_ci')->change();
         });
    }
};
