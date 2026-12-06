<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\CommunityGroup;
use App\Models\CommunityMessage;
use App\Models\Product;
use App\Models\User;
use App\Services\CommunityMembershipService;
use Illuminate\Database\Seeder;

class DemoCommunitySeeder extends Seeder
{
    /**
     * Seed default MIQANS community channels, memberships, pinned welcome message, and class share card.
     */
    public function run(): void
    {
        /** @var CommunityMembershipService $service */
        $service = app(CommunityMembershipService::class);

        $superAdmin = User::where('email', 'admin@miqa.web.id')->first();
        $batch9 = Batch::where('code', 'MIQA-B9')->first();
        $shortClass = Product::where('slug', 'short-class-public-speaking-qurani')->first();

        // 1. Seed 3 core channels
        $lobby = $service->ensureGlobalLobby();
        if (! $lobby->created_by && $superAdmin) {
            $lobby->update(['created_by' => $superAdmin->id]);
        }

        $batch9Group = $batch9
            ? $service->ensureBatchGroup($batch9)
            : CommunityGroup::firstOrCreate(
                ['slug' => 'kelas-full-stack-batch-9'],
                [
                    'name' => 'Kelas Full Stack — Batch 9',
                    'type' => 'batch',
                    'product_id' => null,
                    'batch_id' => null,
                    'description' => 'Ruang diskusi resmi peserta Kelas Full Stack Batch 9 bersama Mentor & Protokoler MIQA.',
                    'is_active' => true,
                    'is_locked' => false,
                    'created_by' => $superAdmin?->id,
                ]
            );

        if ($batch9 && $superAdmin && ! $batch9Group->created_by) {
            $batch9Group->update(['created_by' => $superAdmin->id]);
        }

        $alumniGroup = $service->ensureAlumniForum();
        if (! $alumniGroup->created_by && $superAdmin) {
            $alumniGroup->update(['created_by' => $superAdmin->id]);
        }

        // 2. Sync demo accounts
        $staffEmails = [
            'admin@miqa.web.id' => 'admin',
            'mentor@miqa.web.id' => 'moderator',
            'ketua.protokoler@miqa.web.id' => 'moderator',
        ];

        foreach ($staffEmails as $email => $role) {
            $staff = User::where('email', $email)->first();
            if ($staff) {
                $service->addMember($lobby, $staff, $role);
                $service->addMember($batch9Group, $staff, $role);
                $service->addMember($alumniGroup, $staff, $role);
            }
        }

        $demoStudent = User::where('email', 'miqans@miqa.web.id')->first();
        if ($demoStudent) {
            $service->addMember($lobby, $demoStudent, 'member');
            $service->addMember($batch9Group, $demoStudent, 'member');
        }

        foreach (['alumni.batch7@miqa.web.id', 'alumni.batch8@miqa.web.id'] as $alumniEmail) {
            $alumni = User::where('email', $alumniEmail)->first();
            if ($alumni) {
                $service->addMember($lobby, $alumni, 'member');
                $service->addMember($alumniGroup, $alumni, 'member');
            }
        }

        // 3. Seed 2 initial messages (1 Pinned Welcome + 1 Share Kelas Short Class)
        if ($superAdmin && ! CommunityMessage::where('community_group_id', $lobby->id)->exists()) {
            CommunityMessage::create([
                'community_group_id' => $lobby->id,
                'user_id' => $superAdmin->id,
                'body' => "Assalamu'alaikum warahmatullahi wabarakatuh! Selamat datang di Komunitas Interaktif My MIQANS. Silakan saling menyapa, berdiskusi positif, dan berbagi rekomendasi kelas bermanfaat di sini.",
                'is_pinned' => true,
            ]);

            if ($shortClass) {
                CommunityMessage::create([
                    'community_group_id' => $lobby->id,
                    'user_id' => $superAdmin->id,
                    'body' => 'Rekomendasi kelas singkat buat sahabat MIQANS yang ingin mengasah retorika dakwah & public speaking! Bisa klik langsung kartu di bawah ini:',
                    'shared_product_id' => $shortClass->id,
                    'is_pinned' => false,
                ]);
            }
        }
    }
}
