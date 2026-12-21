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
        Schema::table('permohonan_peminjaman', function (Blueprint $table): void {
            $table->string('nomor_hp', 30)->nullable()->after('nim');
        });

        Schema::table('peminjaman', function (Blueprint $table): void {
            $table->string('nomor_hp', 30)->nullable()->after('nama_peminjam');
            $table->timestamp('pengingat_dikirim_pada')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permohonan_peminjaman', function (Blueprint $table): void {
            $table->dropColumn('nomor_hp');
        });

        Schema::table('peminjaman', function (Blueprint $table): void {
            $table->dropColumn(['nomor_hp', 'pengingat_dikirim_pada']);
        });
    }
};
