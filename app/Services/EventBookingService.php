<?php

namespace App\Services;

use App\Mail\EventBookingMail;
use App\Models\Event;
use App\Models\EventBooking;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class EventBookingService
{
    /** Creates a pending booking and returns the Stripe Checkout URL (null when Stripe is unavailable). */
    public function checkoutUrl(Event $event, string $kind, array $customer): ?string
    {
        if (! config('services.stripe.secret')) {
            Log::warning('Stripe secret key is not configured.');

            return null;
        }

        $total = $event->priceCents();
        $amount = $kind === 'deposit' ? $event->depositCents() : $total;
        $name = (string) ($event->getTranslation('name', app()->getLocale(), false) ?: $event->getTranslation('name', 'fr', false));

        $booking = EventBooking::query()->create([
            'event_id' => $event->id,
            'name' => $customer['name'],
            'email' => Str::lower(trim($customer['email'])),
            'phone' => $customer['phone'] ?? null,
            'kind' => $kind,
            'amount_cents' => $amount,
            'total_cents' => $total,
            'currency' => 'eur',
            'status' => 'pending',
            'locale' => app()->getLocale(),
            'access_token' => Str::random(64),
        ]);

        try {
            $response = Http::asForm()
                ->withToken(config('services.stripe.secret'))
                ->withHeaders(['Idempotency-Key' => "bmlk-event-booking-{$booking->id}"])
                ->timeout(15)
                ->post('https://api.stripe.com/v1/checkout/sessions', [
                    'mode' => 'payment',
                    'locale' => app()->getLocale(),
                    'customer_email' => $booking->email,
                    'client_reference_id' => 'event-'.$booking->id,
                    'metadata' => ['event_booking_id' => (string) $booking->id, 'event_id' => (string) $event->id],
                    'payment_intent_data' => ['metadata' => ['event_booking_id' => (string) $booking->id]],
                    'line_items' => [[
                        'price_data' => [
                            'currency' => 'eur',
                            'unit_amount' => $amount,
                            'product_data' => ['name' => Str::limit($name.($kind === 'deposit' ? ' — '.__('acompte 30 %') : ''), 150)],
                        ],
                        'quantity' => 1,
                    ]],
                    'success_url' => $this->thanksUrl($booking).'&session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('calendrier.book', ['event' => $event->id]),
                ]);

            if (! $response->successful() || ! $response->json('id') || ! $response->json('url')) {
                Log::warning('Stripe event booking session failed.', ['booking_id' => $booking->id, 'error' => $response->json('error.message')]);
                $booking->delete();

                return null;
            }

            $booking->forceFill(['stripe_session_id' => $response->json('id')])->save();

            return $response->json('url');
        } catch (Throwable $e) {
            Log::warning('Stripe Checkout unavailable for event booking.', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
            $booking->delete();

            return null;
        }
    }

    public function thanksUrl(EventBooking $booking): string
    {
        return route('calendrier.thanks', ['booking' => $booking->id, 'token' => $booking->access_token, 'locale' => $booking->locale]);
    }

    public function retrieve(string $sessionId): ?array
    {
        $response = Http::withToken(config('services.stripe.secret'))
            ->timeout(12)
            ->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($sessionId));

        return $response->successful() ? $response->json() : null;
    }

    /** Applies a verified Checkout Session to its booking. Idempotent. */
    public function sync(array $session, string $event): void
    {
        $booking = EventBooking::query()->find(data_get($session, 'metadata.event_booking_id'));
        $sessionId = (string) ($session['id'] ?? '');

        if (! $booking
            || ($session['mode'] ?? null) !== 'payment'
            || strtolower((string) ($session['currency'] ?? '')) !== 'eur'
            || (int) ($session['amount_total'] ?? -1) !== $booking->amount_cents
            || ! Str::startsWith($sessionId, 'cs_')
            || $booking->stripe_session_id !== $sessionId
            || $booking->status === 'paid') {
            return;
        }

        $paid = ($session['payment_status'] ?? null) === 'paid'
            && in_array($event, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true);

        if (! $paid) {
            if (in_array($event, ['checkout.session.async_payment_failed', 'checkout.session.expired'], true)) {
                $booking->forceFill(['status' => $event === 'checkout.session.expired' ? 'expired' : 'failed'])->save();
            }

            return;
        }

        $updated = EventBooking::query()->whereKey($booking->id)->where('status', '!=', 'paid')->update([
            'status' => 'paid',
            'stripe_payment_intent_id' => $session['payment_intent'] ?? null,
            'paid_at' => now(),
            'updated_at' => now(),
        ]);

        if ($updated === 1) {
            $this->sendConfirmation($booking->fresh('event'));
        }
    }

    /** Sends the confirmation (with the Telegram link when the date already has one). */
    public function sendConfirmation(EventBooking $booking): void
    {
        $hasLink = filled($booking->event->telegram_url);

        try {
            Mail::to($booking->email)->locale($booking->locale)->send(new EventBookingMail($booking, $hasLink));
            $booking->forceFill([
                'confirmation_sent_at' => now(),
                'telegram_sent_at' => $hasLink ? now() : null,
            ])->save();
        } catch (Throwable $e) {
            Log::warning('Event booking email failed.', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
        }
    }

    /** Later e-mail with the Telegram link for bookings paid before the link existed. */
    public function sendPendingTelegramLinks(): int
    {
        $sent = 0;

        EventBooking::query()
            ->with('event')
            ->where('status', 'paid')
            ->whereNull('telegram_sent_at')
            ->whereHas('event', fn ($q) => $q->whereNotNull('telegram_url')->where('telegram_url', '!=', ''))
            ->each(function (EventBooking $booking) use (&$sent): void {
                try {
                    Mail::to($booking->email)->locale($booking->locale)->send(new EventBookingMail($booking, true));
                    $booking->forceFill(['telegram_sent_at' => now()])->save();
                    $sent++;
                } catch (Throwable $e) {
                    Log::warning('Telegram link email failed.', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
                }
            });

        return $sent;
    }
}
