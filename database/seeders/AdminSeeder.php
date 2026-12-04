<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $viewerRole = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);

        $viewPermissions = Permission::query()
            ->where('guard_name', 'web')
            ->pluck('name')
            ->filter(fn (string $name): bool => str_starts_with($name, 'View:')
                || str_starts_with($name, 'ViewAny:')
                || str_starts_with($name, 'view_'))
            ->values();
        $viewerRole->syncPermissions($viewPermissions);

        if (app()->environment(['local', 'testing'])) {
            $admin = User::updateOrCreate(
                ['email' => 'admin@gmail.com'],
                [
                    'name' => 'Viewer Admin',
                    'password' => Hash::make('admin'),
                    'email_verified_at' => now(),
                ]
            );
            $admin->syncRoles([$viewerRole]);
        } else {
            $legacyAdmin = User::where('email', 'admin@gmail.com')->first();
            if ($legacyAdmin) {
                $legacyAdmin->syncRoles([$viewerRole]);
            }
        }

        foreach (['abdul.muhshi@bps.go.id', 'muammal.adib@bps.go.id'] as $superAdminEmail) {
            $user = User::where('email', $superAdminEmail)->first();
            if ($user) {
                $user->assignRole('super_admin');
            }
        }
    }
}
