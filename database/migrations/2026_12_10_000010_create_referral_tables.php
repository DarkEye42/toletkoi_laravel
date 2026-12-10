<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_codes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('code', 20)->unique();
            $table->enum('kind', ['tier', 'document'])->default('tier');
            $table->date('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('max_uses')->nullable();
            $table->unsignedInteger('uses_count')->default(0);
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('referrer_id');
            $table->unsignedBigInteger('referred_id')->unique();
            $table->unsignedBigInteger('referral_code_id')->nullable();
            $table->enum('status', ['pending', 'qualified', 'rejected'])->default('pending');
            $table->timestamp('rewarded_at')->nullable();
            $table->string('session_hash')->nullable()->unique();
            $table->timestamps();

            $table->foreign('referrer_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('referred_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('referral_code_id')->references('id')->on('referral_codes')->onDelete('set null');
        });

        Schema::create('referral_clicks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('referral_code_id');
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('session_hash');
            $table->unsignedBigInteger('converted_user_id')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('referral_code_id')->references('id')->on('referral_codes')->onDelete('cascade');
            $table->foreign('converted_user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_clicks');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('referral_codes');
    }
};
