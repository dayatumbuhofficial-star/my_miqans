<?php

namespace Database\Seeders;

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
        $this->call([
            RoleAndPermissionSeeder::class,
            SiteSettingSeeder::class,
            PaymentGatewaySeeder::class,
            DemoCatalogSeeder::class,
            DemoProductPillarsSeeder::class,
            DemoAcademicSeeder::class,
            DemoExamUpgradeSeeder::class,
            DemoAnnouncementSeeder::class,
            DemoCmsPageSeeder::class,
            DemoAlumniSeeder::class,
            DemoFinanceLedgerSeeder::class,
            DemoCommunitySeeder::class,
            DemoMentorAndAttendanceQualitySeeder::class,
        ]);

        // Ensure all miqans users have NIM, QR token, and affiliate_code backfilled
        app(\App\Services\NimGeneratorService::class)->backfillMiqansUsers();

        // Sync all existing alumni, batches, and teaching staff into community channels
        app(\App\Services\CommunityMembershipService::class)->syncAllExistingAlumniAndStaff();
    }
}
