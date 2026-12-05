<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PassengerMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $customerName,
        public ?string $tripTitle,
        public string $subjectLine,
        public string $bodyText
    ) {}

    public function build()
    {
        return $this->subject($this->subjectLine)
            ->view('emails.passenger_message');
    }
}