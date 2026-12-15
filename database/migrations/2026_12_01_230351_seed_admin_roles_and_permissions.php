<?php

use App\Services\AdminPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Creates the built-in roles and makes every existing admin a super admin,
 * so nobody loses panel access when permissions start being enforced.
 */
return new class extends Migration
{
    public function up(): void
    {
        AdminPermissions::sync();

        $superAdmin = Role::findByName(AdminPermissions::SUPER_ADMIN, config('auth.defaults.guard', 'web'));

        DB::table('users')->where('role', 'admin')->pluck('id')->each(function (int $userId) use ($superAdmin): void {
            DB::table(config('permission.table_names.model_has_roles'))->insertOrIgnore([
                'role_id' => $superAdmin->id,
                'model_type' => 'App\\Models\\User',
                'model_id' => $userId,
            ]);
        });
    }

    public function down(): void
    {
        // Roles and permissions are dropped with the permission tables.
    }
};
