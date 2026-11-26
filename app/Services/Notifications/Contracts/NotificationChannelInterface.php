<?php

namespace App\Services\Notifications\Contracts;

use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Mail\Mailable;

interface NotificationChannelInterface
{
    /**
     * Return the channel identifier (e.g., 'email', 'whatsapp').
     */
    public function channelName(): string;

    /**
     * Send a notification and record the outcome in notification_logs.
     */
    public function send(
        ?User $user,
        string $type,
        string $recipient,
        string $subject,
        Mailable|string $content
    ): NotificationLog;
}
