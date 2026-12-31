<?php

namespace Paymenter\Extensions\Others\BloxentGuard\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Goes out at once, not through the queue, where its code would lie readable in a table. */
class Letter extends Mailable
{
    public function __construct(public string $what, public array $given = []) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __("bxguard::t.mail_{$this->what}_subject", ['shop' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(html: 'bxguard::letter', with: ['what' => $this->what, 'given' => $this->given]);
    }
}
