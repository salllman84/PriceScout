<?php

namespace App\Domain\Alerts;

use App\Models\PriceAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notification emailed when a watched product hits the shopper's target PKR price.
 */
class PriceDropAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly PriceAlert $alert,
        public readonly int $currentMinPricePkr,
        public readonly string $cheapestStoreName,
    ) {}

    public function envelope(): Envelope
    {
        $title = $this->alert->product?->displayTitle() ?? 'Watched Product';

        return new Envelope(
            subject: "Price Drop Alert: {$title} is now Rs. ".number_format($this->currentMinPricePkr),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.price-drop-alert',
        );
    }
}
