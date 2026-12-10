<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventBooking;
use App\Services\EventBookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CalendarBookingTest extends TestCase
{
    use RefreshDatabase;

    private function event(array $overrides = []): Event
    {
        return Event::query()->create($overrides + [
            'active' => true,
            'name' => ['fr' => 'Wax Manicure 2.0 — Live'],
            'type' => 'training',
            'starts_at' => now()->addMonth(),
            'country' => 'France',
            'city' => 'Paris',
            'price' => 700,
            'seats' => 3,
            'deposit_enabled' => true,
        ]);
    }

    public function test_calendar_lists_dated_events_with_both_buttons(): void
    {
        $event = $this->event();
        $this->event(['name' => ['fr' => 'Sans date'], 'starts_at' => null]);

        $this->get(route('events'))
            ->assertOk()
            ->assertSee('Wax Manicure 2.0')
            ->assertDontSee('Sans date')
            ->assertSee('Payer 100 %')
            ->assertSee(route('calendrier.book', ['event' => $event->id, 'kind' => 'deposit']), false);
    }

    public function test_deposit_is_30_percent(): void
    {
        $this->assertSame(21000, $this->event()->depositCents());
    }

    public function test_paid_booking_sends_telegram_link_later_when_added(): void
    {
        Mail::fake();
        $event = $this->event();
        $booking = EventBooking::query()->create([
            'event_id' => $event->id, 'name' => 'Anna', 'email' => 'a@example.com', 'kind' => 'full',
            'amount_cents' => 70000, 'total_cents' => 70000, 'status' => 'paid', 'locale' => 'fr',
            'access_token' => 'x', 'paid_at' => now(),
        ]);

        $service = app(EventBookingService::class);
        $this->assertSame(0, $service->sendPendingTelegramLinks());

        $event->update(['telegram_url' => 'https://t.me/+abc']);
        $this->assertSame(1, $service->sendPendingTelegramLinks());
        $this->assertNotNull($booking->fresh()->telegram_sent_at);
        $this->assertSame(0, $service->sendPendingTelegramLinks());
    }

    public function test_pay_creates_pending_booking_and_redirects_to_stripe(): void
    {
        config(['services.stripe.secret' => 'sk_test_x']);
        Http::fake(['api.stripe.com/*' => Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1'])]);
        $event = $this->event();

        $this->post(route('calendrier.pay', ['event' => $event->id]), [
            'kind' => 'deposit', 'name' => 'Anna', 'email' => 'a@example.com',
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

        $booking = EventBooking::query()->firstOrFail();
        $this->assertSame(21000, $booking->amount_cents);
        $this->assertSame(70000, $booking->total_cents);
        $this->assertSame('pending', $booking->status);
    }

    public function test_full_date_cannot_be_booked(): void
    {
        $event = $this->event(['seats' => 1]);
        EventBooking::query()->create([
            'event_id' => $event->id, 'name' => 'B', 'email' => 'b@example.com', 'kind' => 'full',
            'amount_cents' => 70000, 'total_cents' => 70000, 'status' => 'paid', 'locale' => 'fr', 'access_token' => 'y',
        ]);

        $this->post(route('calendrier.pay', ['event' => $event->id]), ['kind' => 'full', 'name' => 'A', 'email' => 'a@example.com'])
            ->assertSessionHas('error');
    }
}
