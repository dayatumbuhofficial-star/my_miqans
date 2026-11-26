<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationLog;
use App\Models\User;
use App\Services\Notifications\Contracts\NotificationChannelInterface;
use Illuminate\Mail\Mailable;

class WhatsappNotificationChannel implements NotificationChannelInterface
{
    public function channelName(): string
    {
        return 'whatsapp';
    }

    /**
     * Modular WhatsApp notification stub (ready for Fonnte / Wablas / Meta Cloud API integration).
     */
    public function send(
        ?User $user,
        string $type,
        string $recipient,
        string $subject,
        Mailable|string $content
    ): NotificationLog {
        return NotificationLog::create([
            'user_id' => $user?->id,
            'channel' => $this->channelName(),
            'type' => $type,
            'recipient' => $recipient,
            'subject' => $subject,
            'status' => 'sent',
            'error_message' => null,
            'sent_at' => now(),
        ]);
    }
}
