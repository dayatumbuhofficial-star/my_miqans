<?php

namespace App\Filament\Miqans\Widgets;

use App\Models\PushSubscription;
use App\Services\Notifications\WebPushNotificationService;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class MiqansWebPushPromptWidget extends Widget
{
    protected static bool $isLazy = false;

    protected string $view = 'filament.miqans.widgets.miqans-web-push-prompt-widget';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        return Auth::check() && app(WebPushNotificationService::class)->getConfig()['enabled'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $cfg = app(WebPushNotificationService::class)->getConfig();
        $hasSubscription = Auth::check()
            ? PushSubscription::where('user_id', Auth::id())->exists()
            : false;

        return [
            'vapidPublicKey' => $cfg['public_key'],
            'hasSubscription' => $hasSubscription,
            'subscribeUrl' => route('miqans.push-subscriptions.store'),
        ];
    }
}
