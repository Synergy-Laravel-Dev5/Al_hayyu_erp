<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BookingCreatedAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $companyName;

    public function __construct(Booking $booking)
    {
        $this->booking = $booking;
        $this->companyName = $booking->company->company_name ?? ($booking->company->name ?? 'Company');
    }

    public function build()
    {
        return $this->subject("New Booking #{$this->booking->booking_number} Created by {$this->companyName} - Awaiting Approval")
            ->view('emails.booking_created_admin')
            ->with([
                'booking'     => $this->booking,
                'companyName' => $this->companyName,
                'url'         => route('booking.show', $this->booking->id),
            ]);
    }
}
