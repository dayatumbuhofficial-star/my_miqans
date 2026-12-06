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
            'ketua_protokoler',
            'protokoler',
            'mentor',
            'marketing',
        ]);
    }

    public function mount(): void
    {
        $requestedGroupId = request()->query('group');
        if (is_numeric($requestedGroupId)) {
            $this->activeGroupId = (int) $requestedGroupId;
        } else {
            $this->activeGroupId = $this->availableGroups()->first()?->id;
        }
    }

    protected function availableGroups(): Collection
    {
        return CommunityGroup::active()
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
