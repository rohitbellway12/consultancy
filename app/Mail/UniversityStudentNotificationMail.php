<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class UniversityStudentNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $universityName;
    public string $studentName;
    public string $notificationTitle;
    public string $messageBody;
    public ?string $attachmentPath;
    public ?string $attachmentName;

    public function __construct(
        string $universityName,
        string $studentName,
        string $notificationTitle,
        string $messageBody,
        ?string $attachmentPath = null,
        ?string $attachmentName = null
    ) {
        $this->universityName    = $universityName;
        $this->studentName       = $studentName;
        $this->notificationTitle = $notificationTitle;
        $this->messageBody       = $messageBody;
        $this->attachmentPath    = $attachmentPath;
        $this->attachmentName    = $attachmentName;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "{$this->notificationTitle} – {$this->universityName}"
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.university_student_notification',
        );
    }

    public function attachments(): array
    {
        if ($this->attachmentPath && Storage::disk('public')->exists($this->attachmentPath)) {
            return [
                Attachment::fromStorageDisk('public', $this->attachmentPath)
                    ->as($this->attachmentName ?: 'Notice_Attachment.pdf'),
            ];
        }

        return [];
    }
}

