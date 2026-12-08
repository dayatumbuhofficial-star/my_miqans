<?php

namespace App\Filament\Miqans\Pages;

use App\Models\SocialPost;
use App\Models\SocialPostComment;
use App\Models\SocialPostLike;
use App\Models\User;
use App\Models\UserFollow;
use App\Services\Notifications\MiqansUnreadBadgeService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\WithFileUploads;

class SocialHubPage extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'social-hub';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Sosial Hub';

    protected static ?string $title = 'Sosial Hub MIQANS';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.miqans.pages.social-hub-page';

    public string $feedTab = 'all'; // 'all', 'following', 'popular'

    public string $categoryFilter = 'all';

    public string $search = '';

    // Composer state
    public string $postContent = '';

    public string $postCategory = 'Diskusi';

    /** @var mixed */
    public $postImage = null;

    // Inline comment state keyed by post_id
    /** @var array<int, string> */
    public array $commentBodies = [];

    /** @var array<int, bool> */
    public array $openComments = [];

    public static function getNavigationBadge(): ?string
    {
        $user = Auth::user();
        if (! $user) {
            return null;
        }

        return MiqansUnreadBadgeService::formatBadge(
            app(MiqansUnreadBadgeService::class)->unreadSocialHubCount($user)
        );
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function mount(): void
    {
        if ($user = Auth::user()) {
            app(MiqansUnreadBadgeService::class)->markSocialHubSeen($user);
        }
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['all', 'following', 'popular'], true)) {
            $this->feedTab = $tab;
        }
    }

    public function createPost(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $validated = $this->validate([
            'postContent' => ['required', 'string', 'min:3', 'max:3000'],
            'postCategory' => ['required', 'string', 'in:Diskusi,Karya,Info,Inspirasi'],
            'postImage' => ['nullable', 'image', 'max:5120'],
        ]);

        $imagePath = null;
        if ($this->postImage) {
            $imagePath = $this->postImage->store('social-hub', 'public');
        }

        SocialPost::create([
            'user_id' => $user->id,
            'content' => trim($validated['postContent']),
            'category' => $validated['postCategory'],
            'image_path' => $imagePath,
            'is_pinned' => false,
            'likes_count' => 0,
            'comments_count' => 0,
            'shares_count' => 0,
        ]);

        $this->reset(['postContent', 'postImage']);
        $this->postCategory = 'Diskusi';

        Notification::make()
            ->title('Postingan Anda berhasil diterbitkan di Sosial Hub!')
            ->success()
            ->send();
    }

    public function toggleLike(int $postId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $post = SocialPost::find($postId);
        if (! $post) {
            return;
        }

        $existing = SocialPostLike::where('social_post_id', $post->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            SocialPostLike::create([
                'social_post_id' => $post->id,
                'user_id' => $user->id,
            ]);
        }

        $post->update([
            'likes_count' => $post->likes()->count(),
        ]);
    }

    public function toggleComments(int $postId): void
    {
        $this->openComments[$postId] = ! ($this->openComments[$postId] ?? false);
    }

    public function addComment(int $postId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $post = SocialPost::find($postId);
        if (! $post) {
            return;
        }

        $body = trim((string) ($this->commentBodies[$postId] ?? ''));
        if ($body === '') {
            Notification::make()
                ->title('Tulis komentar terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        SocialPostComment::create([
            'social_post_id' => $post->id,
            'user_id' => $user->id,
            'body' => mb_substr($body, 0, 1500),
        ]);

        $post->update([
            'comments_count' => $post->comments()->count(),
        ]);

        $this->commentBodies[$postId] = '';
        $this->openComments[$postId] = true;
    }

    public function recordShare(int $postId): void
    {
        $post = SocialPost::find($postId);
        if (! $post) {
            return;
        }

        $post->increment('shares_count');

        Notification::make()
            ->title('Tautan postingan siap dibagikan!')
            ->success()
            ->send();
    }

    public function toggleFollow(int $targetUserId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || $user->id === $targetUserId) {
            return;
        }

        $target = User::find($targetUserId);
        if (! $target) {
            return;
        }

        $existing = UserFollow::where('follower_id', $user->id)
            ->where('following_id', $target->id)
            ->first();

        if ($existing) {
            $existing->delete();
            Notification::make()
                ->title("Berhenti mengikuti {$target->name}.")
                ->info()
                ->send();
        } else {
            UserFollow::create([
                'follower_id' => $user->id,
                'following_id' => $target->id,
            ]);
            Notification::make()
                ->title("Anda sekarang mengikuti (Subscribed) {$target->name}!")
                ->success()
                ->send();
        }
    }

    public function togglePin(int $postId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['super_admin', 'admin_internal', 'mentor'])) {
            return;
        }

        $post = SocialPost::find($postId);
        if (! $post) {
            return;
        }

        $post->update(['is_pinned' => ! $post->is_pinned]);

        Notification::make()
            ->title($post->is_pinned ? 'Postingan disematkan (Pinned).' : 'Sematan postingan dilepas.')
            ->success()
            ->send();
    }

    public function deletePost(int $postId): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $post = SocialPost::find($postId);
        if (! $post) {
            return;
        }

        $isAdmin = $user->hasAnyRole(['super_admin', 'admin_internal']);
        if (! $isAdmin && (int) $post->user_id !== (int) $user->id) {
            return;
        }

        $post->delete();

        Notification::make()
            ->title('Postingan berhasil dihapus.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User $currentUser */
        $currentUser = Auth::user();
        $isAdmin = $currentUser->hasAnyRole(['super_admin', 'admin_internal', 'mentor']);

        $followingIds = UserFollow::where('follower_id', $currentUser->id)
            ->pluck('following_id')
            ->all();

        $query = SocialPost::with([
            'user.roles',
            'user.alumniProfile',
            'likes',
            'comments.user',
        ]);

        if ($this->feedTab === 'following') {
            $query->whereIn('user_id', $followingIds !== [] ? $followingIds : [-1]);
        }

        if ($this->categoryFilter !== 'all') {
            $query->where('category', $this->categoryFilter);
        }

        $q = trim($this->search);
        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('content', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$q}%"));
            });
        }

        if ($this->feedTab === 'popular') {
            $query->orderByDesc('is_pinned')
                ->orderByRaw('(likes_count + comments_count * 2 + shares_count) DESC')
                ->orderByDesc('created_at');
        } else {
            $query->orderByDesc('is_pinned')
                ->orderByDesc('created_at');
        }

        $posts = $query->limit(50)->get();

        // Subscriber counts for all authors shown
        $authorIds = $posts->pluck('user_id')->unique()->values()->all();
        $subscriberCounts = UserFollow::query()
            ->whereIn('following_id', $authorIds !== [] ? $authorIds : [-1])
            ->selectRaw('following_id, COUNT(*) as cnt')
            ->groupBy('following_id')
            ->pluck('cnt', 'following_id')
            ->all();

        // Profile summary stats
        $myStats = [
            'posts' => SocialPost::where('user_id', $currentUser->id)->count(),
            'following' => count($followingIds),
            'subscribers' => UserFollow::where('following_id', $currentUser->id)->count(),
        ];

        // Recommended mentors, creators, and active MIQANS to subscribe
        $recommendedUsers = User::query()
            ->where('id', '!=', $currentUser->id)
            ->with(['roles', 'alumniProfile'])
            ->withCount('followers')
            ->orderByDesc('followers_count')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return [
            'currentUser' => $currentUser,
            'isAdmin' => $isAdmin,
            'posts' => $posts,
            'followingIds' => $followingIds,
            'subscriberCounts' => $subscriberCounts,
            'myStats' => $myStats,
            'recommendedUsers' => $recommendedUsers,
        ];
    }
}
