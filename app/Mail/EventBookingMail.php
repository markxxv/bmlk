<?php

namespace App\Mail;

use App\Models\EventBooking;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EventBookingMail extends Mailable
{
    public function __construct(public EventBooking $booking, public bool $withTelegram) {}

    private function eventName(): string
    {
        $event = $this->booking->event;

        return (string) ($event->getTranslation('name', $this->booking->locale, false) ?: $event->getTranslation('name', 'fr', false));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'BLACK MILK · '.__('Votre place est réservée').' · '.$this->eventName());
    }

    public function content(): Content
    {
        $event = $this->booking->event;
        $fmt = fn (int $cents): string => number_format($cents / 100, 2, ',', ' ').' €';
        $body = $this->booking->kind === 'deposit'
            ? __('Merci : votre acompte de :paid pour « :event » est bien reçu. Solde de :balance à régler avant la formation.', ['paid' => $fmt($this->booking->amount_cents), 'balance' => $fmt($this->booking->balanceCents()), 'event' => $this->eventName()])
            : __('Merci : votre paiement de :paid pour « :event » est bien reçu.', ['paid' => $fmt($this->booking->amount_cents), 'event' => $this->eventName()]);

        if (! $this->withTelegram) {
            $body .= ' '.__('Le lien du groupe Telegram vous sera envoyé par e-mail avant la formation.');
        }

        return new Content(
            view: 'emails.account-action',
            with: [
                'title' => __('Votre place est réservée'),
                'name' => $this->booking->name,
                'bodyText' => $body,
                'additionalActions' => [],
                'actionUrl' => $this->withTelegram && filled($event->telegram_url)
                    ? $event->telegram_url
                    : app(\App\Services\EventBookingService::class)->thanksUrl($this->booking),
                'actionLabel' => $this->withTelegram && filled($event->telegram_url)
                    ? __('Rejoindre le groupe Telegram')
                    : __('Voir ma réservation'),
                'expiry' => __('Le groupe Telegram de votre session : adresse, horaires et réponses à vos questions.'),
                'disclaimer' => __('Si vous n’êtes pas à l’origine de cette réservation, ignorez cet e-mail.'),
            ],
        );
    }
}
