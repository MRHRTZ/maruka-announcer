<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StationStatusChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $station;
    public $oldStatus;
    public $newStatus;
    public $recipientRole;

    public function __construct($station, $oldStatus, $newStatus, $recipientRole)
    {
        $this->station = $station;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
        $this->recipientRole = $recipientRole;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '📢 Perubahan Status Stasiun ' . $this->station->name . ' - Maruka Announcer',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.station_status_changed',
        );
    }
}
