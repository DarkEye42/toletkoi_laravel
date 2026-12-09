<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_profiles') && DB::getDriverName() !== 'sqlite') {
            Schema::table('user_profiles', function (Blueprint $table) {
                $table->text('nid_number')->nullable()->change();
            });
        }

        // Synchronize custom user_roles pivot with existing Spatie model_has_roles
        // assignments so primary-role lookups and admin role filters agree.
        if (Schema::hasTable('user_roles') && Schema::hasTable('model_has_roles')) {
            $assignments = DB::table('model_has_roles')
                ->where('model_type', User::class)
                ->orderBy('role_id')
                ->get(['model_id', 'role_id']);

            $hasPrimary = DB::table('user_roles')
                ->where('is_primary', true)
                ->pluck('user_id')
                ->flip()
                ->all();

            $now = now();

            foreach ($assignments as $assignment) {
                $userId = (int) $assignment->model_id;
                $roleId = (int) $assignment->role_id;

                $exists = DB::table('user_roles')
                    ->where('user_id', $userId)
                    ->where('role_id', $roleId)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $isPrimary = ! isset($hasPrimary[$userId]);
                if ($isPrimary) {
                    $hasPrimary[$userId] = true;
                }

                DB::table('user_roles')->insert([
                    'user_id' => $userId,
                    'role_id' => $roleId,
                    'is_primary' => $isPrimary,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: keeps synchronized user_roles rows and
        // avoids truncating encrypted nid_number values.
    }
};
