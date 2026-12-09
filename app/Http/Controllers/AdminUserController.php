<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->whereHas('roles', function (Builder $query): void {
                $query->whereIn('name', array_keys(config('admin.roles', [])))
                    ->where('guard_name', 'web');
            })
            ->whereDoesntHave('roles', function (Builder $query): void {
                $query->where('name', User::ROLE_SUPERADMIN)
                    ->where('guard_name', 'web');
            })
            ->with('roles')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        $roles = $this->roleOptions();

        return view('admin.users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in(array_keys($this->roleOptions()))],
        ]);

        $roleName = $validated['role'];
        unset($validated['role']);

        $user = User::create($validated);
        $user->assignRole($roleName);

        ActivityLogger::log(
            'created',
            'Akun Dashboard',
            "Membuat akun dashboard {$user->name}",
            $user,
            [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $roleName,
            ]
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun dashboard berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        $this->ensureManagedRoleUser($user);
        $roles = $this->roleOptions();

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureManagedRoleUser($user);

        $oldData = [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->getRoleNames()->first(),
            'is_active' => $user->is_active,
        ];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
            'role' => ['required', 'string', Rule::in(array_keys($this->roleOptions()))],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->is_active = (bool) $validated['is_active'];

        if (filled($validated['password'] ?? null)) {
            $user->password = $validated['password'];
        }

        $user->save();
        $user->syncRoles($validated['role']);

        ActivityLogger::log(
            'updated',
            'Akun Dashboard',
            "Memperbarui akun dashboard {$user->name}",
            $user,
            [
                'old' => $oldData,
                'new' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $validated['role'],
                    'is_active' => $user->is_active,
                ],
            ]
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun dashboard berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureManagedRoleUser($user);

        ActivityLogger::log(
            'deleted',
            'Akun Dashboard',
            "Menghapus akun dashboard {$user->name}",
            $user,
            [
                'name' => $user->name,
                'email' => $user->email,
            ]
        );

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun dashboard berhasil dihapus.');
    }

    private function ensureManagedRoleUser(User $user): void
    {
        abort_unless(
            ! $user->hasRole(User::ROLE_SUPERADMIN)
                && $user->hasAnyRole(array_keys(config('admin.roles', []))),
            404
        );
    }

    /**
     * @return array<string, string>
     */
    private function roleOptions(): array
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_keys(config('admin.roles', [])))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Role $role): array => [
                $role->name => config('admin.roles.'.$role->name, Str::headline($role->name)),
            ])
            ->all();
    }
}
