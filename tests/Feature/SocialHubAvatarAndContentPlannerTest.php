<?php

namespace Tests\Feature;

use App\Filament\Miqans\Pages\SocialHubPage;
use App\Filament\Resources\ContentPlans\Pages\ListContentPlans;
use App\Models\CommunityGroup;
use App\Models\CommunityMessage;
use App\Models\ContentPlan;
use App\Models\SocialPost;
use App\Models\User;
use App\Services\CommunityMembershipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SocialHubAvatarAndContentPlannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_avatar_renders_in_miqans_community_chat_and_admin_moderation(): void
    {
        $admin = User::role('super_admin')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $student->update([
            'avatar_path' => 'avatars/demo-student-stage8.jpg',
        ]);
        $admin->update([
            'avatar_path' => 'https://example.com/oauth-admin-avatar.jpg',
        ]);

        $this->assertStringContainsString('/storage/avatars/demo-student-stage8.jpg', (string) $student->avatar_url);
        $this->assertSame('https://example.com/oauth-admin-avatar.jpg', $admin->profile_photo_url);

        $lobby = app(CommunityMembershipService::class)->ensureGlobalLobby();
        app(CommunityMembershipService::class)->addMember($lobby, $student, 'member');

        CommunityMessage::create([
            'community_group_id' => $lobby->id,
            'user_id' => $student->id,
            'body' => 'Halo sahabat MIQANS dari Stage 8!',
            'is_pinned' => false,
        ]);
        CommunityMessage::create([
            'community_group_id' => $lobby->id,
            'user_id' => $admin->id,
            'body' => 'Selamat datang di ruang diskusi!',
            'is_pinned' => false,
        ]);

        // Verify in /miqans/community
        $this->actingAs($student)
            ->get('/miqans/community')
            ->assertStatus(200)
            ->assertSee('avatars/demo-student-stage8.jpg')
            ->assertSee('https://example.com/oauth-admin-avatar.jpg');

        // Verify in Admin Community Chat Moderation
        $this->flushSession();
        $this->actingAs($admin)
            ->get($this->adminUrl('community-chat'))
            ->assertStatus(200)
            ->assertSee('avatars/demo-student-stage8.jpg')
            ->assertSee('https://example.com/oauth-admin-avatar.jpg');
    }

    public function test_social_hub_full_flow_create_post_like_comment_share_and_subscribe(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $mentor = User::role('mentor')->first() ?? User::role('super_admin')->firstOrFail();

        // HTTP 200 on /miqans/social-hub
        $this->actingAs($student)
            ->get('/miqans/social-hub')
            ->assertStatus(200)
            ->assertSee('Sosial Hub MIQANS');

        // 1. Create a post via Livewire
        Livewire::actingAs($student)
            ->test(SocialHubPage::class)
            ->set('postContent', 'Alhamdulillah menyelesaikan modul tahsin minggu ini!')
            ->set('postCategory', 'Inspirasi')
            ->call('createPost')
            ->assertHasNoErrors();

        $post = SocialPost::where('user_id', $student->id)->latest()->first();
        $this->assertNotNull($post);
        $this->assertSame('Inspirasi', $post->category);

        // 2. Toggle Like, Add Comment, Record Share, and Subscribe/Follow another user
        Livewire::actingAs($student)
            ->test(SocialHubPage::class)
            ->call('toggleLike', $post->id)
            ->set("commentBodies.{$post->id}", 'MasyaAllah, semangat terus!')
            ->call('addComment', $post->id)
            ->call('recordShare', $post->id)
            ->call('toggleFollow', $mentor->id);

        $post->refresh();
        $this->assertSame(1, $post->likes_count);
        $this->assertSame(1, $post->comments_count);
        $this->assertSame(1, $post->shares_count);
        $this->assertTrue($student->isFollowing($mentor));

        // 3. Verify page renders the created post & comment cleanly
        $this->actingAs($student)
            ->get('/miqans/social-hub')
            ->assertStatus(200)
            ->assertSee('Alhamdulillah menyelesaikan modul tahsin minggu ini!');
    }

    public function test_content_planner_renders_kanban_and_calendar_and_updates_status(): void
    {
        $admin = User::role('super_admin')->firstOrFail();

        $plan = ContentPlan::create([
            'title' => 'Reels Peluncuran Sosial Hub MIQANS',
            'platform' => 'instagram',
            'pic_id' => $admin->id,
            'brief' => 'Highlight fitur like, komentar, dan subscribe Sosial Hub.',
            'scheduled_date' => now()->toDateString(),
            'status' => 'draft',
        ]);

        // Default Kanban view responds 200
        $this->actingAs($admin)
            ->get($this->adminUrl('content-plans'))
            ->assertStatus(200)
            ->assertSee('Kanban Board')
            ->assertSee('Kalender Jadwal')
            ->assertSee('Reels Peluncuran Sosial Hub MIQANS');

        // Switch to calendar and move status via Livewire
        Livewire::actingAs($admin)
            ->test(ListContentPlans::class)
            ->call('moveStatus', $plan->id, 'in_production')
            ->call('setViewMode', 'calendar')
            ->assertSee('Jadwal Tayang')
            ->assertSee('Reels Peluncuran Sosial Hub MIQANS');

        $this->assertSame('in_production', $plan->fresh()->status);
    }

    public function test_modernized_admin_miqans_creator_and_storefront_pages_respond_200(): void
    {
        $admin = User::role('super_admin')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        $this->get('/')->assertStatus(200);

        $this->actingAs($admin)
            ->get($this->adminUrl('products'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get($this->adminUrl('alumni-profiles'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get($this->adminUrl('enrollments'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get($this->adminUrl('exams'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get($this->adminUrl('certificates'))
            ->assertStatus(200);

        $this->flushSession();
        $this->actingAs($student)
            ->get('/miqans/profile')
            ->assertStatus(200);

        $this->flushSession();
        $this->actingAs($admin)
            ->get('/creator')
            ->assertStatus(200);
    }
}
