<?php

namespace App\Services\Notifications;

use App\Models\BillingInvoice;
use App\Models\CommunityGroupMember;
use App\Models\CommunityMessage;
use App\Models\SocialPost;
use App\Models\SocialPostComment;
use App\Models\SocialPostLike;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Support\Facades\Schema;

class MiqansUnreadBadgeService
{
    public function unpaidSppCount(User $user): int
    {
        if (! Schema::hasTable('billing_invoices')) {
            return 0;
        }

        return BillingInvoice::where('user_id', $user->id)
            ->whereIn('status', ['unpaid', 'overdue'])
            ->count();
    }

    public function unreadCommunityCount(User $user): int
    {
        if (! Schema::hasTable('community_group_members') || ! Schema::hasTable('community_messages')) {
            return 0;
        }

        $memberships = CommunityGroupMember::where('user_id', $user->id)
            ->get(['community_group_id', 'last_read_at', 'joined_at']);

        if ($memberships->isEmpty()) {
            return 0;
        }

        $total = 0;
        foreach ($memberships as $m) {
            $query = CommunityMessage::where('community_group_id', $m->community_group_id)
                ->where('user_id', '!=', $user->id);

            if ($m->last_read_at !== null) {
                $query->where('created_at', '>', $m->last_read_at);
            }

            $total += $query->count();
        }

        return $total;
    }

    /**
     * Get per-group unread message counts for a user (including Admin MIQA DM room).
     *
     * @param  array<int, int>  $groupIds
     * @return array<int, int>
     */
    public function unreadCountsByGroup(User $user, array $groupIds = []): array
    {
        if (! Schema::hasTable('community_group_members') || ! Schema::hasTable('community_messages')) {
            return [];
        }

        $query = CommunityGroupMember::where('user_id', $user->id);
        if ($groupIds !== []) {
            $query->whereIn('community_group_id', $groupIds);
        }

        $memberships = $query->get(['community_group_id', 'last_read_at']);
        $result = [];

        foreach ($memberships as $m) {
            $msgQuery = CommunityMessage::where('community_group_id', $m->community_group_id)
                ->where('user_id', '!=', $user->id);

            if ($m->last_read_at !== null) {
                $msgQuery->where('created_at', '>', $m->last_read_at);
            }

            $result[(int) $m->community_group_id] = $msgQuery->count();
        }

        return $result;
    }

    public function unreadSocialHubCount(User $user): int
    {
        if (! Schema::hasTable('social_posts')) {
            return 0;
        }

        $since = $user->social_hub_last_seen_at;

        // 1. New posts from other users
        $postsQuery = SocialPost::where('user_id', '!=', $user->id);
        if ($since !== null) {
            $postsQuery->where('created_at', '>', $since);
        }
        $newPosts = $postsQuery->count();

        // 2. New likes/comments on user's own posts from others + new followers
        $myPostIds = SocialPost::where('user_id', $user->id)->pluck('id');
        $newInteractions = 0;

        if ($myPostIds->isNotEmpty()) {
            $likesQ = SocialPostLike::whereIn('social_post_id', $myPostIds)
                ->where('user_id', '!=', $user->id);
            $commentsQ = SocialPostComment::whereIn('social_post_id', $myPostIds)
                ->where('user_id', '!=', $user->id);

            if ($since !== null) {
                $likesQ->where('created_at', '>', $since);
                $commentsQ->where('created_at', '>', $since);
            }

            $newInteractions += $likesQ->count() + $commentsQ->count();
        }

        if (Schema::hasTable('user_follows')) {
            $followsQ = UserFollow::where('following_id', $user->id);
            if ($since !== null) {
                $followsQ->where('created_at', '>', $since);
            }
            $newInteractions += $followsQ->count();
        }

        return $newPosts + $newInteractions;
    }

    public function markCommunityGroupRead(User $user, int $groupId): void
    {
        if (! Schema::hasTable('community_group_members') || ! Schema::hasColumn('community_group_members', 'last_read_at')) {
            return;
        }

        CommunityGroupMember::where('community_group_id', $groupId)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);
    }

    public function markSocialHubSeen(User $user): void
    {
        if (! Schema::hasColumn('users', 'social_hub_last_seen_at')) {
            return;
        }

        $user->forceFill(['social_hub_last_seen_at' => now()])->saveQuietly();
    }

    /**
     * @return array{spp: int, community: int, social_hub: int}
     */
    public function countsFor(User $user): array
    {
        return [
            'spp' => $this->unpaidSppCount($user),
            'community' => $this->unreadCommunityCount($user),
            'social_hub' => $this->unreadSocialHubCount($user),
        ];
    }

    public static function formatBadge(int $count): ?string
    {
        if ($count <= 0) {
            return null;
        }

        return $count > 9 ? '9+' : (string) $count;
    }
}
