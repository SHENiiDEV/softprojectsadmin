<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Admins manage partners and see every accrual; everybody (partners included) sees their own earnings.
     * The partner role has nothing else: it only gets the partner cabinet.
     *
     * @var array<string, list<string>>
     */
    private array $rolePermissions = [
        'admin' => ['manage_partners', 'view_own_earnings'],
        'manager' => ['view_own_earnings'],
        'curator' => ['view_own_earnings'],
        'worker' => ['view_own_earnings'],
        'partner' => ['view_own_earnings'],
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->rolePermissions as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');

            foreach ($permissions as $permission) {
                Permission::findOrCreate($permission, 'web');
                $role->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::whereIn('name', ['manage_partners', 'view_own_earnings'])->where('guard_name', 'web')->delete();
        Role::where('name', 'partner')->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
