<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->string('audience')->default('owner')->after('slug');
            $table->integer('contact_unlocks_per_month')->default(0)->after('max_images_per_listing');
            $table->index('audience');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropIndex(['audience']);
            $table->dropColumn(['audience', 'contact_unlocks_per_month']);
        });
    }
};
