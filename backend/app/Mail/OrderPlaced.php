<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderPlaced extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>|null  $paymentInstructions
     */
    public function __construct(
        public Order $order,
        public ?array $paymentInstructions = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Xác nhận đơn hàng {$this->order->code}");
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        return new Content(markdown: 'mail.order-placed');
    }
}
