<?php

namespace App\Livewire;

use App\Services\Notifications\MiqansUnreadBadgeService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class MiqansNavBadgePoller extends Component
{
    public function render(): View
    {
        $user = Auth::user();
        $counts = $user
            ? app(MiqansUnreadBadgeService::class)->countsFor($user)
            : ['spp' => 0, 'community' => 0, 'social_hub' => 0];

        return view('livewire.miqans-nav-badge-poller', [
            'sppBadge' => MiqansUnreadBadgeService::formatBadge($counts['spp']),
            'communityBadge' => MiqansUnreadBadgeService::formatBadge($counts['community']),
            'socialHubBadge' => MiqansUnreadBadgeService::formatBadge($counts['social_hub']),
        ]);
    }
}
