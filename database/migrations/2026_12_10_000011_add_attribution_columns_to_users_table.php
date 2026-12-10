<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'referral_code_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('referral_code_id')->nullable()->after('id');
                $table->unsignedBigInteger('referred_by_id')->nullable();
                $table->string('utm_source')->nullable();
                $table->string('utm_medium')->nullable();
                $table->string('utm_campaign')->nullable();
                $table->string('utm_term')->nullable();
                $table->string('utm_content')->nullable();
                $table->timestamp('first_seen_at')->nullable();

                $table->foreign('referral_code_id')->references('id')->on('referral_codes')->onDelete('set null');
                $table->foreign('referred_by_id')->references('id')->on('users')->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'referral_code_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['referral_code_id']);
                $table->dropForeign(['referred_by_id']);
                $table->dropColumn([
                    'referral_code_id',
                    'referred_by_id',
                    'utm_source',
                    'utm_medium',
                    'utm_campaign',
                    'utm_term',
                    'utm_content',
                    'first_seen_at',
                ]);
            });
        }
    }
};
