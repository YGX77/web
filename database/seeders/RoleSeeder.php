<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('lms.default_roles') as $name => $role) {
            Role::updateOrCreate(['name' => $name], ['label' => $role['label'], 'permissions' => $role['permissions'], 'is_system' => true]);
        }
    }
}
