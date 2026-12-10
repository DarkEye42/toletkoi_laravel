<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verification_types', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0)->after('description');
            $table->enum('kind', ['tier', 'document'])->default('document')->after('price');
            $table->json('required_documents')->nullable()->after('kind');
        });
    }

    public function down(): void
    {
        Schema::table('verification_types', function (Blueprint $table) {
            $table->dropColumn(['price', 'kind', 'required_documents']);
        });
    }
};
