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
         Schema::table('asisten', function (Blueprint $table): void {
             $table->string('email')->nullable()->unique();
             $table->rememberToken();
        });

         Schema::table('aspraks', function (Blueprint $table): void {
             $table->string('email')->nullable()->unique();
             $table->rememberToken();
         });

         Schema::create('asisten_password_reset_tokens', function (Blueprint $table): void {
             $table->string('email')->primary();
             $table->string('token');
             $table->timestamp('created_at')->nullable();
         });

         Schema::create('asprak_password_reset_tokens', function (Blueprint $table): void {
             $table->string('email')->primary();
             $table->string('token');
             $table->timestamp('created_at')->nullable();
         });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         Schema::dropIfExists('asprak_password_reset_tokens');
         Schema::dropIfExists('asisten_password_reset_tokens');

         Schema::table('aspraks', function (Blueprint $table): void {
             $table->dropUnique(['email']);
             $table->dropColumn(['email', 'remember_token']);
         });

         Schema::table('asisten', function (Blueprint $table): void {
             $table->dropUnique(['email']);
             $table->dropColumn(['email', 'remember_token']);
        });
    }
};
