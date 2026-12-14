<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\InteractsWithCommunityChat;
use App\Models\CommunityGroup;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class CommunityChatPage extends Page
{
    use InteractsWithCommunityChat;

    protected static ?string $slug = 'community-chat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleOvalLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik & LMS';

    protected static ?string $navigationLabel = 'Ruang Chat & Moderasi';

    protected static ?string $title = 'Ruang Chat & Moderasi Komunitas MIQANS';

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.pages.community-chat-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasAnyRole([
            'super_admin',
            'admin_internal',
            'finance',
            'ketua_protokoler',
            'protokoler',
            'mentor',
            'marketing',
        ]);
    }

    public function mount(): void
    {
        $requestedTab = request()->query('tab');
        if (in_array($requestedTab, ['groups', 'direct_admin'], true)) {
            $this->chatTab = $requestedTab;
        }

        $available = $this->availableGroups();
        $requestedGroupId = request()->query('group');
        if (is_numeric($requestedGroupId) && $available->contains('id', (int) $requestedGroupId)) {
            $this->activeGroupId = (int) $requestedGroupId;
            $selected = $available->firstWhere('id', $this->activeGroupId);
            if ($selected?->isDirectAdmin()) {
                $this->chatTab = 'direct_admin';
            }
        } else {
            $filtered = $this->chatTab === 'direct_admin'
                ? $available->filter(fn (CommunityGroup $g) => $g->isDirectAdmin())->values()
                : $available->filter(fn (CommunityGroup $g) => ! $g->isDirectAdmin())->values();

            $this->activeGroupId = $filtered->first()?->id ?? $available->first()?->id;
        }
    }

    protected function isAdminChatView(): bool
    {
        return true;
    }

    protected function availableGroups(): Collection
    {
        return CommunityGroup::active()
            ->with(['directUser'])
            ->withCount(['members', 'messages'])
            ->orderByRaw("CASE WHEN type = 'global' THEN 0 WHEN type = 'batch' THEN 1 WHEN type = 'product' THEN 2 WHEN type = 'alumni' THEN 3 WHEN type = 'direct_admin' THEN 4 ELSE 5 END")
            ->orderByDesc('updated_at')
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
