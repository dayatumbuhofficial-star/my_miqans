<?php

namespace App\Mail;

use App\Models\BillingInvoice;
use App\Services\Notifications\SppEmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BillingReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BillingInvoice $invoice,
        public string $stageLabel = 'Pengingat Tagihan SPP'
    ) {}

    public function envelope(): Envelope
    {
        $subject = app(SppEmailTemplateService::class)->renderSubject($this->invoice);

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $html = app(SppEmailTemplateService::class)->renderHtml($this->invoice);

        return new Content(
            htmlString: $html,
        );
    }
}
