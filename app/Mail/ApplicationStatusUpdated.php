<?php

namespace App\Mail;

use App\Models\JobApplication;
use App\Support\ApplicationStatus;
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
            subject: 'Pembaruan status lamaran — '.$this->application->vacancy->judul,
        );
    }

    public function content(): Content
    {
        $statuses = [
            'new' => 'Lamaran terkirim',
            'reviewing' => 'Sedang ditinjau',
            'interview' => 'Tahap wawancara',
            'accepted' => 'Diterima',
            'rejected' => 'Belum lolos seleksi',
        ];
        $interview = $this->application->status === 'interview' && $this->application->jadwal_wawancara;

        return new Content(
            view: 'emails.application-status-updated',
            text: 'emails.application-status-updated-text',
            with: [
                'status' => $statuses[$this->application->status] ?? $this->application->status,
                'statusUrl' => ApplicationStatus::applicantUrl($this->application),
                'schedule' => $interview ? $this->application->interviewSchedule() : null,
                'location' => $interview ? $this->application->lokasi_wawancara : null,
            ],
        );
    }
}
