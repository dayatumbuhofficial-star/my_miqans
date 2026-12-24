<?php

namespace App\Services;

use App\Models\AdminPageActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminPageActivityLogger
{
    /**
     * Record an admin activity entry scoped to a specific Admin page_key.
     *
     * @param  array<string, mixed>  $meta
     */
    public function log(
        string $pageKey,
        string $action,
        string $description,
        array $meta = [],
        ?User $actor = null
    ): ?AdminPageActivityLog {
        if (! Schema::hasTable('admin_page_activity_logs')) {
            return null;
        }

        $user = $actor ?? Auth::user();

        return AdminPageActivityLog::create([
            'page_key' => trim($pageKey, '/'),
            'user_id' => $user?->id,
            'action' => $action,
            'description' => mb_substr(trim($description), 0, 500),
            'meta' => $meta !== [] ? $meta : null,
            'ip_address' => app()->bound('request') ? request()->ip() : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Build a base query for permanent activity logs of a specific Admin page_key.
     */
    public function queryForPage(
        string $pageKey,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $userId = null
    ): Builder {
        $query = AdminPageActivityLog::query()
            ->with(['user.roles'])
            ->where('page_key', trim($pageKey, '/'));

        if (filled($startDate)) {
            try {
                $start = Carbon::parse($startDate)->startOfDay();
                $query->where('created_at', '>=', $start);
            } catch (\Throwable) {
                // Ignore invalid date input
            }
        }

        if (filled($endDate)) {
            try {
                $end = Carbon::parse($endDate)->endOfDay();
                $query->where('created_at', '<=', $end);
            } catch (\Throwable) {
                // Ignore invalid date input
            }
        }

        if ($userId !== null && $userId > 0) {
            $query->where('user_id', $userId);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function totalForPage(string $pageKey): int
    {
        if (! Schema::hasTable('admin_page_activity_logs')) {
            return 0;
        }

        return AdminPageActivityLog::query()
            ->where('page_key', trim($pageKey, '/'))
            ->count();
    }

    /**
     * Fetch distinct staff/admin users recorded in activity logs for a specific page_key.
     *
     * @return Collection<int, User>
     */
    public function actorsForPage(string $pageKey): Collection
    {
        if (! Schema::hasTable('admin_page_activity_logs')) {
            return collect();
        }

        $userIds = AdminPageActivityLog::query()
            ->where('page_key', trim($pageKey, '/'))
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        if ($userIds->isEmpty()) {
            return collect();
        }

        return User::query()
            ->whereIn('id', $userIds)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Fetch recent activity logs for a specific Admin page_key.
     *
     * @return Collection<int, AdminPageActivityLog>
     */
    public function recentForPage(string $pageKey, ?int $limit = null): Collection
    {
        if (! Schema::hasTable('admin_page_activity_logs')) {
            return collect();
        }

        $query = $this->queryForPage($pageKey);

        if ($limit !== null && $limit > 0) {
            $query->limit($limit);
        }

        return $query->get();
    }
}
