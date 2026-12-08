<?php

namespace Tests\Feature;

use App\Filament\Pages\AffiliateDirectoryPage;
use App\Filament\Pages\BillingCountdownPage;
use App\Filament\Pages\CreatorDirectoryPage;
use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\Lead;
use App\Models\Product;
use App\Models\User;
use App\Services\Notifications\SppEmailTemplateService;
use App\Services\SiteSettingService;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SppReminderPartnersAndLeadsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_pengingat_spp_sends_in_app_notification_and_visual_email_builder_renders_dynamic_placeholders(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();

        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $student->id, 'product_id' => $batchProduct->id, 'batch_id' => $batch->id],
            ['status' => 'active', 'enrolled_at' => now()]
        );

        $invoice = BillingInvoice::create([
            'invoice_number' => 'INV-SPP-STAGE6-001',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 2,
            'amount' => 350000,
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => 'unpaid',
        ]);

        // 1. Admin accesses Push Notification page (200 OK)
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('billing-countdown'))
            ->assertStatus(200)
            ->assertSee('Push Notification')
            ->assertSee('Email Builder (Visual)');

        // 2. Send In-App reminder via Livewire -> lands in student's database notifications
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(BillingCountdownPage::class)
            ->set('alsoSendEmail', false)
            ->call('sendSingleReminder', $invoice->id);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $student->id,
        ]);

        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $student->id,
            'channel' => 'in_app',
            'status' => 'sent',
        ]);

        // 3. Student sees SPP reminder card & Bayar Sekarang button on /miqans dashboard
        $this->flushSession();
        $this->actingAs($student)
            ->get('/miqans')
            ->assertStatus(200)
            ->assertSee('Pengingat Tagihan SPP Belum Lunas')
            ->assertSee('INV-SPP-STAGE6-001')
            ->assertSee('Bayar Sekarang');

        // 4. Save Visual Email Builder config & verify placeholder rendering
        $this->flushSession();
        $this->actingAs($superAdmin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(BillingCountdownPage::class)
            ->set('emailBuilder.subject', 'Halo {nama_miqans} — Tagihan {nomor_invoice}')
            ->set('emailBuilder.banner_title', 'Banner Kustom {program}')
            ->set('emailBuilder.blocks', [
                ['type' => 'paragraph', 'content' => 'Halo {nama_miqans}, nominal {nominal} jatuh tempo {jatuh_tempo}.'],
                ['type' => 'cta_button', 'content' => 'Bayar Tagihan Ini'],
            ])
            ->call('saveEmailBuilder');

        $templateService = app(SppEmailTemplateService::class);
        $renderedSubject = $templateService->renderSubject($invoice);
        $renderedHtml = $templateService->renderHtml($invoice);

        $this->assertStringContainsString($student->name, $renderedSubject);
        $this->assertStringContainsString('INV-SPP-STAGE6-001', $renderedSubject);
        $this->assertStringContainsString($student->name, $renderedHtml);
        $this->assertStringContainsString('Rp 350.000', $renderedHtml);
        $this->assertStringContainsString(route('billing.pay', $invoice), $renderedHtml);
        $this->assertStringContainsString('Bayar Tagihan Ini', $renderedHtml);
    }

    public function test_daftar_affiliate_and_daftar_kreator_pages_render_and_persist_status_actions(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();
        $affiliate = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $affiliate->update(['affiliate_code' => 'MIQA-AFF01', 'affiliate_status' => 'pending']);

        $creator = User::where('email', 'creator@miqa.web.id')->firstOrFail();
        $creator->update(['creator_status' => 'pending']);

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('affiliates'))
            ->assertStatus(200)
            ->assertSee('Daftar Member Affiliate MIQANS')
            ->assertSee('MIQA-AFF01');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('creators'))
            ->assertStatus(200)
            ->assertSee('Daftar Kreator / Tutor Marketplace')
            ->assertSee($creator->name);

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Activate affiliate
        Livewire::test(AffiliateDirectoryPage::class)
            ->call('setAffiliateStatus', $affiliate->id, 'active');
        $this->assertSame('active', $affiliate->fresh()->affiliate_status);

        // Verify creator & toggle global KTP requirement
        Livewire::test(CreatorDirectoryPage::class)
            ->call('setCreatorStatus', $creator->id, 'verified')
            ->call('toggleRequireKtp');

        $this->assertSame('verified', $creator->fresh()->creator_status);
        $this->assertTrue(app(SiteSettingService::class)->bool('creator_require_ktp', false));
    }

    public function test_public_leads_submit_endpoint_stores_payload_and_displays_in_leads_umum_with_csv_export(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $res = $this->postJson(route('leads.submit'), [
            'source_page_slug' => 'webinar-dakwah-2026',
            'source_page_title' => 'Webinar Dakwah Digital 2026',
            'form_name' => 'Form Pendaftaran Webinar',
            'name' => 'Calon Peserta Lead',
            'email' => 'lead.webinar@gmail.com',
            'phone' => '081234567800',
            'utm_source' => 'instagram',
            'utm_campaign' => 'ramadhan2026',
            'domisili' => 'Bandung',
            'minat_program' => 'Kelas Full Stack Batch 10',
        ]);

        $res->assertStatus(201)->assertJson(['status' => 'ok']);

        $lead = Lead::where('email', 'lead.webinar@gmail.com')->firstOrFail();
        $this->assertSame('webinar-dakwah-2026', $lead->source_page_slug);
        $this->assertSame('Form Pendaftaran Webinar', $lead->form_name);
        $this->assertSame('Bandung', $lead->payload['domisili'] ?? null);
        $this->assertSame('Kelas Full Stack Batch 10', $lead->payload['minat_program'] ?? null);

        // Appears in Leads Umum resource
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('leads'))
            ->assertStatus(200)
            ->assertSee('Calon Peserta Lead')
            ->assertSee('Form Pendaftaran Webinar')
            ->assertSee('Bandung');

        // CSV Export works (200 OK text/csv)
        $csvRes = $this->actingAs($superAdmin)->get(route('admin.leads.export-csv'));
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
    }
}
