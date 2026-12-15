<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('email')->constrained('clients')->nullOnDelete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('view_client_billing', 'web');
        Role::findOrCreate('admin', 'web')->givePermissionTo('view_client_billing');
        Role::findOrCreate('client', 'web')->syncPermissions(['view_client_billing']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::where('name', 'view_client_billing')->where('guard_name', 'web')->delete();
        Role::where('name', 'client')->where('guard_name', 'web')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_id');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
