<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $permissions = collect([
            ['name' => 'Manage Users', 'slug' => 'manage-users'],
            ['name' => 'Manage Roles', 'slug' => 'manage-roles'],
            ['name' => 'Manage Permissions', 'slug' => 'manage-permissions'],
        ])->mapWithKeys(function (array $permission) {
            $model = Permission::query()->updateOrCreate([
                'slug' => $permission['slug'],
            ], [
                'name' => $permission['name'],
            ]);

            return [$permission['slug'] => $model];
        });

        $adminRole = Role::query()->updateOrCreate([
            'slug' => 'admin',
        ], [
            'name' => 'Admin',
        ]);

        Role::query()->updateOrCreate([
            'slug' => 'user',
        ], [
            'name' => 'User',
        ]);

        $adminRole->permissions()->sync($permissions->pluck('id')->all());

        User::query()->updateOrCreate([
            'email' => env('ADMIN_EMAIL', 'admin@cricketstore.test'),
        ], [
            'name' => env('ADMIN_NAME', 'Store Admin'),
            'password' => env('ADMIN_PASSWORD', 'password'),
            'role' => 'admin',
        ]);

        User::query()->updateOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
            'password' => 'password',
            'role' => 'user',
        ]);

        collect([
            ['name' => 'Standard Delivery', 'slug' => 'standard-delivery', 'charge' => 500],
            ['name' => 'Express Delivery', 'slug' => 'express-delivery', 'charge' => 1200],
            ['name' => 'Store Pickup', 'slug' => 'store-pickup', 'charge' => 0],
        ])->each(function (array $method) {
            ShippingMethod::query()->updateOrCreate([
                'slug' => $method['slug'],
            ], [
                'name' => $method['name'],
                'charge' => $method['charge'],
                'status' => 'active',
            ]);
        });
    }
}
