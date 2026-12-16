<?php

namespace App\Mail;

use App\Models\RestaurantMaster;
use App\Models\TableReservation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewTableReservationMail extends Mailable
{
    use Queueable, SerializesModels;

    public TableReservation $reservation;
    public RestaurantMaster $restaurant;

    public function __construct(TableReservation $reservation, RestaurantMaster $restaurant)
    {
        $this->reservation = $reservation;
        $this->restaurant = $restaurant;
    }

    public function envelope(): Envelope
    {
        $code = $this->reservation->reservation_code ?? ('#' . $this->reservation->id);

        return new Envelope(
            subject: "New Table Reservation {$code} - {$this->reservation->customer_name} | {$this->restaurant->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new_table_reservation',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
