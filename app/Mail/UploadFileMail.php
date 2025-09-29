<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use App\Models\System\Employee;
use App\Models\System\EmployeeSlip;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Contracts\Queue\ShouldQueue;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class UploadFileMail extends Mailable
{
    use Queueable, SerializesModels;

    public $employee;
    public $slip;
    public $media;

    /**
     * Create a new message instance.
     */
    public function __construct(Employee $employee, EmployeeSlip $slip, Media $media)
    {
        $this->employee = $employee;
        $this->slip = $slip;
        $this->media = $media;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Document Available - ' . ucfirst($this->slip->slip_type),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mails.file-upload-announcement',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
