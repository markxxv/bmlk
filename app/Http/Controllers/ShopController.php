<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Country;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\GelBox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use JsonException;

class ShopController extends Controller
{
    public function index(): View
    {
        $categories = $this->categories();
        $products = $this->products()->paginate(24);

        $metaTitle = __('Boutique professionnelle | BLACK MILK');
        $metaDescription = __('Découvrez les produits professionnels BLACK MILK pour la manucure : gels, bases, tops, soins, outils, accessoires et coffrets.');
        $canonical = $products->currentPage() === 1
            ? route('shop.index')
            : $products->url($products->currentPage());

        return view('shop.index', [
            'categories' => $categories,
            'products' => $products,
            'currentCategory' => null,
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonical' => $canonical,
        ]);
    }

    public function category(string $slug): View|RedirectResponse
    {
        $locale = $this->locale();

        $category = Category::query()
            ->whereRaw("slug->>? = ?", [$locale, $slug])
            ->first();

        if (! $category) {
            $category = Category::query()
                ->whereRaw("slug->>'fr' = ?", [$slug])
                ->firstOrFail();

            $localizedSlug = $category->getTranslation('slug', $locale, false)
                ?: $category->getTranslation('slug', 'fr', false);

            if ($localizedSlug && $localizedSlug !== $slug) {
                return redirect()->route('shop.category', ['slug' => $localizedSlug], 301);
            }
        }

        \App\Support\LocaleUrls::slugs($category->getTranslations('slug'));

        $categories = $this->categories();

        $products = $this->products()
            ->where('category_id', $category->id)
            ->paginate(24);

        $name = $category->getTranslation('name', $locale, false)
            ?: $category->getTranslation('name', 'fr', false);

        $description = $category->getTranslation('description', $locale, false)
            ?: $category->getTranslation('description', 'fr', false);

        $metaTitle = $category->getTranslation('meta_title', $locale, false)
            ?: "{$name} | BLACK MILK";

        $metaDescription = $category->getTranslation('meta_description', $locale, false)
            ?: Str::limit(
                trim(preg_replace('/\s+/', ' ', strip_tags((string) $description))),
                160,
                ''
            );

        if ($metaDescription === '') {
            $metaDescription = __('Découvrez la collection :category de BLACK MILK.', [
                'category' => $name,
            ]);
        }

        $localizedSlug = $category->getTranslation('slug', $locale, false)
            ?: $category->getTranslation('slug', 'fr', false);

        $canonical = $products->currentPage() === 1
            ? route('shop.category', ['slug' => $localizedSlug])
            : $products->url($products->currentPage());

        return view('shop.index', [
            'categories' => $categories,
            'products' => $products,
            'currentCategory' => $category,
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonical' => $canonical,
        ]);
    }

