<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Résumé hebdomadaire de l'activité du site (App\Services\WeeklyDigest). */
class WeeklyDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $digest)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Résumé de la semaine — '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.weekly-digest');
    }
}
