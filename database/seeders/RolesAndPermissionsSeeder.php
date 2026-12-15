<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Permissions list
        $permissions = [
            'view_projects',
            'manage_projects',
            'view_tasks',
            'manage_tasks',
            'view_deadlines',
            'view_calendar',
            'view_activity',
            'view_credentials',
            'manage_credentials',
            'view_clients',
            'manage_clients',
            'view_pci_dss',
            'manage_pci_dss',
            'view_tariffs',
            'manage_tariffs',
            'view_scam_links',
            'manage_scam_links',
            'view_reports',
            'manage_users',
            'manage_partners',
            'view_client_billing',
            'view_own_earnings',
        ];

        foreach ($permissions as $p) {
            Permission::findOrCreate($p, 'web');
        }

        // Create roles and assign permissions
        $adminRole = Role::findOrCreate('admin', 'web');
        $adminRole->syncPermissions($permissions);

        $managerRole = Role::findOrCreate('manager', 'web');
        $managerRole->syncPermissions([
            'view_projects',
            'manage_projects',
            'view_tasks',
            'manage_tasks',
            'view_deadlines',
            'view_calendar',
            'view_activity',
            'view_credentials',
            'manage_credentials',
            'view_clients',
            'manage_clients',
            'view_pci_dss',
            'manage_pci_dss',
            'view_tariffs',
            'manage_tariffs',
            'view_scam_links',
            'manage_scam_links',
            'view_reports',
            'view_own_earnings',
        ]);

        $curatorRole = Role::findOrCreate('curator', 'web');
        $curatorRole->syncPermissions([
            'view_projects',
            'view_tasks',
            'manage_tasks',
            'view_deadlines',
            'view_calendar',
            'view_activity',
            'view_credentials',
            'view_clients',
            'manage_clients',
            'view_pci_dss',
            'view_tariffs',
            'view_scam_links',
            'manage_scam_links',
            'manage_users',
            'view_own_earnings',
        ]);

        $workerRole = Role::findOrCreate('worker', 'web');
        $workerRole->syncPermissions([
            'view_projects',
            'view_tasks',
            'manage_tasks',
            'view_deadlines',
            'view_calendar',
            'view_activity',
            'view_scam_links',
            'view_own_earnings',
        ]);

        // External partners only get the partner cabinet
        $partnerRole = Role::findOrCreate('partner', 'web');
        $partnerRole->syncPermissions(['view_own_earnings']);

        // Clients only get their billing cabinet
        Role::findOrCreate('client', 'web')->syncPermissions(['view_client_billing']);

        // Create default users (idempotent, using updateOrCreate)
        $admin = User::updateOrCreate(
            ['email' => 'admin@projecthub.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles([$adminRole]);

        $manager = User::updateOrCreate(
            ['email' => 'manager@projecthub.com'],
            [
                'name' => 'Manager User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $manager->syncRoles([$managerRole]);

        $curator = User::updateOrCreate(
            ['email' => 'curator@projecthub.com'],
            [
                'name' => 'Curator User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $curator->syncRoles([$curatorRole]);

        $worker = User::updateOrCreate(
            ['email' => 'worker@projecthub.com'],
            [
                'name' => 'Worker User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        $worker->syncRoles([$workerRole]);
    }
}
