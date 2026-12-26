<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            // Only "admin" exists today. Restaurant owners will get their own role.
            $table->string('role', 20);
            $table->timestamps();
        });

        Schema::create('auth_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('refresh_hash', 64);
            $table->char('previous_refresh_hash', 64)->nullable();
            $table->dateTime('rotated_at');
            $table->dateTime('idle_expires_at');
            $table->dateTime('expires_at')->index();
            $table->timestamps();
        });

        Schema::create('access_tokens', function (Blueprint $table) {
            $table->char('token_hash', 64)->primary();
            $table->foreignUuid('auth_session_id')->constrained()->cascadeOnDelete();
            $table->dateTime('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_tokens');
        Schema::dropIfExists('auth_sessions');
        Schema::dropIfExists('users');
    }
};
