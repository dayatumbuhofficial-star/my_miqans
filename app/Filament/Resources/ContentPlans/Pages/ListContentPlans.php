<?php

namespace App\Filament\Resources\ContentPlans\Pages;

use App\Filament\Concerns\HasAdminDateFilter;
use App\Filament\Resources\ContentPlans\ContentPlanResource;
use App\Models\ContentPlan;
use Carbon\Carbon;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListContentPlans extends ListRecords
{
    use HasAdminDateFilter;

    protected static string $resource = ContentPlanResource::class;

    protected string $view = 'filament.resources.content-plans.pages.list-content-plans';

    public string $viewMode = 'kanban'; // 'kanban', 'calendar', 'table'

    public string $platformFilter = 'all';

    public string $searchQuery = '';

    public int $calendarYear;

    public int $calendarMonth;

    public function mount(): void
    {
        parent::mount();
        $this->initializeHasAdminDateFilter();

        $this->calendarYear = (int) now()->year;
        $this->calendarMonth = (int) now()->month;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Rencana Konten'),
        ];
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['kanban', 'calendar', 'table'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function previousMonth(): void
    {
        $date = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->subMonth();
        $this->calendarYear = (int) $date->year;
        $this->calendarMonth = (int) $date->month;
    }

    public function nextMonth(): void
    {
        $date = Carbon::create($this->calendarYear, $this->calendarMonth, 1)->addMonth();
        $this->calendarYear = (int) $date->year;
        $this->calendarMonth = (int) $date->month;
    }

    public function goToToday(): void
    {
        $this->calendarYear = (int) now()->year;
        $this->calendarMonth = (int) now()->month;
    }

    public function moveStatus(int $planId, string $newStatus): void
    {
        if (! in_array($newStatus, ['draft', 'in_production', 'review', 'approved', 'published'], true)) {
            return;
        }

        $plan = ContentPlan::find($planId);
        if (! $plan) {
            return;
        }

        $plan->update(['status' => $newStatus]);

        $labels = [
            'draft' => 'Draft / Ide',
            'in_production' => 'Produksi',
            'review' => 'Review',
            'approved' => 'Approved',
            'published' => 'Published',
        ];

        Notification::make()
            ->title("Status \"{$plan->title}\" dipindahkan ke {$labels[$newStatus]}.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        [$start, $end] = $this->resolveDateRange();

        $allPlans = ContentPlan::with('pic')
            ->when($start, fn ($q) => $q->whereDate('scheduled_date', '>=', $start->toDateString()))
            ->when($end, fn ($q) => $q->whereDate('scheduled_date', '<=', $end->toDateString()))
            ->orderBy('scheduled_date', 'asc')
            ->orderByDesc('id')
            ->get();

        $kpi = [
            'total' => $allPlans->count(),
            'draft_or_production' => $allPlans->whereIn('status', ['draft', 'in_production'])->count(),
            'review' => $allPlans->where('status', 'review')->count(),
            'approved_or_published' => $allPlans->whereIn('status', ['approved', 'published'])->count(),
        ];

        $q = strtolower(trim($this->searchQuery));
        $filteredPlans = $allPlans->filter(function (ContentPlan $plan) use ($q): bool {
            if ($this->platformFilter !== 'all' && $plan->platform !== $this->platformFilter) {
                return false;
            }
            if ($q !== '') {
                $haystack = strtolower(
                    ($plan->title ?? '') . ' ' .
                    ($plan->brief ?? '') . ' ' .
                    ($plan->platform ?? '') . ' ' .
                    ($plan->pic?->name ?? '')
                );

                return str_contains($haystack, $q);
            }

            return true;
        })->values();

        $kanbanColumns = [
            'draft' => ['label' => 'Draft / Ide', 'accent' => 'border-slate-300 dark:border-slate-600', 'badge' => 'bg-slate-100 text-slate-700'],
            'in_production' => ['label' => 'Produksi', 'accent' => 'border-indigo-400', 'badge' => 'bg-indigo-100 text-indigo-800'],
            'review' => ['label' => 'Review', 'accent' => 'border-amber-400', 'badge' => 'bg-amber-100 text-amber-800'],
            'approved' => ['label' => 'Approved', 'accent' => 'border-sky-400', 'badge' => 'bg-sky-100 text-sky-800'],
            'published' => ['label' => 'Published', 'accent' => 'border-emerald-400', 'badge' => 'bg-emerald-100 text-emerald-800'],
        ];

        // Build monthly calendar grid
        $firstOfMonth = Carbon::create($this->calendarYear, $this->calendarMonth, 1);
        $startOfGrid = $firstOfMonth->copy()->startOfWeek(Carbon::MONDAY);
        $endOfGrid = $firstOfMonth->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $plansByDate = $filteredPlans
            ->filter(fn (ContentPlan $p) => $p->scheduled_date !== null)
            ->groupBy(fn (ContentPlan $p) => $p->scheduled_date->format('Y-m-d'));

        $calendarDays = [];
        $cursor = $startOfGrid->copy();
        while ($cursor->lte($endOfGrid)) {
            $dateKey = $cursor->format('Y-m-d');
            $calendarDays[] = [
                'date' => $dateKey,
                'day' => $cursor->day,
                'isCurrentMonth' => $cursor->month === $this->calendarMonth,
                'isToday' => $cursor->isToday(),
                'plans' => $plansByDate->get($dateKey, collect()),
            ];
            $cursor->addDay();
        }

        return [
            'kpi' => $kpi,
            'filteredPlans' => $filteredPlans,
            'kanbanColumns' => $kanbanColumns,
            'calendarTitle' => $firstOfMonth->translatedFormat('F Y'),
            'calendarDays' => $calendarDays,
            'activeDateLabel' => $this->activeDateFilterLabel(),
        ];
    }
}
