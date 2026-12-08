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

    public string $messageBody = '';

    public ?int $sharedProductId = null;

    /** @var mixed */
    public $attachment = null;

    public function selectGroup(int $groupId): void
    {
        $groups = $this->availableGroups();
        if ($groups->contains('id', $groupId)) {
            $this->activeGroupId = $groupId;
            $this->reset(['messageBody', 'sharedProductId', 'attachment']);

            if ($user = Auth::user()) {
                app(\App\Services\Notifications\MiqansUnreadBadgeService::class)->markCommunityGroupRead($user, $groupId);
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
            Notification::make()
                ->title('Grup ini dalam mode pengumuman atau Anda tidak memiliki izin mengirim pesan.')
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

    /**
     * @return array<string, mixed>
     */
    protected function buildChatViewData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        $groups = $this->availableGroups();
        $activeGroup = $this->activeGroup();

        $messages = collect();
        $pinnedMessages = collect();
        $groupMembers = collect();
        $canPost = false;
        $canModerate = false;

        if ($activeGroup) {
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
        }

        $shareableProducts = Product::active()
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'price', 'slug']);

        return [
            'groups' => $groups,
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
