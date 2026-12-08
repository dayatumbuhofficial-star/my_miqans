<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\CommunityMessage;
use App\Models\Enrollment;
use App\Models\Lead;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PageWidget;
use App\Models\Product;
use App\Models\SocialPost;
use App\Models\User;
use App\Services\CommunityMembershipService;
use App\Services\Notifications\MiqansUnreadBadgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SppWidgetAndRealtimeBadgesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_cms_spp_reregistration_widget_renders_and_looks_up_unpaid_spp_by_nim_phone_email(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $student->update([
            'nim' => 'MIQA-2026-8888',
            'phone' => '6281234568888',
        ]);

        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();

        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $student->id, 'product_id' => $batchProduct->id, 'batch_id' => $batch->id],
            ['status' => 'active', 'enrolled_at' => now()]
        );

        $invoice = BillingInvoice::create([
            'invoice_number' => 'INV-SPP-WIDGET-001',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 3,
            'amount' => 400000,
            'due_date' => now()->addDays(4)->toDateString(),
            'status' => 'unpaid',
        ]);

        $page = Page::create([
            'title' => 'Bayar SPP & Daftar Ulang',
            'slug' => 'bayar-spp-daftar-ulang',
            'is_published' => true,
            'is_homepage' => false,
        ]);

        $section = PageSection::create([
            'page_id' => $page->id,
            'name' => 'Section SPP',
            'background_style' => 'white',
            'padding_size' => 'normal',
            'sort_order' => 1,
            'is_visible' => true,
        ]);

        PageWidget::create([
            'page_section_id' => $section->id,
            'type' => 'spp_reregistration',
            'sort_order' => 1,
            'is_visible' => true,
            'settings' => [
                'mode' => 'both',
                'title' => 'Cek & Bayar SPP Bulanan MIQANS',
                'target_batch_id' => $batch->id,
            ],
        ]);

        // 1. CMS page renders HTTP 200 with both tabs
        $this->get('/p/bayar-spp-daftar-ulang')
            ->assertStatus(200)
            ->assertSee('Cek & Bayar SPP Bulanan MIQANS')
            ->assertSee('Bayar SPP Bulanan')
            ->assertSee('Pendaftaran Ulang');

        // 2. Lookup unpaid SPP by NIM
        $this->postJson(route('cms.spp.lookup'), ['identifier' => 'MIQA-2026-8888'])
            ->assertStatus(200)
            ->assertJsonPath('found', true)
            ->assertJsonPath('invoices.0.invoice_number', 'INV-SPP-WIDGET-001')
            ->assertJsonPath('invoices.0.pay_url', route('billing.pay', $invoice));

        // 3. Lookup unpaid SPP by WhatsApp phone
        $this->postJson(route('cms.spp.lookup'), ['identifier' => '081234568888'])
            ->assertStatus(200)
            ->assertJsonPath('found', true)
            ->assertJsonPath('invoices.0.invoice_number', 'INV-SPP-WIDGET-001');

        // 4. Lookup unpaid SPP by Email
        $this->postJson(route('cms.spp.lookup'), ['identifier' => 'miqans@miqa.web.id'])
            ->assertStatus(200)
            ->assertJsonPath('found', true);

        // 5. Submit Pendaftaran Ulang stores Lead
        $this->post(route('cms.reregistration.submit'), [
            'name' => 'Peserta Daftar Ulang',
            'phone' => '081299990000',
            'email' => 'rereg@example.com',
            'nim' => 'MIQA-2026-8888',
            'batch_id' => $batch->id,
            'source_page_slug' => 'bayar-spp-daftar-ulang',
            'source_page_title' => 'Bayar SPP & Daftar Ulang',
            'go_to_product' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('leads', [
            'email' => 'rereg@example.com',
            'form_name' => 'Pendaftaran Ulang',
            'source_page_slug' => 'bayar-spp-daftar-ulang',
        ]);
    }

    public function test_realtime_unread_badges_for_spp_community_and_social_hub_increment_and_reset_accurately(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $admin = User::role('super_admin')->firstOrFail();
        $badgeService = app(MiqansUnreadBadgeService::class);

        // 1. Unpaid SPP count
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();
        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $student->id, 'product_id' => $batchProduct->id, 'batch_id' => $batch->id],
            ['status' => 'active', 'enrolled_at' => now()]
        );

        BillingInvoice::create([
            'invoice_number' => 'INV-BADGE-SPP-001',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 4,
            'amount' => 350000,
            'due_date' => now()->addDays(3)->toDateString(),
            'status' => 'unpaid',
        ]);

        $this->assertGreaterThanOrEqual(1, $badgeService->unpaidSppCount($student));

        // 2. Community Chat unread count increments on new message from others, resets to 0 on opening /miqans/community
        $lobby = app(CommunityMembershipService::class)->ensureGlobalLobby();
        app(CommunityMembershipService::class)->addMember($lobby, $student, 'member');
        $badgeService->markCommunityGroupRead($student, $lobby->id);

        $this->travel(2)->seconds();
        CommunityMessage::create([
            'community_group_id' => $lobby->id,
            'user_id' => $admin->id,
            'body' => 'Pengumuman penting baru di komunitas!',
            'is_pinned' => false,
        ]);

        $this->assertGreaterThanOrEqual(1, $badgeService->unreadCommunityCount($student));

        // Opening /miqans/community marks active group as read -> resets unread count to 0
        $this->actingAs($student)
            ->get('/miqans/community?group=' . $lobby->id)
            ->assertStatus(200);

        $this->assertSame(0, $badgeService->unreadCommunityCount($student));

        // 3. Social Hub unread count increments on new post from others, resets to 0 on opening /miqans/social-hub
        $badgeService->markSocialHubSeen($student);
        $this->travel(2)->seconds();

        SocialPost::create([
            'user_id' => $admin->id,
            'content' => 'Postingan inspirasi baru dari Admin!',
            'category' => 'Inspirasi',
        ]);

        $this->assertSame(1, $badgeService->unreadSocialHubCount($student->fresh()));

        // Opening /miqans/social-hub updates social_hub_last_seen_at -> resets unread count to 0
        $this->actingAs($student)
            ->get('/miqans/social-hub')
            ->assertStatus(200);

        $this->assertSame(0, $badgeService->unreadSocialHubCount($student->fresh()));
    }
}
