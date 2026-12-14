<?php

namespace App\Filament\Concerns;

use App\Models\CommunityGroup;
use App\Models\CommunityMessage;
use App\Models\Product;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\WithFileUploads;

trait InteractsWithCommunityChat
{
    use WithFileUploads;

    public ?int $activeGroupId = null;

    public string $chatTab = 'groups';

    public string $messageBody = '';

    public ?int $sharedProductId = null;

    /** @var mixed */
    public $attachment = null;

    public function switchChatTab(string $tab): void
    {
        if (! in_array($tab, ['groups', 'direct_admin'], true)) {
            return;
        }

        $this->chatTab = $tab;

        $groups = $this->availableGroups();
        $filtered = $tab === 'direct_admin'
            ? $groups->filter(fn (CommunityGroup $g) => $g->isDirectAdmin())->values()
            : $groups->filter(fn (CommunityGroup $g) => ! $g->isDirectAdmin())->values();

        if ($filtered->isNotEmpty()) {
            $this->activeGroupId = $filtered->first()->id;
        } else {
            $this->activeGroupId = null;
        }

        $this->reset(['messageBody', 'sharedProductId', 'attachment']);
    }

    public function selectGroup(int $groupId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $groups = $this->availableGroups();
        /** @var CommunityGroup|null $target */
        $target = $groups->firstWhere('id', $groupId);

        if ($target && $target->canUserAccess($user)) {
            $this->activeGroupId = $groupId;
            if ($target->isDirectAdmin()) {
                $this->chatTab = 'direct_admin';
            }
            $this->reset(['messageBody', 'sharedProductId', 'attachment']);

            if ($user) {
                app(\App\Services\Notifications\MiqansUnreadBadgeService::class)->markCommunityGroupRead($user, $groupId);
                if (! $this->isAdminChatView() && $target->isDirectAdmin()) {
                    app(\App\Services\MiqansNotificationService::class)->markCampaignRecipientsReadForGroup($user, $groupId);
                }
            }
        }
    }

    public function sendMessage(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $group = $this->activeGroup();

        if (! $user || ! $group) {
            return;
        }

        if (! $group->canUserPost($user)) {
            $msg = $group->isDirectAdmin()
                ? 'Saluran Admin MIQA (Resmi) adalah saluran notifikasi resmi satu arah.'
                : 'Grup ini dalam mode pengumuman atau Anda tidak memiliki izin mengirim pesan.';

            Notification::make()
                ->title($msg)
                ->danger()
                ->send();

            return;
        }

        $this->validate([
            'messageBody' => ['nullable', 'string', 'max:3000'],
            'sharedProductId' => ['nullable', 'integer', 'exists:products,id'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,pdf', 'max:10240'],
        ]);

        $body = trim($this->messageBody);
        if (blank($body) && ! $this->sharedProductId && ! $this->attachment) {
            Notification::make()
                ->title('Tulis pesan, pilih kelas untuk dibagikan, atau unggah lampiran terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $attachmentPath = null;
        if ($this->attachment) {
            $attachmentPath = $this->attachment->store('community/attachments', 'public');
        }

        CommunityMessage::create([
            'community_group_id' => $group->id,
            'user_id' => $user->id,
            'body' => filled($body) ? $body : null,
            'attachment_path' => $attachmentPath,
            'shared_product_id' => $this->sharedProductId ?: null,
            'is_pinned' => false,
        ]);

        $this->reset(['messageBody', 'sharedProductId', 'attachment']);
    }

    public function togglePin(int $messageId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $group = $this->activeGroup();

        if (! $user || ! $group || ! $group->canUserModerate($user)) {
            Notification::make()
                ->title('Hanya Admin, Mentor, atau Moderator yang dapat menyematkan (Pin) pesan.')
                ->danger()
                ->send();

            return;
        }

        $message = CommunityMessage::where('community_group_id', $group->id)->find($messageId);
        if (! $message) {
            return;
        }

        $message->update(['is_pinned' => ! $message->is_pinned]);

        Notification::make()
            ->title($message->is_pinned ? 'Pesan berhasil disematkan (Pinned).' : 'Sematan pesan dilepas (Unpinned).')
            ->success()
            ->send();
    }

    public function deleteMessage(int $messageId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $group = $this->activeGroup();

        if (! $user || ! $group) {
            return;
        }

        $message = CommunityMessage::where('community_group_id', $group->id)->find($messageId);
        if (! $message) {
            return;
        }

        $canDelete = $group->canUserModerate($user) || (int) $message->user_id === (int) $user->id;
        if (! $canDelete) {
            Notification::make()
                ->title('Anda tidak memiliki izin menghapus pesan ini.')
                ->danger()
                ->send();

            return;
        }

        $message->delete();

        Notification::make()
            ->title('Pesan telah dihapus.')
            ->success()
            ->send();
    }

    abstract protected function availableGroups(): Collection;

    protected function activeGroup(): ?CommunityGroup
    {
        $groups = $this->availableGroups();
        if ($groups->isEmpty()) {
            return null;
        }

        if ($this->activeGroupId) {
            $found = $groups->firstWhere('id', $this->activeGroupId);
            if ($found) {
                return $found;
            }
        }

        $first = $groups->first();
        $this->activeGroupId = $first?->id;

        return $first;
    }

    protected function isAdminChatView(): bool
    {
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildChatViewData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        $groups = $this->availableGroups();
        $directAdminGroups = $groups->filter(fn (CommunityGroup $g) => $g->isDirectAdmin())->values();
        $regularGroups = $groups->filter(fn (CommunityGroup $g) => ! $g->isDirectAdmin())->values();
        $activeGroup = $this->activeGroup();

        $messages = collect();
        $pinnedMessages = collect();
        $groupMembers = collect();
        $canPost = false;
        $canModerate = false;

        if ($activeGroup && $activeGroup->canUserAccess($user)) {
            $messages = CommunityMessage::with(['user.roles', 'user.alumniProfile', 'sharedProduct.category'])
                ->where('community_group_id', $activeGroup->id)
                ->orderBy('created_at', 'asc')
                ->limit(100)
                ->get();

            $pinnedMessages = $messages->where('is_pinned', true)->values();
            $groupMembers = $activeGroup->members()
                ->with('user')
                ->latest('id')
                ->limit(10)
                ->get()
                ->pluck('user')
                ->filter()
                ->values();
            $canPost = $activeGroup->canUserPost($user);
            $canModerate = $activeGroup->canUserModerate($user);
        } else {
            $activeGroup = null;
        }

        $groupUnreadCounts = $user
            ? app(\App\Services\Notifications\MiqansUnreadBadgeService::class)->unreadCountsByGroup($user, $groups->pluck('id')->all())
            : [];

        $shareableProducts = Product::active()
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'price', 'slug']);

        return [
            'groups' => $groups,
            'directAdminGroups' => $directAdminGroups,
            'regularGroups' => $regularGroups,
            'groupUnreadCounts' => $groupUnreadCounts,
            'isAdminChatView' => $this->isAdminChatView(),
            'chatTab' => $this->chatTab,
            'activeGroup' => $activeGroup,
            'messages' => $messages,
            'pinnedMessages' => $pinnedMessages,
            'groupMembers' => $groupMembers,
            'canPost' => $canPost,
            'canModerate' => $canModerate,
            'shareableProducts' => $shareableProducts,
        ];
    }
}
