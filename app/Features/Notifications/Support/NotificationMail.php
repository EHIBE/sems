<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\DTOs\NotificationMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class NotificationMail extends Mailable
{
    public function __construct(private readonly NotificationMessage $message) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->message->type->label().': '.($this->message->eventName ?? 'SEMS'));
    }

    public function content(): Content
    {
        $link = e($this->message->url);

        return new Content(htmlString: '<p>'.e($this->message->summary).'</p><p><a href="'.$link.'">'.$link.'</a></p>');
    }
}
