<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Create the three application roles. Our policies only ever check
     * these roles (hasRole), so no granular permissions are seeded.
     */
    public function run(): void
    {
        foreach (['admin', 'teacher', 'student'] as $role) {
            Role::findOrCreate($role);
        }
    }
}
