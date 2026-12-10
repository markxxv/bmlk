<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventBooking;
use App\Services\EventBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class EventBookingController extends Controller
{
    public function __construct(private EventBookingService $bookings) {}

    private function bookable(Event $event): Event
    {
        abort_unless($event->isBookable(), 404);

        return $event;
    }

    public function book(Request $request, Event $event): View
    {
        $this->bookable($event);

        $kind = $request->query('kind') === 'deposit' && $event->deposit_enabled ? 'deposit' : 'full';

        return view('calendrier-book', [
            'event' => $event,
            'kind' => old('kind', $kind),
            'metaTitle' => __('Réserver').' · '.($event->getTranslation('name', app()->getLocale(), false) ?: $event->getTranslation('name', 'fr', false)).' | BLACK MILK',
            'metaDescription' => __('Réservez votre place : acompte de 30 % ou paiement intégral, paiement sécurisé par Stripe.'),
            'canonical' => route('calendrier.book', ['event' => $event->id]),
        ]);
    }

    public function pay(Request $request, Event $event): RedirectResponse
    {
        $this->bookable($event);

        $data = $request->validate([
            'kind' => ['required', 'in:deposit,full'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:60'],
        ]);

        if ($data['kind'] === 'deposit' && ! $event->deposit_enabled) {
            $data['kind'] = 'full';
        }

        if ($event->isFull()) {
            return back()->withInput()->with('error', __('Cette date est complète.'));
        }

        $url = $this->bookings->checkoutUrl($event, $data['kind'], $data);

        return $url
            ? redirect()->away($url)
            : back()->withInput()->with('error', __('Stripe ne répond pas pour le moment. Veuillez réessayer.'));
    }

    public function thanks(Request $request, EventBooking $booking): View|RedirectResponse
    {
        abort_unless($booking->access_token
            && hash_equals($booking->access_token, (string) $request->query('token', '')), 404);

        if ($booking->status !== 'paid' && $booking->stripe_session_id
            && $request->query('session_id') === $booking->stripe_session_id) {
            try {
                if ($session = $this->bookings->retrieve($booking->stripe_session_id)) {
                    $this->bookings->sync($session, 'checkout.session.completed');
                    $booking->refresh();
                }
            } catch (Throwable $e) {
                Log::warning('Stripe event booking return verification failed.', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
            }
        }

        if ($booking->status !== 'paid') {
            return redirect()->route('events')->with('error', __('Le paiement n’a pas été finalisé.'));
        }

        return view('calendrier-thanks', [
            'booking' => $booking->load('event'),
            'metaTitle' => __('Votre place est réservée').' | BLACK MILK',
            'metaDescription' => '',
            'canonical' => null,
        ]);
    }
}
