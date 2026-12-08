<?php

namespace App\Filament\Miqans\Pages;

use App\Filament\Concerns\InteractsWithCommunityChat;
use App\Models\CommunityGroup;
use App\Models\User;
use App\Services\CommunityMembershipService;
use App\Services\Notifications\MiqansUnreadBadgeService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class CommunityPage extends Page
{
    use InteractsWithCommunityChat;

    protected static ?string $slug = 'community';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Komunitas';

    protected static ?string $title = 'Komunitas & Grup Diskusi MIQANS';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.miqans.pages.community-page';

    public static function getNavigationBadge(): ?string
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        return MiqansUnreadBadgeService::formatBadge(
            app(MiqansUnreadBadgeService::class)->unreadCommunityCount($user)
        );
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function mount(CommunityMembershipService $membershipService): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user) {
            $lobby = $membershipService->ensureGlobalLobby();
            $membershipService->addMember($lobby, $user, 'member');
            $membershipService->syncAlumniGroup($user);
        }

        $requestedGroupId = request()->query('group');
        if (is_numeric($requestedGroupId)) {
            $this->activeGroupId = (int) $requestedGroupId;
        } else {
            $this->activeGroupId = $this->availableGroups()->first()?->id;
        }

        if ($user && $this->activeGroupId) {
            app(MiqansUnreadBadgeService::class)->markCommunityGroupRead($user, $this->activeGroupId);
        }
    }

    protected function availableGroups(): Collection
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return collect();
        }

        return CommunityGroup::active()
            ->whereHas('members', fn ($q) => $q->where('user_id', $user->id))
            ->withCount('members')
            ->orderByRaw("CASE WHEN type = 'global' THEN 0 WHEN type = 'batch' THEN 1 WHEN type = 'product' THEN 2 WHEN type = 'alumni' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return $this->buildChatViewData();
    }
}
