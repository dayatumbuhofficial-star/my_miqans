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

            // Creator / Tutor Marketplace Seller
            'creator',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        // Pastikan permission Filament Shield untuk semua Resource di Panel /admin tersedia
        $entities = [
            'Role',
            'User',
            'Product',
            'ProductCategory',
            'Batch',
            'PaymentGateway',
            'Coupon',
            'Order',
            'BillingInvoice',
            'NotificationLog',
            'LearningSession',
            'Exam',
            'Enrollment',
            'StockMovement',
            'StaffProfile',
            'ContentPlan',
            'TrackingPixel',
            'Page',
            'Announcement',
            'Certificate',
            'AlumniProfile',
            'MiqansCrm',
            'CashAccount',
            'CashTransaction',
            'CommunityGroup',
            'MentorProfile',
            'AffiliatePayout',
            'CreatorPayout',
        ];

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

        Permission::firstOrCreate([
            'name' => 'View:BillingCountdownPage',
            'guard_name' => 'web',
        ]);

        Permission::firstOrCreate([
            'name' => 'View:FinancialReportPage',
            'guard_name' => 'web',
        ]);

        Permission::firstOrCreate([
            'name' => 'View:AttendanceQualityPage',
            'guard_name' => 'web',
        ]);

        $allPermissions = Permission::where('guard_name', 'web')->get();

        // 1. super_admin: semua permission
        $superAdminRole = Role::findByName('super_admin', 'web');
        $superAdminRole->syncPermissions($allPermissions);

        // 2. admin_internal: akses semua menu operasional, katalog & akademik (kecuali Role)
        $adminInternalRole = Role::findByName('admin_internal', 'web');
        $adminInternalPermissions = $allPermissions->filter(
            fn (Permission $p): bool => ! str_ends_with($p->name, ':Role')
        );
        $adminInternalRole->syncPermissions($adminInternalPermissions);

        // 3. finance: akses PaymentGatewayResource, OrderResource, BillingInvoiceResource, NotificationLogResource
        $financeRole = Role::findByName('finance', 'web');
        $financePermissions = $allPermissions->filter(
            fn (Permission $p): bool => str_ends_with($p->name, ':PaymentGateway')
                || str_ends_with($p->name, ':Order')
                || str_ends_with($p->name, ':BillingInvoice')
                || str_ends_with($p->name, ':NotificationLog')
                || str_ends_with($p->name, ':MiqansCrm')
                || str_ends_with($p->name, ':CashAccount')
                || str_ends_with($p->name, ':CashTransaction')
                || str_ends_with($p->name, ':AffiliatePayout')
                || str_ends_with($p->name, ':CreatorPayout')
                || $p->name === 'View:BillingCountdownPage'
                || $p->name === 'View:FinancialReportPage'
        );
        $financeRole->syncPermissions($financePermissions);

        // 4. general_affair: akses StockMovementResource, OrderResource (pengiriman/resi), & lihat ProductResource
        $gaRole = Role::findByName('general_affair', 'web');
        $gaPermissions = $allPermissions->filter(
            fn (Permission $p): bool => str_ends_with($p->name, ':StockMovement')
                || str_ends_with($p->name, ':Order')
                || in_array($p->name, ['ViewAny:Product', 'View:Product'], true)
        );
        $gaRole->syncPermissions($gaPermissions);

        // 5. hrd: akses StaffProfileResource & lihat UserResource
        $hrdRole = Role::findByName('hrd', 'web');
        $hrdPermissions = $allPermissions->filter(
            fn (Permission $p): bool => str_ends_with($p->name, ':StaffProfile')
                || str_ends_with($p->name, ':MentorProfile')
                || in_array($p->name, ['ViewAny:User', 'View:User', 'Create:User', 'Update:User'], true)
        );
        $hrdRole->syncPermissions($hrdPermissions);

        // 6. marketing: akses CouponResource, ContentPlanResource, TrackingPixelResource, PageResource, AnnouncementResource, AlumniProfileResource, & lihat ProductResource + OrderResource (UTM tracking)
        $marketingRole = Role::findByName('marketing', 'web');
        $marketingPermissions = $allPermissions->filter(
            fn (Permission $p): bool => str_ends_with($p->name, ':Coupon')
                || str_ends_with($p->name, ':ProductCategory')
                || str_ends_with($p->name, ':ContentPlan')
                || str_ends_with($p->name, ':TrackingPixel')
                || str_ends_with($p->name, ':Page')
                || str_ends_with($p->name, ':Announcement')
                || str_ends_with($p->name, ':AlumniProfile')
                || str_ends_with($p->name, ':MiqansCrm')
                || str_ends_with($p->name, ':CommunityGroup')
                || str_ends_with($p->name, ':AffiliatePayout')
                || in_array($p->name, ['ViewAny:Product', 'View:Product', 'ViewAny:Order', 'View:Order'], true)
        );
        $marketingRole->syncPermissions($marketingPermissions);

        // 7. mentor: akses LearningSessionResource, ExamResource, AnnouncementResource, CertificateResource, dan EnrollmentResource
        $mentorRole = Role::findByName('mentor', 'web');
        $mentorPermissions = $allPermissions->filter(
            fn (Permission $p): bool => str_ends_with($p->name, ':LearningSession')
                || str_ends_with($p->name, ':Exam')
                || str_ends_with($p->name, ':Announcement')
                || str_ends_with($p->name, ':CommunityGroup')
                || in_array($p->name, [
                    'ViewAny:Certificate',
                    'View:Certificate',
                    'ViewAny:Enrollment',
                    'View:Enrollment',
                    'ViewAny:Batch',
                    'View:Batch',
                    'ViewAny:MiqansCrm',
                    'View:MiqansCrm',
                    'View:AttendanceQualityPage',
                ], true)
        );
        $mentorRole->syncPermissions($mentorPermissions);

        // 8. ketua_protokoler: akses BatchResource, LearningSessionResource, ExamResource, AnnouncementResource, CertificateResource, AlumniProfileResource, dan EnrollmentResource
        $ketuaProtokolerRole = Role::findByName('ketua_protokoler', 'web');
        $ketuaProtokolerPermissions = $allPermissions->filter(
            fn (Permission $p): bool => str_ends_with($p->name, ':LearningSession')
                || str_ends_with($p->name, ':Exam')
                || str_ends_with($p->name, ':Enrollment')
                || str_ends_with($p->name, ':Announcement')
                || str_ends_with($p->name, ':Certificate')
                || str_ends_with($p->name, ':AlumniProfile')
                || str_ends_with($p->name, ':MiqansCrm')
                || str_ends_with($p->name, ':CommunityGroup')
                || str_ends_with($p->name, ':MentorProfile')
                || $p->name === 'View:BillingCountdownPage'
                || $p->name === 'View:AttendanceQualityPage'
                || in_array($p->name, [
                    'ViewAny:Batch',
                    'View:Batch',
                    'Update:Batch',
                    'ViewAny:Product',
                    'View:Product',
                ], true)
        );
        $ketuaProtokolerRole->syncPermissions($ketuaProtokolerPermissions);

        // 9. protokoler: akses LearningSessionResource (absensi) dan EnrollmentResource (rekap kehadiran)
        $protokolerRole = Role::findByName('protokoler', 'web');
        $protokolerPermissions = $allPermissions->filter(
            fn (Permission $p): bool => str_ends_with($p->name, ':LearningSession')
                || str_ends_with($p->name, ':CommunityGroup')
                || $p->name === 'View:AttendanceQualityPage'
                || in_array($p->name, [
                    'ViewAny:Enrollment',
                    'View:Enrollment',
                    'Update:Enrollment',
                    'ViewAny:Batch',
                    'View:Batch',
                ], true)
        );
        $protokolerRole->syncPermissions($protokolerPermissions);

        // Pastikan akun Super Admin (admin@miqa.web.id) mendapat role super_admin
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@miqa.web.id'],
            [
                'name' => 'Super Admin MIQA',
                'password' => Hash::make('password'),
            ]
        );
        $superAdmin->syncRoles(['super_admin']);

        // Buat akun demo murid/peserta (miqans@miqa.web.id) dengan role miqans
        $miqansUser = User::firstOrCreate(
            ['email' => 'miqans@miqa.web.id'],
            [
                'name' => 'Demo Peserta MIQANS',
                'password' => Hash::make('password'),
            ]
        );
        $miqansUser->syncRoles(['miqans']);

        // Buat akun demo kreator/tutor (creator@miqa.web.id) dengan role creator
        $creatorUser = User::firstOrCreate(
            ['email' => 'creator@miqa.web.id'],
            [
                'name' => 'Demo Kreator MIQA',
                'password' => Hash::make('password'),
                'creator_specialty' => 'E-Learning & Digital Dakwah',
                'creator_bio' => 'Kreator & Tutor produk digital resmi di MIQA Creator Center.',
            ]
        );
        $creatorUser->syncRoles(['creator']);

        // Backfill NIM & member_qr_token untuk semua user miqans yang sudah ada
        app(\App\Services\NimGeneratorService::class)->backfillMiqansUsers();
    }
}
