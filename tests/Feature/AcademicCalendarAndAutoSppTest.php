<?php

namespace Tests\Feature;

use App\Filament\Pages\AcademicCalendarPage;
use App\Models\AcademicCalendarEvent;
use App\Models\Batch;
use App\Models\BillingInvoice;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\LearningSession;
use App\Models\NotificationLog;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AcademicCalendarAndAutoSppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_academic_calendar_page_combines_three_sources_and_creates_uas_and_spp_events(): void
    {
        $admin = User::role('super_admin')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();

        $today = now()->toDateString();

        LearningSession::create([
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'title' => 'Sesi Pertemuan Kalender Test',
            'scheduled_at' => now()->setTime(19, 30),
        ]);

        Exam::create([
            'product_id' => $batchProduct->id,
            'batch_id' => $batch->id,
            'created_by' => $admin->id,
            'title' => 'Quiz Evaluasi Kalender Test',
            'type' => 'quiz',
            'due_at' => now()->setTime(21, 0),
            'is_published' => true,
        ]);

        // Add UAS & SPP Reminder via Livewire on AcademicCalendarPage
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::test(AcademicCalendarPage::class)
            ->set('eventForm.batch_id', (string) $batch->id)
            ->set('eventForm.title', 'UAS Semester 1 Kalender Test')
            ->set('eventForm.event_type', 'exam_uas')
            ->set('eventForm.event_date', $today)
            ->call('saveEvent')
            ->assertHasNoErrors();

        Livewire::test(AcademicCalendarPage::class)
            ->set('eventForm.batch_id', (string) $batch->id)
            ->set('eventForm.title', 'Pengingat SPP Bulan ke-3 Kalender Test')
            ->set('eventForm.event_type', 'spp_reminder')
            ->set('eventForm.event_date', $today)
            ->set('eventForm.spp_month_number', '3')
            ->set('eventForm.notify_days_before', 0)
            ->set('eventForm.auto_notify_in_app', true)
            ->call('saveEvent')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('academic_calendar_events', [
            'title' => 'UAS Semester 1 Kalender Test',
            'event_type' => 'exam_uas',
        ]);
        $this->assertDatabaseHas('academic_calendar_events', [
            'title' => 'Pengingat SPP Bulan ke-3 Kalender Test',
            'event_type' => 'spp_reminder',
            'spp_month_number' => 3,
        ]);

        // Verify page renders all 3 sources
        $this->actingAs($admin)
            ->get($this->adminUrl('academic-calendar'))
            ->assertStatus(200)
            ->assertSee('Sesi Pertemuan Kalender Test')
            ->assertSee('Quiz Evaluasi Kalender Test')
            ->assertSee('UAS Semester 1 Kalender Test')
            ->assertSee('Pengingat SPP Bulan ke-3 Kalender Test');
    }

    public function test_dispatch_academic_spp_reminders_command_sends_in_app_only_and_is_idempotent(): void
    {
        Mail::fake();

        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();

        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $student->id, 'product_id' => $batchProduct->id, 'batch_id' => $batch->id],
            ['status' => 'active', 'enrolled_at' => now()]
        );

        BillingInvoice::create([
            'invoice_number' => 'INV-ACAD-CAL-001',
            'enrollment_id' => $enrollment->id,
            'user_id' => $student->id,
            'month_number' => 5,
            'amount' => 375000,
            'due_date' => now()->addDays(2)->toDateString(),
            'status' => 'unpaid',
        ]);

        // Event due in 2 days with notify_days_before = 3 -> trigger date is yesterday -> DUE TODAY!
        $event = AcademicCalendarEvent::create([
            'batch_id' => $batch->id,
            'title' => 'Pengingat SPP Bulan ke-5 Otomatis',
            'event_type' => 'spp_reminder',
            'event_date' => now()->addDays(2)->toDateString(),
            'auto_notify_in_app' => true,
            'notify_days_before' => 3,
            'spp_month_number' => 5,
            'notified_at' => null,
        ]);

        // First run -> sends pure In-App notification, sets notified_at, sends ZERO emails
        Artisan::call('miqa:dispatch-academic-spp-reminders');

        $event->refresh();
        $this->assertNotNull($event->notified_at);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $student->id,
        ]);

        $this->assertSame(
            1,
            NotificationLog::where('type', 'academic_spp_calendar_' . $event->id)
                ->where('user_id', $student->id)
                ->where('channel', 'in_app')
                ->count()
        );

        Mail::assertNothingSent();

        // Second run -> idempotent, must NOT send duplicates
        Artisan::call('miqa:dispatch-academic-spp-reminders');

        $this->assertSame(
            1,
            NotificationLog::where('type', 'academic_spp_calendar_' . $event->id)
                ->where('user_id', $student->id)
                ->count()
        );
    }

    public function test_miqans_enrollment_learning_calendar_displays_academic_calendar_events(): void
    {
        $student = User::where('email', 'miqans@miqa.web.id')->firstOrFail();
        $batchProduct = Product::where('type', 'batch_class')->firstOrFail();
        $batch = Batch::where('product_id', $batchProduct->id)->firstOrFail();

        $enrollment = Enrollment::firstOrCreate(
            ['user_id' => $student->id, 'product_id' => $batchProduct->id, 'batch_id' => $batch->id],
            ['status' => 'active', 'enrolled_at' => now()]
        );

        AcademicCalendarEvent::create([
            'batch_id' => $batch->id,
            'title' => 'Jadwal UAS Intensif Sinkron MIQANS',
            'event_type' => 'exam_uas',
            'event_date' => now()->addDays(5)->toDateString(),
            'description' => 'Ujian tulis & praktik.',
        ]);

        AcademicCalendarEvent::create([
            'batch_id' => $batch->id,
            'title' => 'Jatuh Tempo SPP Bulan ke-6',
            'event_type' => 'spp_reminder',
            'event_date' => now()->addDays(7)->toDateString(),
            'spp_month_number' => 6,
        ]);

        $this->actingAs($student)
            ->get('/miqans/enrollments/' . $enrollment->id)
            ->assertStatus(200)
            ->assertSee('Jadwal UAS Intensif Sinkron MIQANS')
            ->assertSee('Jatuh Tempo SPP Bulan ke-6');
    }
}
