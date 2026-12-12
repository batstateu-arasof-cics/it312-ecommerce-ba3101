<?php

namespace App\Modules\Notifications\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $template,
        public array $data,
    ) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->template) {
            'order_placed' => 'We received your order',
            'payment_confirmed' => 'Your payment has been confirmed',
            'order_cancelled' => 'Your order has been cancelled',
            'order_shipped' => 'Your order has shipped',
            'stock_low' => 'Low-stock alert',
            default => 'Update from '.config('app.name'),
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(view: 'notifications::emails.'.$this->template);
    }
}
