<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\CommunityGroup;
use App\Models\CommunityGroupMember;
use App\Models\Enrollment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CommunityMembershipService
{
    /**
     * Ensure global lobby group exists.
     */
    public function ensureGlobalLobby(): CommunityGroup
    {
        return CommunityGroup::firstOrCreate(
            ['slug' => 'lobby-umum-miqans'],
            [
                'name' => 'Lobby Umum MIQANS',
                'type' => 'global',
                'description' => 'Ruang silaturahmi, perkenalan, dan diskusi umum seluruh keluarga besar My MIQANS.',
                'is_active' => true,
                'is_locked' => false,
            ]
        );
    }

    /**
     * Ensure alumni forum group exists.
     */
    public function ensureAlumniForum(): CommunityGroup
    {
        return CommunityGroup::firstOrCreate(
            ['slug' => 'forum-alumni-miqans'],
            [
                'name' => 'Forum Alumni MIQANS',
                'type' => 'alumni',
                'description' => 'Ruang jejaring eksklusif, peluang kolaborasi, dan berbagi inspirasi khusus Alumni MIQANS.',
                'is_active' => true,
                'is_locked' => false,
            ]
        );
    }

    /**
     * Ensure a community group exists for a Batch.
     */
    public function ensureBatchGroup(Batch $batch): CommunityGroup
    {
        $existing = CommunityGroup::where('batch_id', $batch->id)->first();
        if ($existing) {
            return $existing;
        }

        $productName = $batch->relationLoaded('product')
            ? $batch->product?->name
            : Product::where('id', $batch->product_id)->value('name');

        $groupName = '# ' . ($productName ?? 'Kelas Full Stack') . ' — ' . $batch->name;

        $slug = Str::slug("kelas-{$batch->code}-{$batch->name}");
        if (CommunityGroup::where('slug', $slug)->exists()) {
            $slug .= '-' . $batch->id;
        }

        return CommunityGroup::create([
            'name' => $groupName,
            'slug' => $slug,
            'type' => 'batch',
            'product_id' => $batch->product_id,
            'batch_id' => $batch->id,
            'description' => "Grup diskusi interaktif peserta {$batch->name} bersama Mentor dan Protokoler MIQA.",
            'is_active' => true,
            'is_locked' => false,
        ]);
    }

    /**
     * Ensure a Batch has its community group and sync Ketua Protokoler, Mentors, and Protokolers as moderators
     * in the Batch group and ensure they are joined to Lobby Umum MIQANS.
     */
    public function syncBatchGroupAndModerators(Batch $batch): ?CommunityGroup
    {
        if (! Schema::hasTable('community_groups') || ! Schema::hasTable('community_group_members')) {
            return null;
        }

        $freshBatch = Batch::with(['product', 'ketuaProtokoler', 'mentors', 'protokolers'])
            ->find($batch->id);

        if (! $freshBatch) {
            return null;
        }

        $batchGroup = $this->ensureBatchGroup($freshBatch);
        $lobby = $this->ensureGlobalLobby();

        $staffUsers = collect();

        if ($freshBatch->ketuaProtokoler) {
            $staffUsers->push($freshBatch->ketuaProtokoler);
        }

        foreach ($freshBatch->mentors as $mentor) {
            $staffUsers->push($mentor);
        }

        foreach ($freshBatch->protokolers as $protokoler) {
            $staffUsers->push($protokoler);
        }

        $staffUsers->unique('id')->each(function (User $staff) use ($batchGroup, $lobby): void {
            $this->addOrUpdateMemberRole($batchGroup, $staff, 'moderator');
            $this->addOrUpdateMemberRole($lobby, $staff, 'moderator');
        });

        return $batchGroup;
    }

    /**
     * Ensure a community group exists for a non-batch Product (Short Class / Digital Product).
     */
    public function ensureProductGroup(Product $product): CommunityGroup
    {
        $existing = CommunityGroup::where('product_id', $product->id)
            ->whereNull('batch_id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $slug = Str::slug("komunitas-{$product->slug}");
        if (CommunityGroup::where('slug', $slug)->exists()) {
            $slug .= '-' . $product->id;
        }

        return CommunityGroup::create([
            'name' => $product->name,
            'slug' => $slug,
            'type' => 'product',
            'product_id' => $product->id,
            'batch_id' => null,
            'description' => "Ruang diskusi peserta dan pembaca {$product->name}.",
            'is_active' => true,
            'is_locked' => false,
        ]);
    }

    /**
     * Idempotently add a user to a community group.
     */
    public function addMember(CommunityGroup $group, User $user, string $role = 'member'): CommunityGroupMember
    {
        return CommunityGroupMember::firstOrCreate(
            [
                'community_group_id' => $group->id,
                'user_id' => $user->id,
            ],
            [
                'role' => $role,
                'joined_at' => now(),
            ]
        );
    }

    /**
     * Add a user to a community group or promote them to moderator/admin if needed.
     */
    public function addOrUpdateMemberRole(CommunityGroup $group, User $user, string $role = 'moderator'): CommunityGroupMember
    {
        $membership = $this->addMember($group, $user, $role);

        if ($role === 'moderator' && $membership->role === 'member') {
            $membership->update(['role' => 'moderator']);
        }

        return $membership;
    }

    /**
     * Automatically sync user into Lobby Umum MIQANS and their Batch/Product community group upon enrollment.
     */
    public function syncUserAfterEnrollment(Enrollment $enrollment): void
    {
        if (! Schema::hasTable('community_groups') || ! Schema::hasTable('community_group_members')) {
            return;
        }

        $enrollment->loadMissing(['user', 'batch', 'product']);
        $user = $enrollment->user;

        if (! $user) {
            return;
        }

        // 1. Always ensure member is in Global Lobby
        $lobby = $this->ensureGlobalLobby();
        $this->addMember($lobby, $user, 'member');

        // 2. Batch group or Product group
        if ($enrollment->batch) {
            $batchGroup = $this->ensureBatchGroup($enrollment->batch);
            $this->addMember($batchGroup, $user, 'member');
        } elseif ($enrollment->product) {
            $productGroup = $this->ensureProductGroup($enrollment->product);
            $this->addMember($productGroup, $user, 'member');
        }

        // 3. Alumni group if user holds alumni status
        $this->syncAlumniGroup($user);
    }

    /**
     * Automatically add user to Forum Alumni MIQANS if user is an alumni.
     */
    public function syncAlumniGroup(User $user): void
    {
        if (! Schema::hasTable('community_groups') || ! Schema::hasTable('community_group_members')) {
            return;
        }

        if (! $user->isAlumni()) {
            return;
        }

        $lobby = $this->ensureGlobalLobby();
        $this->addMember($lobby, $user, 'member');

        $alumniGroup = $this->ensureAlumniForum();
        $this->addMember($alumniGroup, $user, 'member');
    }

    /**
     * Sync all existing alumni, mentors, protokolers, and batches into Global Lobby, Alumni Forum, and Batch groups.
     */
    public function syncAllExistingAlumniAndStaff(): void
    {
        if (! Schema::hasTable('community_groups') || ! Schema::hasTable('community_group_members')) {
            return;
        }

        $lobby = $this->ensureGlobalLobby();
        $alumniGroup = $this->ensureAlumniForum();

        // Sync all existing batches & their moderators
        Batch::with(['product', 'ketuaProtokoler', 'mentors', 'protokolers'])
            ->get()
            ->each(fn (Batch $batch) => $this->syncBatchGroupAndModerators($batch));

        // Sync all existing alumni to Global Lobby & Forum Alumni MIQANS
        User::query()
            ->where(function ($q): void {
                $q->whereHas('alumniProfile')
                    ->orWhereHas('enrollments', fn ($eq) => $eq->where('status', 'graduated'));
            })
            ->get()
            ->each(function (User $alumni) use ($lobby, $alumniGroup): void {
                $this->addMember($lobby, $alumni, 'member');
                $this->addMember($alumniGroup, $alumni, 'member');
            });

        // Sync internal teaching/academic staff (super_admin, admin_internal, mentor, ketua_protokoler, protokoler) to Lobby Umum
        User::query()
            ->whereHas('roles', fn ($rq) => $rq->whereIn('name', [
                'super_admin',
                'admin_internal',
                'mentor',
                'ketua_protokoler',
                'protokoler',
            ]))
            ->get()
            ->each(function (User $staff) use ($lobby): void {
                $this->addOrUpdateMemberRole($lobby, $staff, 'moderator');
            });
    }
}
