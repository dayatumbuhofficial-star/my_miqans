<?php

namespace App\Mail;

use App\Models\BillingInvoice;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentConfirmedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Model $payable,
        public PaymentTransaction $transaction
    ) {}

    public function envelope(): Envelope
    {
        $title = $this->payable instanceof BillingInvoice
            ? "SPP Bulan ke-{$this->payable->month_number} (#{$this->payable->invoice_number})"
            : ($this->payable instanceof Order ? "Order #{$this->payable->order_number}" : $this->transaction->reference_code);

        return new Envelope(
            subject: "[My MIQANS] Konfirmasi Pembayaran Lunas — {$title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-confirmed',
            with: [
                'payable' => $this->payable,
                'transaction' => $this->transaction,
                'isBillingInvoice' => $this->payable instanceof BillingInvoice,
                'portalUrl' => url('/miqans'),
            ],
        );
    }
}
