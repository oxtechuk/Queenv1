<?php

namespace App\Mail;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewOrderAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $adminOrderUrl;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing('items');
        $this->adminOrderUrl = OrderResource::getUrl('view', ['record' => $this->order], panel: 'admin');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "طلب جديد #{$this->order->number} — {$this->order->customer_name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new-order-admin',
        );
    }
}
