<?php

namespace Tests\Feature;

use App\Filament\Pages\BillingCountdownPage;
use App\Filament\Pages\ShippingSettingsPage;
use App\Filament\Resources\ContentPlans\ContentPlanResource;
use App\Filament\Resources\Exams\Pages\ListExams;
use App\Filament\Resources\LearningSessions\Pages\ListLearningSessions;
use App\Filament\Resources\NotificationLogs\NotificationLogResource;
use App\Filament\Resources\PaymentGateways\PaymentGatewayResource;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\BatchesRelationManager;
use App\Filament\Resources\Products\RelationManagers\ExamsRelationManager;
use App\Filament\Resources\Products\RelationManagers\LearningSessionsRelationManager;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningMaterial;
use App\Models\LearningSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentChannel;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\Payments\PaymentGatewayManager;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IntegratedCurriculumAndSidebarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_sidebar_groups_are_organized_by_real_divisions_without_overlap(): void
    {
        $adminPanel = Filament::getPanel('admin');

        $groupLabels = array_map(
            fn ($group) => $group->getLabel(),
            array_values($adminPanel->getNavigationGroups())
        );

        $this->assertSame([
            'Marketing & CRM',
            'Produk & Program',
            'Akademik & LMS',
            'Keuangan',
            'Operasional (GA & HRD)',
            'Web Setup & Akses',
        ], $groupLabels);

        // Marketing & CRM includes Content Planner & Countdown
        $this->assertSame('Marketing & CRM', ContentPlanResource::getNavigationGroup());
        $this->assertSame('Marketing & CRM', BillingCountdownPage::getNavigationGroup());

        // Web Setup & Akses includes technical settings (Payment Gateways, Shipping, Notification Logs)
        $this->assertSame('Web Setup & Akses', PaymentGatewayResource::getNavigationGroup());
        $this->assertSame('Web Setup & Akses', ShippingSettingsPage::getNavigationGroup());
        $this->assertSame('Web Setup & Akses', NotificationLogResource::getNavigationGroup());

        // Keuangan does not contain PaymentGatewayResource
        $this->assertNotSame('Keuangan', PaymentGatewayResource::getNavigationGroup());
    }

    public function test_digital_elearning_product_shows_integrated_curriculum_and_renders_modules_in_miqans_portal(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $elearning = Product::create([
            'name' => 'Kelas Jadi Orang (E-Learning)',
            'slug' => 'kelas-jadi-orang-e-learning',
            'type' => 'digital_product',
            'price' => 199000,
            'is_active' => true,
        ]);

        // Dynamic RelationManagers visibility per product type
        $this->actingAs($superAdmin);
        $this->assertFalse(BatchesRelationManager::canViewForRecord($elearning, EditProduct::class));
        $this->assertFalse(VariantsRelationManager::canViewForRecord($elearning, EditProduct::class));
        $this->assertTrue(LearningSessionsRelationManager::canViewForRecord($elearning, EditProduct::class));
        $this->assertTrue(ExamsRelationManager::canViewForRecord($elearning, EditProduct::class));

        $merch = Product::where('slug', 'kaos-eksklusif-miqans-navy-gold')->firstOrFail();
        $this->assertTrue(VariantsRelationManager::canViewForRecord($merch, EditProduct::class));
        $this->assertFalse(LearningSessionsRelationManager::canViewForRecord($merch, EditProduct::class));

        $batchProduct = Product::where('slug', 'miqa-intensive-batch-9')->firstOrFail();
        $this->assertTrue(BatchesRelationManager::canViewForRecord($batchProduct, EditProduct::class));
        $this->assertTrue(LearningSessionsRelationManager::canViewForRecord($batchProduct, EditProduct::class));
        $this->assertTrue(ExamsRelationManager::canViewForRecord($batchProduct, EditProduct::class));

        // Admin EditProduct page responds 200 OK with E-Learning relation tab
        $this->actingAs($superAdmin)
            ->get($this->adminUrl("products/{$elearning->id}/edit"))
            ->assertStatus(200)
            ->assertSee('Modul & Materi E-Learning');

        // Add Module/Session + Material (Video/Text) + Quiz directly on the E-Learning product
        $module = LearningSession::create([
            'product_id' => $elearning->id,
            'batch_id' => null,
            'mentor_id' => $superAdmin->id,
            'title' => 'Modul 1: Membangun Karakter Unggul',
            'description' => '<p>Materi pembuka e-learning mandiri.</p>',
            'scheduled_at' => null,
        ]);

        LearningMaterial::create([
            'learning_session_id' => $module->id,
            'title' => 'Video Pembahasan Modul 1',
            'type' => 'video',
            'content_url' => 'https://youtube.com/watch?v=dQw4w9WgXcQ',
            'body' => '<p>Tonton video ini sampai selesai.</p>',
            'uploaded_by' => $superAdmin->id,
        ]);

        Exam::create([
            'product_id' => $elearning->id,
            'batch_id' => null,
            'created_by' => $superAdmin->id,
            'title' => 'Kuis Evaluasi Modul 1',
            'type' => 'quiz',
            'max_score' => 100,
            'passing_score' => 70,
            'duration_minutes' => 15,
            'is_published' => true,
        ]);

        // Buyer purchases E-Learning product and marks paid
        $buyer = User::factory()->create();
        $buyer->assignRole('miqans');
        $channel = PaymentChannel::where('is_manual', false)->where('code', 'qris')->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORD-ELEARN-001',
            'user_id' => $buyer->id,
            'subtotal' => 199000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 199000,
            'payment_status' => 'pending',
            'fulfillment_status' => 'not_required',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $elearning->id,
            'quantity' => 1,
            'unit_price' => 199000,
            'subtotal' => 199000,
            'payment_scheme' => 'full',
        ]);

        $tx = app(PaymentGatewayManager::class)->createTransaction($order, $channel, 199000);
        app(OrderFulfillmentService::class)->markAsPaid($tx);

        $enrollment = Enrollment::where('order_id', $order->id)
            ->where('product_id', $elearning->id)
            ->firstOrFail();

        // Buyer sees the module, material, and quiz in /miqans
        $this->flushSession();
        $this->actingAs($buyer)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('Modul 1: Membangun Karakter Unggul')
            ->assertSee('Video Pembahasan Modul 1')
            ->assertSee('Kuis Evaluasi Modul 1');
    }

    public function test_learning_session_and_exam_resources_have_accurate_tabs_for_full_stack_short_class_and_elearning(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $elearning = Product::where('slug', 'e-book-panduan-public-speaking-qurani')->firstOrFail();
        $shortClass = Product::where('slug', 'short-class-public-speaking-qurani')->firstOrFail();

        LearningSession::create([
            'product_id' => $elearning->id,
            'title' => 'Sesi Khusus E-Learning Digital',
            'scheduled_at' => null,
        ]);

        LearningSession::create([
            'product_id' => $shortClass->id,
            'title' => 'Sesi Khusus Short Class',
            'scheduled_at' => now(),
        ]);

        Exam::create([
            'product_id' => $elearning->id,
            'created_by' => $superAdmin->id,
            'title' => 'Kuis Khusus E-Learning Digital',
            'type' => 'quiz',
            'max_score' => 100,
            'passing_score' => 70,
            'is_published' => true,
        ]);

        // Product::learningProductOptions() labels all 3 learning types
        $options = Product::learningProductOptions();
        $this->assertStringStartsWith('[E-Learning]', $options[$elearning->id]);
        $this->assertStringStartsWith('[Short Class]', $options[$shortClass->id]);

        // List pages respond 200 OK with tabs
        $this->actingAs($superAdmin)
            ->get($this->adminUrl('learning-sessions'))
            ->assertStatus(200)
            ->assertSee('Kelas Full Stack')
            ->assertSee('Short Class')
            ->assertSee('E-Learning / Produk Digital');

        $this->actingAs($superAdmin)
            ->get($this->adminUrl('exams'))
            ->assertStatus(200)
            ->assertSee('Kelas Full Stack')
            ->assertSee('Short Class')
            ->assertSee('E-Learning / Produk Digital');

        // Livewire tab filtering on LearningSessionResource & ExamResource
        $this->actingAs($superAdmin);
        Livewire::test(ListLearningSessions::class)
            ->set('activeTab', 'digital_product')
            ->assertSee('Sesi Khusus E-Learning Digital')
            ->assertDontSee('Sesi Khusus Short Class')
            ->set('activeTab', 'short_class')
            ->assertSee('Sesi Khusus Short Class')
            ->assertDontSee('Sesi Khusus E-Learning Digital');

        Livewire::test(ListExams::class)
            ->set('activeTab', 'digital_product')
            ->assertSee('Kuis Khusus E-Learning Digital');
    }

    public function test_manual_paid_status_update_on_digital_product_order_auto_enrolls_and_displays_in_miqans_enrollments_and_orders(): void
    {
        $superAdmin = User::where('email', 'admin@miqa.web.id')->firstOrFail();

        $digitalCourse = Product::create([
            'name' => 'Kelas Digital Marketing',
            'slug' => 'kelas-digital-marketing-test',
            'type' => 'digital_product',
            'price' => 250000,
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $module = LearningSession::create([
            'product_id' => $digitalCourse->id,
            'batch_id' => null,
            'mentor_id' => $superAdmin->id,
            'title' => 'Modul 1: Fundamental Funnel Digital',
            'scheduled_at' => null,
        ]);

        LearningMaterial::create([
            'learning_session_id' => $module->id,
            'title' => 'Video 1.1: Strategi Ads & Copywriting',
            'type' => 'video',
            'content_url' => 'https://youtube.com/watch?v=dQw4w9WgXcQ',
            'uploaded_by' => $superAdmin->id,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-MANUAL-DIGITAL-001',
            'user_id' => $superAdmin->id,
            'subtotal' => 250000,
            'discount_amount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 250000,
            'payment_status' => 'pending',
            'fulfillment_status' => 'not_required',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $digitalCourse->id,
            'batch_id' => null,
            'quantity' => 1,
            'unit_price' => 250000,
            'subtotal' => 250000,
            'payment_scheme' => 'full',
        ]);

        $this->assertDatabaseMissing('enrollments', [
            'order_id' => $order->id,
            'product_id' => $digitalCourse->id,
        ]);

        // Manual status update (e.g. from /admin/orders edit form) triggers OrderObserver -> auto-enrolls idempotently
        $order->update(['payment_status' => 'paid']);

        $enrollment = Enrollment::where('order_id', $order->id)
            ->where('product_id', $digitalCourse->id)
            ->where('user_id', $superAdmin->id)
            ->first();

        $this->assertNotNull($enrollment);
        $this->assertNull($enrollment->batch_id);
        $this->assertSame('active', $enrollment->status);

        // Displays in /miqans/enrollments (200 OK)
        $this->actingAs($superAdmin)
            ->get('/miqans/enrollments')
            ->assertStatus(200)
            ->assertSee('Kelas Digital Marketing')
            ->assertSee('E-Learning');

        // Detail page renders module & material cleanly even with batch_id = null (200 OK)
        $this->actingAs($superAdmin)
            ->get("/miqans/enrollments/{$enrollment->id}")
            ->assertStatus(200)
            ->assertSee('Modul 1: Fundamental Funnel Digital')
            ->assertSee('Video 1.1: Strategi Ads & Copywriting');

        // /miqans/orders shows quick action 'Buka Kelas' next to invoice
        $this->actingAs($superAdmin)
            ->get('/miqans/orders')
            ->assertStatus(200)
            ->assertSee('ORD-MANUAL-DIGITAL-001')
            ->assertSee('Buka Kelas');
    }
}
