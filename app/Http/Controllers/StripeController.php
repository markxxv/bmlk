<?php

namespace App\Http\Controllers;

use App\Support\OrderLocale;
use App\Jobs\GenerateOrderInvoice;
use App\Models\Order;
use App\Models\OrderTelegramNotification;
use App\Models\User;
use App\Services\OrderRefundService;
use App\Services\ProductStockService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class StripeController extends Controller
{
    // All Stripe API, checkout, retry and webhook logic stays in this controller.
    public function checkoutUrl(Order $order): ?string
    {
        if ($order->payment_status === 'paid') {
            return $this->thanksUrl($order);
        }

        if (! config('services.stripe.secret')) {
            Log::warning('Stripe secret key is not configured.');
            return null;
        }

        try {
            if ($order->stripe_session_id) {
                $session = $this->retrieve($order->stripe_session_id);
                if (! $session) {
                    return null; // Avoid another charge while Stripe cannot be reached.
                }

                if (($session['status'] ?? null) === 'complete'
                    && ($session['payment_status'] ?? null) === 'paid') {
                    $this->sync($session, 'checkout.session.completed');
                    $order->refresh();
                }

                if ($order->payment_status === 'paid') {
                    return $this->thanksUrl($order);
                }

                // A recorded failed payment must start a fresh attempt, even
                // if Stripe still reports the old session as open.
                if (($session['status'] ?? null) === 'open' && $order->payment_status !== 'failed') {
                    return $session['url'] ?? null;
                }

                if (($session['status'] ?? null) === 'complete'
                    && $order->payment_status !== 'failed') {
                    return null; // An asynchronous payment is still being processed.
                }

                // A completed checkout with confirmed failed payment needs a new session.
            }

            $order->increment('payment_attempts');

            $items = collect($order->items)->map(function (array $item): array {
                $options = collect($item['options'] ?? [])->pluck('display')->filter()->implode(', ');
                return [
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => (int) round((float) ($item['discounted_unit_price'] ?? $item['unit_price']) * 100),
                        'product_data' => ['name' => Str::limit($item['name'].($options ? ' — '.$options : ''), 150)],
                    ],
                    'quantity' => (int) $item['quantity'],
                ];
            })->values()->all();

            if ((float) $order->delivery_cost > 0) {
                $items[] = [
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => (int) round((float) $order->delivery_cost * 100),
                        'product_data' => ['name' => __('Livraison')],
                    ],
                    'quantity' => 1,
                ];
            }

            $params = [
                'mode' => 'payment',
                'locale' => \App\Support\OrderLocale::for($order),
                'client_reference_id' => (string) $order->id,
                'metadata' => ['order_id' => (string) $order->id, 'order_number' => $order->order_number],
                'payment_intent_data' => ['metadata' => ['order_number' => $order->order_number]],
                'line_items' => $items,
                'success_url' => $this->thanksUrl($order).'&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $this->statusUrl($order).'&cancelled=1',
            ];
            if ($order->email) {
                $params['customer_email'] = $order->email;
            }

            $response = Http::asForm()
                ->withToken(config('services.stripe.secret'))
                ->withHeaders(['Idempotency-Key' => "bmlk-order-{$order->id}-attempt-{$order->payment_attempts}"])
                ->timeout(15)
                ->post('https://api.stripe.com/v1/checkout/sessions', $params);

            if (! $response->successful() || ! $response->json('id') || ! $response->json('url')) {
                Log::warning('Stripe session creation failed.', [
                    'order_id' => $order->id,
                    'http_status' => $response->status(),
                    'error' => $response->json('error.message'),
                ]);
                return null;
            }

            $changed = Order::query()
                ->whereKey($order->id)
                ->where('payment_status', '!=', 'paid')
                ->update([
                    'stripe_session_id' => $response->json('id'),
                    'payment_status' => 'unpaid',
                    'updated_at' => now(),
                ]);

            return $changed ? $response->json('url') : $this->thanksUrl($order);
        } catch (Throwable $e) {
            Log::warning('Stripe Checkout unavailable.', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            return null;
        }
    }

    public function retry(Request $request, string $orderNumber): RedirectResponse|JsonResponse
    {
        $order = $this->authorizedOrder($request, $orderNumber);
        $url = $this->checkoutUrl($order);

        if ($request->expectsJson()) {
            return $url
                ? response()->json(['redirect' => $url])
                : response()->json([
                    'message' => __('Stripe ne répond pas pour le moment. Veuillez réessayer.'),
                ], 503);
        }

        return $url
            ? redirect()->away($url)
            : redirect()->to($this->statusUrl($order).'&retry_failed=1');
    }

    public function thanks(Request $request, string $orderNumber): View|RedirectResponse
    {
        $order = $this->authorizedOrder($request, $orderNumber);

        // A browser redirect may precede Stripe's webhook.
        if ($order->payment_status !== 'paid' && $order->stripe_session_id
            && $request->query('session_id') === $order->stripe_session_id) {
            try {
                if ($session = $this->retrieve($order->stripe_session_id)) {
                    $this->sync($session, 'checkout.session.completed');
                    $order->refresh();
                }
            } catch (Throwable $e) {
                Log::warning('Stripe return verification failed.', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            }
        }

        if ($order->payment_status !== 'paid') {
            return redirect()->to($this->statusUrl($order));
        }

        // Only the browser which started THIS checkout may receive a new
        // passwordless customer's account session. A forwarded payment link
        // or an order recovered by email never grants account access.
        $this->createCustomerForPaidOrder($order);
        $order->refresh();
        $user = $order->user;
        $onboardingToken = (string) $request->session()->pull("bmlk_auto_login.{$order->id}", '');

        if ($user && (int) $user->onboarding_order_id === $order->id
            && $onboardingToken !== '' && hash_equals($order->access_token, $onboardingToken)) {
            Auth::login($user);
            $request->session()->regenerate();
            $order->forceFill(['onboarding_token_hash' => null])->save();

            if (! $user->hasVerifiedEmail()) {
                try {
                    $user->sendEmailVerificationNotification();
                } catch (Throwable $e) {
                    Log::warning('Verification email failed.', ['user_id' => $user->id, 'error' => $e->getMessage()]);
                }
            }
        }

        // Always display the confirmation page. It offers the account link and
        // redirects after five seconds, rather than skipping the thank-you screen.
        $accountReady = Auth::check() && Auth::id() === $order->user_id;

        return view('shop.thanks', [
            'order' => $order,
            'accountReady' => $accountReady,
            'accountUrl' => $accountReady
                ? route('account.index')
                : route('account.checkout', [
                    'orderNumber' => $order->order_number,
                    'token' => $order->access_token,
                ]),
            'metaTitle' => __('Merci pour votre commande | BLACK MILK'),
        ]);
    }

    public function webhook(Request $request): Response
    {
        $secret = config('services.stripe.webhook_secret');
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', (string) $request->header('Stripe-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signatures[] = $value;
            }
        }

        if (! $secret || ! $timestamp || ! ctype_digit($timestamp)
            || abs(time() - (int) $timestamp) > 300 || ! $signatures) {
            return response('Invalid signature', 400);
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        if (! collect($signatures)->contains(fn ($v): bool => is_string($v) && hash_equals($expected, $v))) {
            return response('Invalid signature', 400);
        }

        $event = json_decode($request->getContent(), true);

        if (! is_array($event)) {
            return response('Invalid event', 400);
        }

        $type = $event['type'] ?? null;
        if (in_array($type, ['refund.created', 'refund.updated', 'refund.failed'], true)
            && is_array(data_get($event, 'data.object'))) {
            app(OrderRefundService::class)->syncWebhook(data_get($event, 'data.object'));
        }
        if (in_array($type, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
            'checkout.session.async_payment_failed',
            'checkout.session.expired',
        ], true) && is_array(data_get($event, 'data.object'))) {
            $object = data_get($event, 'data.object');
            if (data_get($object, 'metadata.event_booking_id')) {
                app(\App\Services\EventBookingService::class)->sync($object, $type);
            } elseif (data_get($object, 'metadata.course_purchase_id')) {
                app(\App\Services\CoursePurchaseService::class)->sync($object, $type);
            } else {
                $this->sync($object, $type);
            }
        }

        return response('OK', 200);
    }

    private function sync(array $session, string $event): void
    {
        $order = Order::query()->find(data_get($session, 'metadata.order_id'));
        $sessionId = (string) ($session['id'] ?? '');

        if (! $order
            || $order->order_number !== data_get($session, 'metadata.order_number')
            || ($session['mode'] ?? null) !== 'payment'
            || strtolower((string) ($session['currency'] ?? '')) !== 'eur'
            || (int) ($session['amount_total'] ?? -1) !== (int) round((float) $order->total_amount * 100)
            || ! Str::startsWith($sessionId, 'cs_')) {
            return;
        }

        $paid = ($session['payment_status'] ?? null) === 'paid'
            && in_array($event, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true);

        // Stale failure webhooks must not overwrite newer attempts.
        if (! $paid && $order->stripe_session_id !== $sessionId) {
            return;
        }

        if ($order->payment_status === 'paid') {
            return; // Idempotent for repeated and out-of-order webhooks.
        }

        // Checkout may collect an email even when the order form did not.
        $stripeEmail = data_get($session, 'customer_details.email');
        if (blank($order->email) && is_string($stripeEmail)
            && filter_var($stripeEmail, FILTER_VALIDATE_EMAIL)) {
            $order->forceFill(['email' => $stripeEmail])->save();
        }

        if ($paid) {
            $changed = \Illuminate\Support\Facades\DB::transaction(function () use ($order, $sessionId, $session): int {
                $updated = Order::query()->whereKey($order->id)->where('payment_status', '!=', 'paid')->update([
                    'payment_status' => 'paid',
                    'stripe_session_id' => $sessionId,
                    'stripe_payment_intent_id' => $session['payment_intent'] ?? null,
                    'paid_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($updated === 1) {
                    // Only the winning paid transition consumes stock. Keep it in
                    // the same transaction so duplicate confirmations cannot deduct twice.
                    app(ProductStockService::class)->decrementForItems($order->items);

                    // Register once at verified payment. An immediate attempt
                    // follows; cron retries failures and sends daily reminders.
                    OrderTelegramNotification::query()->firstOrCreate(['order_id' => $order->id]);
                }

                return $updated;
            }, 3);
            if ($changed) {
                $this->createCustomerForPaidOrder($order->fresh());
                // Build the private PDF after payment, independent of delivery status.
                // A queue outage must never affect Stripe payment confirmation.
                try {
                    GenerateOrderInvoice::dispatch($order->id);
                } catch (Throwable $e) {
                    Log::error('Could not queue order invoice.', ['order_id' => $order->id, 'error' => $e->getMessage()]);
                }
                // Immediately notify staff after the response has been sent.
                // Failure leaves the DB entry unsent for the hourly retry.
                $paidOrderId = $order->id;
                app()->terminating(static function () use ($paidOrderId): void {
                    try {
                        Artisan::call('orders:telegram-notifications', ['--order' => $paidOrderId]);
                    } catch (Throwable $e) {
                        Log::error('Immediate Telegram order notification failed.', [
                            'order_id' => $paidOrderId,
                            'error' => str_replace(
                                (string) config('services.telegram.bot_token'),
                                '[REDACTED]',
                                $e->getMessage(),
                            ),
                        ]);
                    }
                });

                // Sendcloud upsert remains separate and does not buy a label.
                app()->terminating(static function () use ($paidOrderId): void {
                    app(SendcloudController::class)->syncPaidOrder(Order::findOrFail($paidOrderId));
                });
            }
        } elseif ($event === 'checkout.session.completed') {
            Order::query()->whereKey($order->id)->whereNotIn('payment_status', ['paid', 'failed'])
                ->update(['payment_status' => 'processing', 'updated_at' => now()]);
        } elseif (in_array($event, ['checkout.session.async_payment_failed', 'checkout.session.expired'], true)) {
            Order::query()->whereKey($order->id)
                ->whereNotIn('payment_status', ['paid', 'failed'])
                ->update([
                    'payment_status' => 'failed',
                    'payment_failed_at' => now(),
                    'updated_at' => now(),
                ]);
        }
    }

    private function createCustomerForPaidOrder(Order $order): void
    {
        if ($order->user_id || blank($order->email)) {
            return;
        }

        $email = Str::lower(trim($order->email));
        // Existing accounts are NEVER claimed by an anonymous purchase.
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => trim($order->first_name.' '.$order->last_name),
                    'password' => null,
                    'onboarding_order_id' => $order->id,
                ],
            );
        }

        if ($user->onboarding_order_id === $order->id) {
            $order->forceFill(['user_id' => $user->id])->save();
        }
    }

    private function retrieve(string $sessionId): ?array
    {
        $response = Http::withToken(config('services.stripe.secret'))
            ->timeout(12)
            ->get('https://api.stripe.com/v1/checkout/sessions/'.rawurlencode($sessionId));

        return $response->successful() ? $response->json() : null;
    }

    private function authorizedOrder(Request $request, string $number): Order
    {
        $order = Order::query()->where('order_number', $number)->firstOrFail();
        abort_unless($order->access_token && hash_equals($order->access_token, (string) $request->query('token', '')), 404);
        return $order;
    }

    private function statusUrl(Order $order): string
    {
        return route('order.status', ['orderNumber' => $order->order_number, 'token' => $order->access_token, 'locale' => OrderLocale::for($order)]);
    }

    private function thanksUrl(Order $order): string
    {
        return route('order.thanks', ['orderNumber' => $order->order_number, 'token' => $order->access_token, 'locale' => OrderLocale::for($order)]);
    }
}
