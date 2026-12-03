<?php

namespace Database\Seeders;

use App\Models\AlumniProfile;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoAlumniSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'miqans', 'guard_name' => 'web']);

        // 1. Contoh Akun Alumni Lama Batch 7
        $alumniBatch7 = User::firstOrCreate(
            ['email' => 'alumni.batch7@miqa.web.id'],
            [
                'name' => 'Alumni Batch 7 MIQA',
                'password' => Hash::make('password'),
            ]
        );
        if (! $alumniBatch7->hasRole('miqans')) {
            $alumniBatch7->assignRole('miqans');
        }

        AlumniProfile::firstOrCreate(
            ['user_id' => $alumniBatch7->id],
            [
                'graduation_batch' => 'Batch 7',
                'profession' => 'Trainer Public Speaking & Dai Muda',
                'city' => 'Bandung',
                'bio' => 'Alumni MIQA Batch 7 yang aktif membina komunitas retorika dakwah pemuda dan kajian kreatif di Jawa Barat.',
                'instagram_url' => 'https://instagram.com/miqa.batch7',
                'linkedin_url' => 'https://linkedin.com/in/alumni-miqa-batch7',
                'is_directory_visible' => true,
                'verified_at' => now(),
            ]
        );

        // 2. Contoh Akun Alumni Lama Batch 8
        $alumniBatch8 = User::firstOrCreate(
            ['email' => 'alumni.batch8@miqa.web.id'],
            [
                'name' => 'Alumni Batch 8 MIQA',
                'password' => Hash::make('password'),
            ]
        );
        if (! $alumniBatch8->hasRole('miqans')) {
            $alumniBatch8->assignRole('miqans');
        }

        AlumniProfile::firstOrCreate(
            ['user_id' => $alumniBatch8->id],
            [
                'graduation_batch' => 'Batch 8',
                'profession' => 'Content Creator Dakwah & Podcaster',
                'city' => 'Jakarta Selatan',
                'bio' => 'Alumni MIQA Batch 8 yang berfokus pada produksi konten dakwah digital dan mentoring generasi Z.',
                'instagram_url' => 'https://instagram.com/miqa.batch8',
                'linkedin_url' => 'https://linkedin.com/in/alumni-miqa-batch8',
                'is_directory_visible' => true,
                'verified_at' => now(),
            ]
        );

        // 3. Kupon Khusus Alumni: ALUMNIMIQA20 (Diskon 20%, is_alumni_only = true)
        Coupon::firstOrCreate(
            ['code' => 'ALUMNIMIQA20'],
            [
                'discount_type' => 'percent',
                'discount_value' => 20,
                'max_uses' => null,
                'used_count' => 0,
                'valid_from' => now()->subDay(),
                'valid_until' => null,
                'is_active' => true,
                'is_alumni_only' => true,
            ]
        );
    }
}
