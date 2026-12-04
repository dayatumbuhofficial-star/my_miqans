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
    }
}
