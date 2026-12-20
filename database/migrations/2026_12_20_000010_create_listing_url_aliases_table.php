<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historical listing URL paths mapped to the listing they belong to.
     *
     * The canonical listing URL ends with the database primary key, so every
     * older path (legacy pre-redesign URLs, previous slugs, previous district/
     * area/category segments) can be resolved through this table.
     */
    public function up(): void
    {
        Schema::create('listing_url_aliases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('listings')->cascadeOnDelete();
            $table->string('path', 512);
            $table->char('path_hash', 64)->unique();
            $table->timestamps();

            $table->index('listing_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_url_aliases');
    }
};
