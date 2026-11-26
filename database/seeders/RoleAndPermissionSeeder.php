<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds for MIQA 4 Organizational Pillars & RBAC.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        /**
         * Daftar Role Sesuai 4 Pilar Organisasi MIQA:
         * - Super Admin: super_admin
         * - Pilar 1 (Operasional): admin_internal, finance, hrd, general_affair
         * - Pilar 2 (Program & Produk): mentor, ketua_protokoler, protokoler
         * - Pilar 3 (Marketing): marketing
         * - Pilar 4 (Audience): miqans
         */
        $roles = [
            // System Admin
            'super_admin',

            // Operasional
            'admin_internal',
            'finance',
            'hrd',
            'general_affair',

            // Program & Produk
            'mentor',
            'ketua_protokoler',
            'protokoler',

            // Marketing
            'marketing',

            // Audience (Peserta / Murid & Alumni)
            'miqans',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        // Pastikan permission dasar untuk Role & User Resource tersedia
        $entities = ['Role', 'User'];
        $actions = [
            'ViewAny',
            'View',
            'Create',
            'Update',
            'Delete',
            'DeleteAny',
            'ForceDelete',
            'ForceDeleteAny',
            'Restore',
            'RestoreAny',
            'Replicate',
            'Reorder',
        ];

        foreach ($entities as $entity) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => "{$action}:{$entity}",
                    'guard_name' => 'web',
                ]);
            }
        }

        // Berikan semua permission ke super_admin & permission manajemen user ke admin_internal
        $allPermissions = Permission::where('guard_name', 'web')->get();

        $superAdminRole = Role::findByName('super_admin', 'web');
        $superAdminRole->syncPermissions($allPermissions);

        $adminInternalRole = Role::findByName('admin_internal', 'web');
        $userPermissions = $allPermissions->filter(
            fn (Permission $permission): bool => str_ends_with($permission->name, ':User')
        );
        $adminInternalRole->syncPermissions($userPermissions);

        // 1. Pastikan akun Super Admin (admin@miqa.web.id) mendapat role super_admin
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@miqa.web.id'],
            [
                'name' => 'Super Admin MIQA',
                'password' => Hash::make('password'),
            ]
        );
        $superAdmin->syncRoles(['super_admin']);

        // 2. Buat akun demo murid/peserta (miqans@miqa.web.id) dengan role miqans
        $miqansUser = User::firstOrCreate(
            ['email' => 'miqans@miqa.web.id'],
            [
                'name' => 'Demo Peserta MIQANS',
                'password' => Hash::make('password'),
            ]
        );
        $miqansUser->syncRoles(['miqans']);
    }
}
