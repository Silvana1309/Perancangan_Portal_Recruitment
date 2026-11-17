<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationStatusUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public JobApplication $application,
        public ?string $note,
    ) {
        $this->application->loadMissing('vacancy');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), 'Space & Shapes'),
            subject: 'Pembaruan status lamaran — '.$this->application->vacancy->title,
        );
    }

    public function content(): Content
    {
        $statuses = [
            'new' => 'Lamaran diterima',
            'reviewing' => 'Sedang ditinjau',
            'interview' => 'Tahap wawancara',
            'accepted' => 'Lolos seleksi',
            'rejected' => 'Belum lolos seleksi',
        ];

        return new Content(
            view: 'emails.application-status-updated',
            text: 'emails.application-status-updated-text',
            with: ['status' => $statuses[$this->application->status] ?? $this->application->status],
        );
    }
}
