<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminRolePermissionController extends Controller
{
    public function index(): View
    {
        $roleNames = array_keys(config('admin.roles', []));
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $roleNames)
            ->with('permissions')
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function edit(string $roleName): View
    {
        $role = $this->findManagedRole($roleName);
        $permissionGroups = collect(config('admin.permissions', []))
            ->groupBy('group', true);
        $selectedPermissions = $role->permissions->pluck('name')->all();

        return view('admin.roles.edit', compact('role', 'permissionGroups', 'selectedPermissions'));
    }

    public function update(Request $request, string $roleName): RedirectResponse
    {
        $role = $this->findManagedRole($roleName);
        $editablePermissionNames = array_keys(config('admin.permissions', []));
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['required', 'string', Rule::in($editablePermissionNames)],
        ]);

        $permissionNames = collect($validated['permissions'] ?? [])
            ->push('dashboard.view')
            ->unique()
            ->values();
        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $permissionNames)
            ->get();
        $oldPermissionNames = $role->permissions->pluck('name')->all();

        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        ActivityLogger::log(
            'updated',
            'Hak Akses',
            'Memperbarui hak akses kategori '.config('admin.roles.'.$role->name, $role->name),
            $role,
            [
                'role' => $role->name,
                'old_permissions' => $oldPermissionNames,
                'new_permissions' => $permissionNames->all(),
            ]
        );

        return redirect()
            ->route('admin.roles.index')
            ->with('success', 'Hak akses kategori berhasil diperbarui.');
    }

    private function findManagedRole(string $roleName): Role
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->where('name', $roleName)
            ->whereIn('name', array_keys(config('admin.roles', [])))
            ->firstOrFail();
    }
}
