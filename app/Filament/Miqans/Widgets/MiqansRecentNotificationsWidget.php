<?php

namespace App\Filament\Miqans\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class MiqansRecentNotificationsWidget extends Widget
{
    protected string $view = 'filament.miqans.widgets.miqans-recent-notifications-widget';

    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function markAllAsRead(): void
    {
        $user = Auth::user();
        if ($user && Schema::hasTable('notifications')) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }
    }

    public function markAsRead(string $notificationId): void
    {
        $user = Auth::user();
        if ($user && Schema::hasTable('notifications')) {
            $user->notifications()->where('id', $notificationId)->update(['read_at' => now()]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Auth::user();
        if (! $user || ! Schema::hasTable('notifications')) {
            return [
                'notifications' => collect(),
                'unreadCount' => 0,
            ];
        }

        $notifications = $user->notifications()
            ->latest()
            ->limit(5)
            ->get()
            ->map(function (DatabaseNotification $notif): array {
                $data = is_array($notif->data) ? $notif->data : [];
                $actions = is_array($data['actions'] ?? null) ? $data['actions'] : [];

                return [
                    'id' => $notif->id,
                    'title' => (string) ($data['title'] ?? 'Notifikasi My MIQANS'),
                    'body' => (string) ($data['body'] ?? ''),
                    'status' => (string) ($data['status'] ?? 'info'),
                    'is_unread' => $notif->read_at === null,
                    'time_ago' => $notif->created_at?->diffForHumans() ?? '',
                    'actions' => collect($actions)
                        ->filter(fn ($a) => is_array($a) && filled($a['url'] ?? null))
                        ->map(fn ($a) => [
                            'label' => (string) ($a['label'] ?? 'Buka'),
                            'url' => (string) $a['url'],
                        ])
                        ->values()
                        ->all(),
                ];
            });

        return [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
        ];
    }
}
