<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->string('payable_type')->nullable();
            $table->unsignedBigInteger('payable_id')->nullable();
            $table->string('payment_method')->nullable();
            $table->decimal('gateway_fee', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->decimal('refunded_amount', 12, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->string('failure_reason')->nullable();

            $table->index(['payable_type', 'payable_id']);
            $table->index('gateway_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropIndex(['payable_type', 'payable_id']);
            $table->dropIndex(['gateway_transaction_id']);
            $table->dropColumn([
                'payable_type',
                'payable_id',
                'payment_method',
                'gateway_fee',
                'net_amount',
                'refunded_amount',
                'paid_at',
                'metadata',
                'failure_reason',
            ]);
        });
    }
};
