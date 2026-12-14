<?php

namespace App\Filament\Miqans\Pages;

use App\Filament\Concerns\InteractsWithCommunityChat;
use App\Models\CommunityGroup;
use App\Models\User;
use App\Services\CommunityMembershipService;
use App\Services\MiqansNotificationService;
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
            app(MiqansNotificationService::class)->getOrCreateAdminDmGroup($user);
        }

        $available = $this->availableGroups();
        $requestedGroupId = request()->query('group');
        if (is_numeric($requestedGroupId) && $available->contains('id', (int) $requestedGroupId)) {
            $this->activeGroupId = (int) $requestedGroupId;
        } else {
            // Default to Admin MIQA DM if it has unread messages, otherwise first available group
            $dmGroup = $available->first(fn (CommunityGroup $g) => $g->isDirectAdmin());
            $unreadMap = $user
                ? app(MiqansUnreadBadgeService::class)->unreadCountsByGroup($user, $available->pluck('id')->all())
                : [];

            if ($dmGroup && ($unreadMap[$dmGroup->id] ?? 0) > 0) {
                $this->activeGroupId = $dmGroup->id;
            } else {
                $this->activeGroupId = $available->first(fn (CommunityGroup $g) => ! $g->isDirectAdmin())?->id
                    ?? $available->first()?->id;
            }
        }

        if ($user && $this->activeGroupId) {
            app(MiqansUnreadBadgeService::class)->markCommunityGroupRead($user, $this->activeGroupId);
            app(MiqansNotificationService::class)->markCampaignRecipientsReadForGroup($user, $this->activeGroupId);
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
            ->where(function ($q) use ($user): void {
                $q->where(function ($dm) use ($user): void {
                    $dm->where('type', CommunityGroup::TYPE_DIRECT_ADMIN)
                        ->where('direct_user_id', $user->id);
                })->orWhere(function ($regular) use ($user): void {
                    $regular->where('type', '!=', CommunityGroup::TYPE_DIRECT_ADMIN)
                        ->whereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
                });
            })
            ->withCount('members')
            ->orderByRaw("CASE WHEN type = 'direct_admin' THEN 0 WHEN type = 'global' THEN 1 WHEN type = 'batch' THEN 2 WHEN type = 'product' THEN 3 WHEN type = 'alumni' THEN 4 ELSE 5 END")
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
