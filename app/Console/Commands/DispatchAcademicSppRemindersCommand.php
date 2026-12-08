<?php

namespace App\Console\Commands;

use App\Services\Academic\AcademicSppReminderService;
use Illuminate\Console\Command;

class DispatchAcademicSppRemindersCommand extends Command
{
    protected $signature = 'miqa:dispatch-academic-spp-reminders';

    protected $description = 'Kirim notifikasi pengingat SPP In-App otomatis berdasarkan jadwal Kalender Akademik (tanpa email blasting).';

    public function handle(AcademicSppReminderService $service): int
    {
        $result = $service->dispatchDueEvents();

        $this->info("Selesai memproses {$result['events_processed']} jadwal SPP Kalender Akademik. Total notifikasi In-App terkirim: {$result['notifications_sent']}.");

        return self::SUCCESS;
    }
}
