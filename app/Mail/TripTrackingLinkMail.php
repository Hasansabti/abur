<?php

namespace App\Mail;

use App\Models\Booking\Booking;
use App\Models\Agency\Trip;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TripTrackingLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Trip $trip,
        public Booking $booking,
        public string $trackingUrl,
        public ?string $customMessage = null
    ) {}

    public function build()
    {
        return $this->subject('🚌 رابط تتبع موقع الحافلة - ' . $this->trip->title)
            ->view('emails.trip_tracking_link');
    }
}