    public function product(string $slug): View|RedirectResponse
    {
        $locale = $this->locale();

        $product = Product::query()
            ->where('active', true)
            ->with(['category', 'media'])
            ->whereRaw("slug->>? = ?", [$locale, $slug])
            ->first();

        if (! $product) {
            $product = Product::query()
                ->where('active', true)
                ->with(['category', 'media'])
                ->whereRaw("slug->>'fr' = ?", [$slug])
                ->firstOrFail();

            $localizedSlug = $product->getTranslation('slug', $locale, false)
                ?: $product->getTranslation('slug', 'fr', false);

            if ($localizedSlug && $localizedSlug !== $slug) {
                return redirect()->route('shop.product', ['slug' => $localizedSlug], 301);
            }
        }

        \App\Support\LocaleUrls::slugs($product->getTranslations('slug'));

        $name = $product->getTranslation('name', $locale, false)
            ?: $product->getTranslation('name', 'fr', false);

        $description = $product->getTranslation('description', $locale, false)
            ?: $product->getTranslation('description', 'fr', false);

        $categoryName = $product->category?->getTranslation('name', $locale, false)
            ?: $product->category?->getTranslation('name', 'fr', false);

        $categoryDescription = $product->category?->getTranslation('description', $locale, false)
            ?: $product->category?->getTranslation('description', 'fr', false);

        $metaTitle = $product->getTranslation('meta_title', $locale, false)
            ?: "{$name} – {$categoryName} | BLACK MILK";

        $metaDescription = $product->getTranslation('meta_description', $locale, false)
            ?: $description;

        if (blank($metaDescription) && $categoryDescription) {
            $metaDescription = __(':product fait partie de la collection :category. :description', [
                'product' => $name,
                'category' => $categoryName,
                'description' => $categoryDescription,
            ]);
        }

        if (blank($metaDescription)) {
            $metaDescription = __('Découvrez :product de BLACK MILK, produit professionnel pour la manucure.', [
                'product' => $name,
            ]);
        }

        $metaDescription = Str::limit(
            trim(preg_replace('/\s+/', ' ', strip_tags((string) $metaDescription))),
            160,
            ''
        );

        $localizedSlug = $product->getTranslation('slug', $locale, false)
            ?: $product->getTranslation('slug', 'fr', false);

        $canonical = route('shop.product', ['slug' => $localizedSlug]);

        $recommended = Product::query()
            ->where('active', true)
            ->whereKeyNot($product->id)
            ->with(['category', 'media'])
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id])
            ->orderByDesc('featured')
            ->orderByDesc('is_new')
            ->orderBy('id')
            ->limit(4)
            ->get();

        return view('shop.product', [
            'product' => $product,
            'boxGels' => $product->requires_gel_selection
                ? GelBox::eligible()->whereKeyNot($product->id)->with('media')->get()
                    ->map(fn (Product $gel): array => GelBox::snapshot($gel, $locale))
                    ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values()->all()
                : [],
            'recommended' => $recommended,
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'canonical' => $canonical,
            'ogImage' => $product->storefrontImageUrl('detail'),
        ]);
    }

    public function cartAvailability(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_ids' => ['present', 'array', 'max:100'],
            'product_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'cart_items' => ['sometimes', 'array', 'max:100'],
            'cart_items.*' => ['required', 'array'],
            'cart_items.*.product_id' => ['required', 'integer', 'min:1'],
            'cart_items.*.quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'cart_items.*.options' => ['sometimes', 'array'],
            'cart_items.*.box_gels' => ['sometimes', 'array', 'max:'.GelBox::MAX_SIZE],
        ]);

        $availableIds = Product::query()
            ->where('active', true)
            ->where('available', true)
            ->whereIn('id', $validated['product_ids'])
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values();

        // Per-line reasons let the cart show exactly what disappeared instead of failing as a whole.
        $unavailable = [];
        foreach ($validated['cart_items'] ?? [] as $index => $item) {
            if (! $availableIds->contains((int) $item['product_id'])) {
                $unavailable[$index] = 'product_off';
            }
        }

        $cartItems = collect($validated['cart_items'] ?? [])
            ->filter(fn (array $item, int $index): bool => ! isset($unavailable[$index]));

        $invalidBoxIndexes = [];
        try {
            $normalized = $this->normalizeItems($cartItems->all());
        } catch (ValidationException) {
            // One stale line (removed option, missing price, changed box) must not block the others.
            $normalized = collect();
            foreach ($cartItems as $index => $item) {
                try {
                    $normalized->put($index, $this->normalizeItems([$item])->first());
                } catch (ValidationException $lineException) {
                    if (isset($lineException->errors()['box_gels'])) {
                        $invalidBoxIndexes[] = $index;
                    } else {
                        $unavailable[$index] = 'option_gone';
                    }
                }
            }
        }
        $prices = $normalized->map(fn (array $item): float => $item['unit_price'])->all();

        return response()->json([
            'available_ids' => $availableIds,
            'cart_prices' => (object) $prices,
            'invalid_box_indexes' => $invalidBoxIndexes,
            'unavailable' => collect($unavailable)->map(fn (string $reason, int $index): array => ['index' => $index, 'reason' => $reason])->values()->all(),
            'box_gels' => (object) $normalized->filter(fn (array $item): bool => isset($item['box_gels']))->map(fn (array $item): array => $item['box_gels'])->all(),
            'box_message' => __('La composition de votre coffret a changé. Sélectionnez à nouveau vos gels.'),
            'prices_message' => __('Les variantes et les prix du panier ont été actualisés. Vérifiez votre sélection.'),
            'removed_message' => __('Ces articles ne sont plus disponibles et ont été retirés du panier :'),
        ])->header('Cache-Control', 'no-store');
    }

    public function checkout(): View
    {
        return view('shop.checkout', [
            'metaTitle' => __('Commande | BLACK MILK'),
            'metaDescription' => __('Finalisez votre commande BLACK MILK.'),
            'canonical' => route('checkout'),
            'countries' => Country::available()->ordered()->get(['code', 'name']),
            'billingCountries' => Country::query()->ordered()->get(['code', 'name']),
        ]);
    }

    public function processOrder(Request $request): JsonResponse
    {
        $isBusiness = $request->input('billing_type') === 'business';
        $separateBillingAddress = $isBusiness && ! $request->boolean('billing_same_as_shipping', true);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'country' => ['required', 'string', 'size:2'],
            'zip' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:1000'],
            'message' => ['nullable', 'string', 'max:2000'],
            'billing_type' => ['sometimes', Rule::in(['individual', 'business'])],
            'billing_same_as_shipping' => ['sometimes', 'boolean'],
            'billing_company' => [Rule::excludeIf(! $isBusiness), 'required', 'string', 'max:255'],
            'billing_vat' => [Rule::excludeIf(! $isBusiness), 'required', 'string', 'min:4', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9 .-]*$/'],
            'billing_address' => [Rule::excludeIf(! $separateBillingAddress), 'required', 'string', 'max:1000'],
            'billing_zip' => [Rule::excludeIf(! $separateBillingAddress), 'required', 'string', 'max:30'],
            'billing_city' => [Rule::excludeIf(! $separateBillingAddress), 'required', 'string', 'max:120'],
            'billing_country_code' => [Rule::excludeIf(! $separateBillingAddress), 'required', 'string', 'size:2', Rule::exists('countries', 'code')],
            'privacy' => ['accepted'],
            'cart_items' => ['required', 'string'],
            'confirm_cart_prices' => ['sometimes', 'boolean'],
            'promo_code' => ['nullable', 'string', 'max:128'],
            'shipping_option' => ['required', 'string', 'max:190'],
            'shipping_contract_id' => ['required', 'integer', 'min:1'],
            'shipping_quoted_price' => ['required', 'numeric', 'min:0'],
            'service_point_id' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $cartItems = json_decode(
                $validated['cart_items'],
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'cart_items' => __('Le panier est invalide.'),
            ]);
        }

        if (! is_array($cartItems) || $cartItems === []) {
            throw ValidationException::withMessages([
                'cart_items' => __('Votre panier est vide.'),
            ]);
        }

        $items = $this->normalizeItems($cartItems);

        // If a promotion changes after the last quote, ask the customer to review the new total.
        foreach ($items as $index => $item) {
            if (($validated['confirm_cart_prices'] ?? false) && isset($cartItems[$index]['unit_price']) && is_numeric($cartItems[$index]['unit_price'])
                && (int) round((float) $cartItems[$index]['unit_price'] * 100) !== (int) round($item['unit_price'] * 100)) {
                throw ValidationException::withMessages([
                    'cart_items' => __('Les variantes et les prix du panier ont été actualisés. Vérifiez votre sélection.'),
                ]);
            }
        }

        $subtotal = round(
            $items->sum(fn (array $item): float => (float) $item['line_total']),
            2,
        );

        // The promo code is resolved before the shipping quote: free delivery depends on
        // the goods total after every discount, not on the original cart total.
        $promoCode = $this->normalizePromoCode((string) ($validated['promo_code'] ?? ''));
        $influencer = $this->findInfluencerByPromoCode($promoCode);

        if ($promoCode !== '' && ! $influencer) {
            throw ValidationException::withMessages(['promo_code' => __('Code promotionnel invalide.')]);
        }

        ['items' => $items, 'discount' => $discountAmount] = $this->applyPromo($items, $influencer);

        // Recalculate with the actual parcel and Sendcloud tariff; never trust a quoted price from JS.
        $shipping = app(SendcloudController::class);
        $countryCode = strtoupper($validated['country']);
        $quote = $shipping->options(
            $items, $countryCode, $validated['zip'], $validated['city'],
            round($subtotal - $discountAmount, 2),
        );
        $delivery = $quote['zone'];
        $selected = collect($quote['options'])->first(fn (array $option): bool =>
            $option['code'] === $validated['shipping_option']
                && $option['contract_id'] === (int) $validated['shipping_contract_id']
        );
        if (! $selected) {
            throw ValidationException::withMessages([
                'shipping_option' => __('Le mode de livraison n’est plus disponible. Actualisez les tarifs.'),
            ]);
        }
        if ((int) round($selected['price'] * 100) !== (int) round((float) $validated['shipping_quoted_price'] * 100)) {
            throw ValidationException::withMessages([
                'shipping_option' => __('Le tarif a changé. Actualisez les tarifs avant de payer.'),
            ]);
        }
        $point = null;
        if ($selected['requires_point']) {
            if (empty($validated['service_point_id'])) {
                throw ValidationException::withMessages([
                    'service_point_id' => __('Choisissez un point relais.'),
                ]);
            }
            $point = $shipping->pointDetails(
                (int) $validated['service_point_id'], $countryCode, $selected['carrier_code'],
            );
        }
        $deliveryCost = $selected['price'];

        $totalAmount = round($subtotal - $discountAmount + $deliveryCost, 2);

        // Private browser-only proof for finishing registration after returning
        // from Stripe. The public order URL token must never authenticate a user.
        $activationToken = Str::random(64);

        // Billing information is an order snapshot, not a mutable account preference.
        // Never trust posted billing-address fields when the copy checkbox is checked.
        $billingCountryCode = $isBusiness
            ? ($separateBillingAddress ? Str::upper($validated['billing_country_code']) : $countryCode)
            : null;
        $billingCountryName = $billingCountryCode
            ? Country::query()->where('code', $billingCountryCode)->value('name')
            : null;

        $order = Order::query()->create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'] ?? null,
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'country' => Country::available()->where('code', $countryCode)->value('name'),
            'delivery_code' => $delivery->code,
            'shipping_country_code' => $countryCode,
            'shipping_option_code' => $selected['code'],
            'shipping_contract_id' => $selected['contract_id'],
            'shipping_option_name' => $selected['carrier'].' — '.$selected['name'],
            'sendcloud_rate' => $selected['actual_price'],
            'shipping_parcel' => $quote['parcel'],
            'service_point_id' => $point['id'] ?? null,
            'service_point_name' => $point['name'] ?? null,
            'service_point_address' => $point['address'] ?? null,
            'zip' => $validated['zip'] ?? null,
            'city' => $validated['city'],
            'address' => $validated['address'],
            'billing_type' => $isBusiness ? 'business' : 'individual',
            'billing_same_as_shipping' => ! $separateBillingAddress,
            'billing_company' => $isBusiness ? trim($validated['billing_company']) : null,
            'billing_vat' => $isBusiness ? preg_replace('/\s+/', '', Str::upper(trim($validated['billing_vat']))) : null,
            'billing_address' => $isBusiness
                ? ($separateBillingAddress ? $validated['billing_address'] : $validated['address']) : null,
            'billing_zip' => $isBusiness
                ? ($separateBillingAddress ? $validated['billing_zip'] : $validated['zip']) : null,
            'billing_city' => $isBusiness
                ? ($separateBillingAddress ? $validated['billing_city'] : $validated['city']) : null,
            'billing_country_code' => $billingCountryCode,
            'billing_country' => $billingCountryName,
            'message' => $validated['message'] ?? null,
            'items' => $items->values()->all(),
            'subtotal' => $subtotal,
            'delivery_cost' => $deliveryCost,
            'total_amount' => $totalAmount,
            'promo_code' => $influencer?->influencer_code,
            'discount_amount' => $discountAmount,
            'status' => 'pending',
            'locale' => $this->locale(),
            'ratings_enabled' => true,
            'invoice_email_enabled' => true,
            'user_id' => $request->user() && Str::lower($request->user()->email) === Str::lower($validated['email'])
                ? $request->user()->id : null,
            'payment_status' => 'unpaid',
            'access_token' => Str::random(48),
            'onboarding_token_hash' => hash('sha256', $activationToken),
        ]);

        // Also authorize this browser to access its order if the query string is lost.
        $request->session()->put("bmlk_orders.{$order->id}", $order->access_token);
        $request->session()->put("bmlk_auto_login.{$order->id}", $order->access_token);

        $paymentUrl = app(StripeController::class)->checkoutUrl($order);

        if (! $paymentUrl) {
            // A failed first attempt is still an order: email it, and allow retry.
            // Never override an existing Stripe session or a confirmed payment.
            if (config('services.stripe.secret')) {
                Order::query()->whereKey($order->id)
                    ->where('payment_status', 'unpaid')
                    ->whereNull('stripe_session_id')
                    ->update([
                        'payment_status' => 'failed',
                        'payment_failed_at' => now(),
                    ]);
            }

            return response()->json([
                'success' => false,
                'message' => __('Le paiement est temporairement indisponible. Votre commande est enregistrée, veuillez réessayer.'),
                'retry_url' => route('order.pay', [
                    'orderNumber' => $order->order_number,
                    'token' => $order->access_token,
                ]),
                'order_number' => $order->order_number,
                'status_url' => route('order.status', ['orderNumber' => $order->order_number, 'token' => $order->access_token]),
                'onboarding_token' => $activationToken,
            ], 503);
        }

        return response()->json([
            'success' => true,
            'redirect' => $paymentUrl,
            'order_number' => $order->order_number,
            'status_url' => route('order.status', ['orderNumber' => $order->order_number, 'token' => $order->access_token]),
            'onboarding_token' => $activationToken,
        ]);
    }

    private const PROMO_WHITESPACE = [' ', "\t", "\r", "\n", "\v", "\f", "\u{00A0}", "\u{202F}"];

    public function normalizePromoCode(string $code): string
    {
        return Str::upper(str_replace(self::PROMO_WHITESPACE, '', $code));
    }

    /**
     * Apply a partner promo code to already normalized cart items.
     *
     * Single source of truth for the discount: the shipping quote, the order total and
     * the free-delivery threshold must all use the same amount.
     *
     * @return array{items: Collection, discount: float}
     */
    public function applyPromo(Collection $items, ?User $influencer): array
    {
        if (! $influencer) {
            return ['items' => $items, 'discount' => 0.0];
        }

        $percent = (float) $influencer->influencer_discount;
        $discountAmount = 0.0;

        $items = $items->map(function (array $item) use ($percent, &$discountAmount): array {
            $originalCents = (int) round($item['unit_price'] * 100);
            $discountedCents = (int) round($originalCents * (100 - $percent) / 100);
            $item['discounted_unit_price'] = $discountedCents / 100;
            $discountAmount += ($originalCents - $discountedCents) * $item['quantity'] / 100;
            return $item;
        });

        return ['items' => $items, 'discount' => round($discountAmount, 2)];
    }

    public function findInfluencerByPromoCode(string $code): ?User
    {
        if (! preg_match('/\A[A-Z0-9_-]{4,32}\z/', $code)) {
            return null;
        }

        // Normalize the stored value too; REPLACE is portable across our databases.
        $expression = 'influencer_code';
        foreach (self::PROMO_WHITESPACE as $space) {
            $expression = "REPLACE({$expression}, ?, '')";
        }

        $matches = User::query()
            ->where('is_influencer', true)
            ->whereRaw("UPPER({$expression}) = ?", [...self::PROMO_WHITESPACE, $code])
            ->get()
            ->filter(fn (User $user): bool => $this->normalizePromoCode($user->influencer_code) === $code);

        // Do not attribute a discount to an arbitrary partner if legacy codes collide.
        return $matches->count() === 1 ? $matches->first() : null;
    }

    public function promo(string $code): JsonResponse
    {
        $influencer = $this->findInfluencerByPromoCode($this->normalizePromoCode($code));

        if (! $influencer) {
            return response()->json(['message' => __('Code promotionnel invalide.')], 404);
        }

        return response()->json(['code' => $influencer->influencer_code, 'percent' => (float) $influencer->influencer_discount]);
    }

    public function recoveryForm(Request $request, ?string $orderNumber = null): View
    {
        return view('shop.recover-order', [
            'orderNumber' => $orderNumber ?: (string) $request->query('order', ''),
            'metaTitle' => __('Reprendre une commande | BLACK MILK'),
        ]);
    }

    public function recoverOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'regex:/^BM-[0-9]{8}-[0-9]{6}$/'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $order = Order::query()->where('order_number', $data['order_number'])->first();

        if (! $order || ! $order->access_token || (
            filled($order->email) && ! hash_equals(
                Str::lower(trim($order->email)),
                Str::lower(trim($data['email'] ?? '')),
            )
        )) {
            throw ValidationException::withMessages([
                'order_number' => __('Commande introuvable ou informations incorrectes.'),
            ]);
        }

        $request->session()->put("bmlk_orders.{$order->id}", $order->access_token);

        return redirect()->route('order.status', [
            'orderNumber' => $order->order_number,
            'token' => $order->access_token,
        ]);
    }

    public function orderStatus(Request $request, string $orderNumber): View|RedirectResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->first();

        $token = (string) $request->query('token', '');
        $sessionToken = $order
            ? (string) $request->session()->get("bmlk_orders.{$order->id}", '')
            : '';

        $authorized = $order && $order->access_token && (
            hash_equals($order->access_token, $token) ||
            hash_equals($order->access_token, $sessionToken)
        );

        if (! $authorized && $order && $order->access_token && blank($order->email)) {
            // Older orders without an email can be resumed using their order number.
            $request->session()->put("bmlk_orders.{$order->id}", $order->access_token);
            $authorized = true;
        }

        if (! $authorized) {
            return $this->recoveryForm($request, $orderNumber);
        }

        if ($order->payment_status === 'paid') {
            return redirect()->route('account.checkout', [
                'orderNumber' => $order->order_number,
                'token' => $order->access_token,
            ]);
        }

        return view('shop.order-status', [
            'order' => $order,
            'metaTitle' => __('Commande :number | BLACK MILK', [
                'number' => $order->order_number,
            ]),
        ]);
    }

    public function normalizeItems(array $cartItems): Collection
    {
        $items = collect($cartItems);

        $productIds = $items
            ->pluck('product_id')
            ->filter()
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        $products = Product::query()
            ->where('active', true)
            ->where('available', true)
            ->whereIn('id', $productIds)
            ->with('media')
            ->get()
            ->keyBy('id');

        return $items->map(function (mixed $cartItem) use ($products): array {
            if (! is_array($cartItem)) {
                throw ValidationException::withMessages([
                    'cart_items' => __('Le panier contient une ligne invalide.'),
                ]);
            }

            $productId = (int) ($cartItem['product_id'] ?? 0);
            $product = $products->get($productId);

            if (! $product) {
                throw ValidationException::withMessages([
                    'cart_items' => __('Un produit du panier n’est plus disponible.'),
                ]);
            }

            $quantity = (int) ($cartItem['quantity'] ?? 1);

            if ($quantity < 1 || $quantity > 99) {
                throw ValidationException::withMessages([
                    'cart_items' => __('La quantité du produit est invalide.'),
                ]);
            }

            $boxGels = GelBox::normalize($product, $cartItem['box_gels'] ?? [], $this->locale());

            $selectedOptions = collect($cartItem['options'] ?? [])
                ->filter(fn (mixed $option): bool => is_array($option))
                ->keyBy(fn (array $option): string => (string) ($option['id'] ?? ''));

            $normalizedOptions = [];
            $unitPrice = $product->price !== null
                ? (float) $product->price
                : null;

            foreach ($product->options ?? [] as $option) {
                if (! is_array($option)) {
                    continue;
                }

                $optionId = (string) data_get($option, 'id');

                if ($optionId === '') {
                    continue;
                }

                $values = collect(data_get($option, 'values', []))
                    ->filter(fn (mixed $value): bool => is_array($value) || filled($value))
                    ->values();

                // Legacy products may contain empty option placeholders. The product page
                // doesn't display these, so they must not block shipping or checkout.
                if ($values->isEmpty()) {
                    continue;
                }

                $selected = $selectedOptions->get($optionId);

                if (! is_array($selected)) {
                    // Old cart entries may have been saved before options were introduced
                    // or their IDs changed. Preserve a matching old selection when unique.
                    $matches = $values->filter(function (mixed $value) use ($selectedOptions): bool {
                        return $selectedOptions->contains(function (mixed $old) use ($value): bool {
                            if (! is_array($old)) {
                                return false;
                            }

                            if (is_array($value)) {
                                return data_get($old, 'quantity') !== null
                                    && data_get($value, 'quantity') !== null
                                    && (int) data_get($old, 'quantity') === (int) data_get($value, 'quantity');
                            }

                            return data_get($old, 'value') !== null
                                && (string) data_get($old, 'value') === (string) $value;
                        });
                    });

                    // The product page also selects its first choice by default.
                    // The authoritative price will be read from the selected DB choice.
                    $choice = $matches->count() === 1 ? $matches->first() : $values->first();
                    $selected = is_array($choice)
                        ? ['quantity' => data_get($choice, 'quantity')]
                        : ['value' => (string) $choice];
                }
                $label = data_get($option, 'label.'.strtoupper(app()->getLocale()))
                    ?: data_get($option, 'label.FR')
                    ?: $optionId;

                $objectValues = $values->filter(fn (mixed $value): bool => is_array($value));

                if ($objectValues->isNotEmpty()) {
                    $selectedQuantity = data_get($selected, 'quantity');

                    $matched = $objectValues->first(
                        fn (array $value): bool =>
                            (int) data_get($value, 'quantity') === (int) $selectedQuantity
                    );

                    // A previously selected quantity may have been removed from the catalog.
                    // Use the same first choice displayed by the product page, then let the
                    // shipping quote update the stored cart and show the correction notice.
                    if (! is_array($matched)) {
                        $matched = $objectValues->first();
                    }

                    $optionPrice = data_get($matched, 'price.amount');

                    if ($optionPrice !== null) {
                        $unitPrice = (float) $optionPrice;
                    }

                    $normalizedOptions[] = [
                        'id' => $optionId,
                        'label' => $label,
                        'value' => null,
                        'quantity' => (int) data_get($matched, 'quantity'),
                        'display' => data_get($matched, 'quantity').' ×',
                        'key' => 'quantity:'.(data_get($matched, 'quantity') ?? 'none').':'.(data_get($matched, 'price.amount') ?? 'none'),
                        'price' => $optionPrice !== null ? (float) $optionPrice : null,
                    ];

                    continue;
                }

                $selectedValue = (string) data_get($selected, 'value', '');

                $matched = $values->first(
                    fn (mixed $value): bool =>
                        ! is_array($value) && (string) $value === $selectedValue
                );

                if ($matched === null) {
                    $matched = $values->first(fn (mixed $value): bool => ! is_array($value));
                }

                if ($matched === null) {
                    throw ValidationException::withMessages([
                        'cart_items' => __('Les options du produit ne sont plus disponibles.'),
                    ]);
                }

                $normalizedOptions[] = [
                    'id' => $optionId,
                    'label' => $label,
                    'value' => (string) $matched,
                    'quantity' => null,
                    'display' => (string) $matched,
                    'key' => 'value:'.(string) $matched,
                    'price' => null,
                ];
            }

            if ($unitPrice === null) {
                throw ValidationException::withMessages([
                    'cart_items' => __('Le prix d’un produit est indisponible.'),
                ]);
            }

            $locale = $this->locale();
            $name = $product->getTranslation('name', $locale, false)
                ?: $product->getTranslation('name', 'fr', false);

            $slug = $product->getTranslation('slug', $locale, false)
                ?: $product->getTranslation('slug', 'fr', false);

            $unitPrice = $product->priceAfterDiscount($unitPrice);

            return [
                'product_id' => $product->id,
                'name' => $name,
                'url' => $slug
                    ? route('shop.product', ['slug' => $slug])
                    : route('shop.index'),
                'image' => $product->storefrontImageUrl('thumb'),
                'options' => $normalizedOptions,
                ...($boxGels !== [] ? ['box_gels' => $boxGels] : []),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => round($unitPrice * $quantity, 2),
            ];
        });
    }

    private function categories(): Collection
    {
        return Category::query()
            ->whereNotNull('slug')
            ->whereHas('products', fn ($query) => $query->where('active', true))
            ->withCount([
                'products as active_products_count' => fn ($query) => $query->where('active', true),
            ])
            ->orderBy('id')
            ->get();
    }

    private function products()
    {
        return Product::query()
            ->where('active', true)
            ->with('media')
            ->orderByDesc('featured')
            ->orderByDesc('is_new')
            ->orderBy('id');
    }

    private function locale(): string
    {
        $locale = app()->getLocale();

        return in_array($locale, config('app.supported_locales', ['fr']), true) ? $locale : 'fr';
    }
}
