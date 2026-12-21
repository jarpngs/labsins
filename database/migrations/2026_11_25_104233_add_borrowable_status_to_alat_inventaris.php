<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('alat_inventaris', function (Blueprint $table) {
            Schema::table('alat_inventaris', function (Blueprint $table): void {
                $table->boolean('bisa_dipinjam')->default(false)->after('lokasi_meja');
            });

            DB::table('alat_inventaris')
                ->where('id_alat', 'QR-003')
                ->update(['bisa_dipinjam' => true]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alat_inventaris', function (Blueprint $table) {
            Schema::table('alat_inventaris', function (Blueprint $table): void {
                $table->dropColumn('bisa_dipinjam');
            });
        });
    }
};
