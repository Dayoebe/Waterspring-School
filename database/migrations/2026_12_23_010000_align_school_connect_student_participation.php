<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $student = Role::query()->where('name', 'student')->where('guard_name', 'web')->first();
        if ($student) {
            $student->givePermissionTo([
                Permission::findOrCreate('access school connect', 'web'),
                Permission::findOrCreate('send school connect messages', 'web'),
            ]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::query()->where('name', 'student')->where('guard_name', 'web')->first()
            ?->revokePermissionTo('send school connect messages');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
