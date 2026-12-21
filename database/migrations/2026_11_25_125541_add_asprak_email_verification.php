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
        Schema::table('aspraks', function (Blueprint $table): void {
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });

        Schema::create('asprak_email_verifications', function (Blueprint $table): void {
            $table->string('nim', 30)->primary();
            $table->string('email', 255);
            $table->string('code', 255);
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asprak_email_verifications');

        Schema::table('aspraks', function (Blueprint $table): void {
            $table->dropColumn('email_verified_at');
        });
    }
};
