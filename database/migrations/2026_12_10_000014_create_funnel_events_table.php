<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funnel_events', function (Blueprint $table) {
            $table->id();
            $table->string('stage', 40);
            $table->string('session_hash')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('listing_id')->nullable();
            $table->json('campaign')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('stage');
            $table->index('session_hash');
            $table->index('user_id');
            $table->index('listing_id');
            $table->index('created_at');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('listing_id')->references('id')->on('listings')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funnel_events');
    }
};
