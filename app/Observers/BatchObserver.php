<?php

namespace App\Observers;

use App\Models\Batch;
use App\Services\CommunityMembershipService;

class BatchObserver
{
    /**
     * Automatically create the Batch community group and sync moderators when a Batch is created.
     */
    public function created(Batch $batch): void
    {
        app(CommunityMembershipService::class)->syncBatchGroupAndModerators($batch);
    }

    /**
     * Keep Batch community group metadata and Ketua Protokoler/staff moderators synced when updated.
     */
    public function updated(Batch $batch): void
    {
        app(CommunityMembershipService::class)->syncBatchGroupAndModerators($batch);
    }
}
