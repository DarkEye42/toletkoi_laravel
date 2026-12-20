<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('koifind_requests')) {
            Schema::table('koifind_requests', function (Blueprint $table) {
                if (! Schema::hasColumn('koifind_requests', 'bounty')) {
                    $table->decimal('bounty', 12, 2)->nullable()->after('budget_max');
                }
                if (! Schema::hasColumn('koifind_requests', 'bounty_negotiable')) {
                    $table->boolean('bounty_negotiable')->default(false)->after('bounty');
                }
                if (! Schema::hasColumn('koifind_requests', 'bounty_paid_at')) {
                    $table->timestamp('bounty_paid_at')->nullable();
                }
                if (! Schema::hasColumn('koifind_requests', 'paid_bounty_amount')) {
                    $table->decimal('paid_bounty_amount', 12, 2)->nullable();
                }
                if (! Schema::hasColumn('koifind_requests', 'bounty_payment_id')) {
                    $table->unsignedBigInteger('bounty_payment_id')->nullable();
                }
                if (! Schema::hasColumn('koifind_requests', 'cancelled_at')) {
                    $table->timestamp('cancelled_at')->nullable();
                }
            });

            if (Schema::getConnection()->getDriverName() !== 'sqlite'
                && Schema::hasTable('payment_transactions')) {
                try {
                    Schema::table('koifind_requests', function (Blueprint $table) {
                        $table->foreign('bounty_payment_id')
                            ->references('id')
                            ->on('payment_transactions')
                            ->nullOnDelete();
                    });
                } catch (Throwable) {
                }
            }
        }

        if (! Schema::hasTable('koifind_applications')) {
            Schema::create('koifind_applications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('koifind_request_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->text('message')->nullable();
                $table->decimal('offered_bounty', 12, 2)->nullable();
                $table->date('completion_date');
                $table->string('status', 20)->default('pending');
                $table->timestamps();

                $table->unique(['koifind_request_id', 'user_id']);
                $table->index(['koifind_request_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('koifind_applications');

        if (Schema::hasTable('koifind_requests')) {
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                try {
                    Schema::table('koifind_requests', function (Blueprint $table) {
                        $table->dropForeign(['bounty_payment_id']);
                    });
                } catch (Throwable) {
                }
            }

            Schema::table('koifind_requests', function (Blueprint $table) {
                $columns = array_values(array_filter([
                    'bounty',
                    'bounty_negotiable',
                    'bounty_paid_at',
                    'paid_bounty_amount',
                    'bounty_payment_id',
                    'cancelled_at',
                ], fn (string $column) => Schema::hasColumn('koifind_requests', $column)));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
