<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewStationRegistrationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $station;
    public $adminUser;

    public function __construct($station, $adminUser)
    {
        $this->station = $station;
        $this->adminUser = $adminUser;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🔔 Permintaan Pendaftaran Stasiun Baru - Maruka Announcer',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.new_station_registration',
        );
    }
}
