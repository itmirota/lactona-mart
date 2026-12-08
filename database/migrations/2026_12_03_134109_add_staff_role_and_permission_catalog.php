<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissionNames = [
            'orders.manage',
            'activity-logs.view',
        ];

        $permissions = collect($permissionNames)
            ->map(fn (string $permissionName): Permission => Permission::findOrCreate($permissionName, 'web'));

        Role::findOrCreate(User::ROLE_ADMIN, 'web')
            ->givePermissionTo(Permission::findOrCreate('users.manage', 'web'));

        $staff = Role::findOrCreate(User::ROLE_STAFF, 'web');
        $staff->givePermissionTo(Permission::findOrCreate('dashboard.view', 'web'));

        Role::findOrCreate(User::ROLE_SUPERADMIN, 'web')->givePermissionTo($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $admin = Role::query()
            ->where('guard_name', 'web')
            ->where('name', User::ROLE_ADMIN)
            ->first();
        $accountPermission = Permission::query()
            ->where('guard_name', 'web')
            ->where('name', 'users.manage')
            ->first();

        if ($admin && $accountPermission) {
            $admin->revokePermissionTo($accountPermission);
        }

        Role::query()
            ->where('guard_name', 'web')
            ->where('name', User::ROLE_STAFF)
            ->delete();

        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', ['orders.manage', 'activity-logs.view'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
