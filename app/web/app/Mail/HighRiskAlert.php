<?php

namespace App\Mail;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class HighRiskAlert extends Mailable
{
    use Queueable;

    public function __construct(public Enrollment $enrollment, public User $recipient) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'High risk: '.$this->enrollment->student->user->name.' in '.$this->enrollment->course->code);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.high-risk');
    }
}
