<?php

namespace Tests\Feature;

use App\Filament\Pages\BillingCountdownPage;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\NotificationCampaign;
use App\Models\NotificationCampaignRecipient;
use App\Models\Product;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Notifications\WhatsAppGatewayService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PushNotificationHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_push_notification_page_renders_kpi_analytics_and_date_picker(): void
    {
        $admin = User::role('super_admin')->firstOrFail();

        $this->actingAs($admin)
            ->get($this->adminUrl('billing-countdown'))
            ->assertStatus(200)
            ->assertSee('Push Notification')
            ->assertSee('Total Blasting / Campaign')
            ->assertSee('Read / Open Rate')
            ->assertSee('Click Rate / CTR')
            ->assertSee('page-date-range-picker-trigger')
            ->assertDontSee('Periode Analitik');
    }

    public function test_batch_targeted_blasting_is_anti_spam_and_tracks_open_and_click_metrics(): void
    {
        $admin = User::role('super_admin')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();

        $batch9 = Batch::create([
            'product_id' => $batchProduct->id,
            'code' => 'B9-PUSH',
            'name' => 'Batch 9 Khusus Push Test',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'quota' => 50,
            'status' => 'open',
        ]);

        $batch10 = Batch::create([
            'product_id' => $batchProduct->id,
            'code' => 'B10-PUSH',
            'name' => 'Batch 10 Lainnya',
            'start_date' => now()->addDays(15)->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(),
            'quota' => 50,
            'status' => 'open',
        ]);

        $studentInBatch9 = User::factory()->create([
            'name' => 'Peserta Batch 9 Target',
            'email' => 'target.batch9@example.com',
            'phone' => '081234500001',
        ]);
        $studentInBatch9->assignRole('miqans');

        $studentInBatch10 = User::factory()->create([
            'name' => 'Peserta Batch 10 NonTarget',
            'email' => 'nontarget.batch10@example.com',
            'phone' => '081234500002',
        ]);
        $studentInBatch10->assignRole('miqans');

        Enrollment::create([
            'user_id' => $studentInBatch9->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch9->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        Enrollment::create([
            'user_id' => $studentInBatch10->id,
            'product_id' => $batchProduct->id,
            'batch_id' => $batch10->id,
            'status' => 'active',
            'enrolled_at' => now(),
        ]);

        // Launch blasting strictly targeting Batch 9 via Livewire (In-App + WhatsApp without WA API configured)
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(BillingCountdownPage::class)
            ->set('campaignForm.title', 'Pengingat SPP Batch 9 H-7')
            ->set('campaignForm.category', 'spp_reminder')
            ->set('campaignForm.audience_type', 'batch_intensive')
            ->set('campaignForm.batch_id', (string) $batch9->id)
            ->set('campaignForm.message_title', 'Halo {nama}, Pengingat SPP Batch 9')
            ->set('campaignForm.message_body', 'Assalamu\'alaikum {nama}, mohon selesaikan SPP bulan ini.')
            ->set('campaignForm.cta_label', 'Bayar SPP Sekarang')
            ->set('campaignForm.cta_link_mode', 'internal')
            ->set('campaignForm.cta_internal_url', '/miqans')
            ->set('campaignForm.channels', ['in_app', 'whatsapp'])
            ->call('sendCampaign')
            ->assertHasNoErrors();

        $campaign = NotificationCampaign::where('title', 'Pengingat SPP Batch 9 H-7')->first();
        $this->assertNotNull($campaign);
        $this->assertSame(1, $campaign->total_recipients);
        $this->assertSame(1, $campaign->sent_count);

        // Anti-spam check: only Batch 9 student received it, NOT Batch 10 student
        $recipient = NotificationCampaignRecipient::where('campaign_id', $campaign->id)->first();
        $this->assertNotNull($recipient);
        $this->assertSame($studentInBatch9->id, $recipient->user_id);
        $this->assertSame(0, NotificationCampaignRecipient::where('campaign_id', $campaign->id)->where('user_id', $studentInBatch10->id)->count());

        // WhatsApp gracefully recorded as pending_config without failing In-App
        $this->assertSame('sent', $recipient->channel_statuses['in_app']['status'] ?? null);
        $this->assertSame('pending_config', $recipient->channel_statuses['whatsapp']['status'] ?? null);
        $this->assertStringContainsString('Menunggu Konfigurasi API WA', $recipient->channel_statuses['whatsapp']['note'] ?? '');

        // In-App notification landed in Batch 9 student's database notifications
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $studentInBatch9->id,
        ]);

        // Test /n/open/{token} tracking pixel
        $this->get(route('notifications.track.open', ['token' => $recipient->tracking_token]))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'image/gif');

        $recipient->refresh();
        $campaign->refresh();
        $this->assertNotNull($recipient->read_at);
        $this->assertSame(1, $campaign->read_count);
        $this->assertSame(100.0, $campaign->readRate());

        // Test /n/click/{token} CTA redirect & click tracking
        $this->get(route('notifications.track.click', ['token' => $recipient->tracking_token]))
            ->assertRedirect(url('/miqans'));

        $recipient->refresh();
        $campaign->refresh();
        $this->assertNotNull($recipient->clicked_at);
        $this->assertSame(1, $campaign->click_count);
        $this->assertSame(100.0, $campaign->clickRate());
    }

    public function test_web_push_subscription_endpoint_and_whatsapp_api_settings_persist(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();

        // Logged-in MIQANS saves Web Push subscription
        $this->actingAs($student)
            ->postJson(route('miqans.push-subscriptions.store'), [
                'endpoint' => 'https://fcm.googleapis.com/fcm/send/demo-token-12345',
                'public_key' => 'BDemoPublicKey123',
                'auth_token' => 'DemoAuthToken456',
            ])
            ->assertStatus(201)
            ->assertJsonPath('status', 'ok');

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $student->id,
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/demo-token-12345',
            'public_key' => 'BDemoPublicKey123',
        ]);

        // Admin saves WhatsApp API third-party settings via Livewire
        $this->flushSession();
        $admin = User::role('super_admin')->firstOrFail();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(BillingCountdownPage::class)
            ->set('waConfig.enabled', true)
            ->set('waConfig.provider', 'fonnte')
            ->set('waConfig.endpoint', 'https://api.fonnte.com/send')
            ->set('waConfig.api_key', 'SECRET-FONNTE-TOKEN-999')
            ->set('waConfig.sender', '6281234567890')
            ->call('saveWhatsAppSettings');

        $savedWa = app(WhatsAppGatewayService::class)->getConfig();
        $this->assertTrue($savedWa['enabled']);
        $this->assertSame('fonnte', $savedWa['provider']);
        $this->assertSame('SECRET-FONNTE-TOKEN-999', $savedWa['api_key']);
        $this->assertSame('6281234567890', $savedWa['sender']);
    }
}
