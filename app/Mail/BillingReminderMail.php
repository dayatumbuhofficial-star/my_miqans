<?php

namespace App\Mail;

use App\Models\BillingInvoice;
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
        return new Envelope(
            subject: "[My MIQANS] {$this->stageLabel} — Invoice #{$this->invoice->invoice_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.billing-reminder',
            with: [
                'invoice' => $this->invoice,
                'stageLabel' => $this->stageLabel,
                'payUrl' => route('billing.pay', $this->invoice),
            ],
        );
    }
}
