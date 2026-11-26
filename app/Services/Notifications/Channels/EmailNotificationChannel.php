<?php

namespace App\Services\Notifications\Channels;

use App\Models\NotificationLog;
use App\Models\User;
use App\Services\Notifications\Contracts\NotificationChannelInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EmailNotificationChannel implements NotificationChannelInterface
{
    public function channelName(): string
    {
        return 'email';
    }

    public function send(
        ?User $user,
        string $type,
        string $recipient,
        string $subject,
        Mailable|string $content
    ): NotificationLog {
        try {
            if ($content instanceof Mailable) {
                Mail::to($recipient)->send($content);
            } else {
                Mail::raw($content, function ($message) use ($recipient, $subject): void {
                    $message->to($recipient)->subject($subject);
                });
            }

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
        } catch (Throwable $exception) {
            return NotificationLog::create([
                'user_id' => $user?->id,
                'channel' => $this->channelName(),
                'type' => $type,
                'recipient' => $recipient,
                'subject' => $subject,
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'sent_at' => null,
            ]);
        }
    }
}
