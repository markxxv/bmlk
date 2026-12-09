# BLACK MILK — Project Context

## Current status

This repository is the current BLACK MILK Laravel application deployed from the new VPS.

The repository was rebuilt from the VPS working project and pushed to:

`markxxv/bmlk`

The product catalog has already been imported into the production database, including categories, products and available product media.

The original client/demo materials and extracted catalog source are kept separately under:

```text
design_prototype/
```

Do not treat files inside `design_prototype/` as the application itself.

## Stack

- Laravel 13
- PHP 8.3+
- PostgreSQL
- Filament v5
- Spatie Laravel Media Library v11
- Spatie Laravel Translatable v6
- `mallardduck/blade-lucide-icons`
- Vite

## Interface language policy

- The Filament admin panel (`/admin`) and the Warehouse PWA (`/warehouse`) must use **English only**, including labels, buttons, status names, confirmation dialogs, validation errors, and accessibility text.
- Keep `APP_LOCALE=fr` and `APP_FALLBACK_LOCALE=fr` for the public shop, customer account, checkout, notifications and other customer-facing pages.
- Filament enforces English through `AdminPanelProvider::panel()->bootUsing(fn () => app()->setLocale('en'))`. Do not change the global application locale to translate Filament.
- Warehouse enforces English only for warehouse routes through `WarehouseSession`; use English source strings in its Blade templates and controllers. Do not change shared `Order::customerStatusLabel()` or customer-facing status messages.
- Any new admin or warehouse features and documentation must follow this language split.

## Core application structure

```text
app/
├── Console/Commands/ImportCatalog.php
├── Filament/Resources/
│   ├── Categories/
│   └── Products/
└── Models/
    ├── Category.php
    └── Product.php

database/migrations/
├── 2026_09_18_000001_create_categories_table.php
├── 2026_09_18_000002_create_products_table.php
└── 2026_09_22_185746_create_media_table.php
```

## Model conventions

Never use `$fillable`.

All project models use:

```php
protected $guarded = ['id'];
```

Database IDs are normal Laravel numeric auto-incrementing IDs.

Do not introduce string IDs or UUIDs unless explicitly requested.

## Product

`App\Models\Product`

Uses:

- `HasTranslations`
- `InteractsWithMedia`
- `SoftDeletes`

Translatable JSONB fields:

- `name`
- `slug`
- `tag`
- `description`
- `details`
- `contents`
- `meta_title`
- `meta_description`

Other catalog fields include:

- `category_id`
- `active`
- `featured`
- `is_new`
- `sku`
- `claims`
- `size`
- `measurements`
- `options`
- `price`
- `price_min`
- `price_max`
- `compare_at_price`

Currency is EUR at project level. Do not add a per-product currency field unless requirements change.

### Product slugs

Product `slug` is a Spatie Translatable JSONB field.

Slug values must be globally unique for each locale.

PostgreSQL currently enforces uniqueness for:

- `fr`
- `en`
- `ro`

Do not weaken slug uniqueness to category-scoped uniqueness.

## Category

`App\Models\Category`

Uses:

- `HasTranslations`
- `SoftDeletes`

Categories use standard numeric auto-incrementing IDs.

Current translatable fields include:

- `name`
- `slug`
- `description`
- `use`
- `price_label`
- `meta_title`
- `meta_description`

Hierarchy is handled with nullable `parent_id`.

Category slugs are globally unique per locale and back the public SEO routes:

```text
/shop
/shop/category/{slug}
/shop/product/{slug}
```

Do not implement category filtering with a category query-string parameter. Category selection must resolve to its own canonical URL.

Product pages use server-rendered semantic HTML, canonical URLs, Product/Offer JSON-LD, BreadcrumbList JSON-LD and Open Graph product metadata.

Catalog discovery endpoint:

```text
/sitemap.xml
```

The sitemap includes category URLs, active product URLs and product images.

## Representative

`App\Models\Representative`

Uses:

- `HasTranslations`

Fields:

- `active`
- `sort`
- `name`
- `country`
- `tag`
- `city`
- `cta`
- `url`
- `instagram`

Translatable JSONB fields:

- `country`
- `tag`
- `city`
- `cta`

Seed data is stored in:

```text
database/seeders/RepresentativeSeeder.php
```

The seeder is idempotent and can be safely re-run.

## Media

Product images must always use Spatie Laravel Media Library.

Do not add a custom ProductImage model/table.

Collection:

```text
images
```

Current conversion:

```text
thumb — 400×400 WebP, quality 82
```

The Filament product table intentionally displays only the first image.

## Catalog import

Importer:

```text
app/Console/Commands/ImportCatalog.php
```

Command:

```bash
php artisan catalog:import
```

Default import paths:

```text
storage/app/import/catalog/products.json
storage/app/import/catalog/images/
```

Expected image subdirectories currently include:

```text
sw/
pots/
basetop/
basetop2/
bottles/
brand/
tools/
boxes/
```

The importer:

- validates category references;
- rejects duplicate source slugs;
- imports categories first;
- maps source category keys to numeric DB IDs;
- imports products;
- imports translations;
- imports price ranges and structured product data;
- imports images into Spatie Media Library;
- clears/rebuilds a product media collection during re-import;
- reports missing image files;
- shows progress bars for categories and products.

Operational status: the catalog has already been imported into the database.

## Filament v5 conventions

Admin panel:

```text
/admin
```

Shop resources:

- Product
- Category

Navigation group:

```text
Shop
```

Icons use Blade Lucide names:

```php
'lucide-package'
'lucide-folder'
'lucide-euro'
```

Do not use Tabler icon enums for this project.

### Required form layout

For Filament v5 Resource forms, use the established full-width 2/3 + 1/3 layout.

The root grid must always end with `->columnSpanFull()`:

```php
Grid::make([
    'default' => 1,
    'xl' => 3,
    '2xl' => 3,
])
    ->schema([
        Grid::make(1)
            ->schema([
                // Main content
            ])
            ->columnSpan([
                'default' => 1,
                'xl' => 2,
                '2xl' => 2,
            ]),

        Grid::make(1)
            ->schema([
                // Sidebar
            ])
            ->columnSpan([
                'default' => 1,
                'xl' => 1,
                '2xl' => 1,
            ]),
    ])
    ->columnSpanFull();
```

This is a project convention. Do not omit the final `columnSpanFull()`.

## Translations

Current catalog locales:

```text
fr
en
ro
```

Spatie Translatable fields are stored as PostgreSQL JSONB objects, for example:

```json
{
  "fr": "Produit",
  "en": "Product",
  "ro": "Produs"
}
```

## Filament customer impersonation

- Filament **Shop → Customers** includes an admin-only `Login as user` action to inspect real customer account and order screens for design/QA.
- Only an authenticated current `is_admin` actor may invoke the server-side start action; the target must not be another admin or Warehouse staff account.
- Customer preview uses a server-side session marker, regenerates session IDs when switching identities, and offers a persistent **Return to admin** POST action in the shared storefront layout.
- **Mandatory preview parity:** The sole purpose of Login as user / Read-only preview is to inspect exactly what the real customer sees. Every existing and new customer-facing account section, purchased entitlement, order, course, private learning-material/chat link, invoice, rating UI, and other information or control must be visible under the same ownership, payment, verification and locale conditions as a normal customer session. Never hide content or redirect a legitimate read-only account page just because preview is active. Always use the real customer views and data, not a separate approximation.
- Every new safe customer account GET/HEAD route must be added to the explicit allowlist in `ReadOnlyCustomerPreview` in the same change; review controller side effects and make read-only equivalents where necessary. Add regression tests proving preview renders the same owned data as normal login, excludes other customers' data and unpaid entitlements, and rejects corresponding mutations. Do not mark an account feature complete without checking preview compatibility.
- Preview is strictly read-only: middleware blocks unsafe HTTP methods except returning and explicitly approved non-persistent helpers (currently unsaved password generation), and uses a narrow allowlist for safe GET routes. Never permit checkout payments, verification, account edits, uploads, logout or Filament access while previewing. Do not remove the allowlist or weaken authorization to achieve visual parity.
- The customer account index may display unclaimed orders belonging to the verified customer email during preview but **must never claim or change order ownership**.
- Preserve start/stop audit logs and the original administrator password hash check. Never use query-string or signed GET routes to swap identities.

## Sendcloud tracking timeline

- Always use Sendcloud API v3 GET /parcels/tracking/{tracking_number} for historic tracking events, not v2. No bulk history endpoint for multiple tracking numbers is documented.
- Tracking response parsing must handle documented top-level events, nested data/parcel envelopes and legitimate no-carrier-event responses. Reject unknown 200 payloads with diagnostic field names only; never log raw shipping/customer API responses.
- Store actual events in order_tracking_events with stable deduplication; cache last phase and sync time on orders. Do not fabricate missing carrier scans or dates.
- Customer account list and detail share the French account.partials.tracking accordion and the existing Motion FAQ height animation. Warehouse and Filament remain English.
- Account views read only local records. Signed Sendcloud webhook updates and the scheduled hourly shipping:sync-tracking command keep them current.
- Backfill with php artisan shipping:sync-tracking --all, showing progress and pacing API requests. Always run database migrations first.
- A genuine delivered phase may complete an order. Never regress completed, archived or cancelled fulfillment.

## Warehouse order visibility

- The Warehouse PWA defaults to **To prepare** (`/warehouse?state=pending`), including entry, login and links back from order details. Missing or invalid filters redirect to this queue. **All** orders remain available only through the explicit `state=all` filter, matching Filament's order coverage. Default ordering is newest-first. Preserve direct order links from Telegram when logging in.
- Mobile filters distinguish fulfillment state from payment state, and show independent badges on each card. The bottom counter reflects only paid, refundable-balance orders still awaiting preparation.
- Staff may inspect an unpaid or failed order, but all fulfillment actions, Sendcloud label purchases and Stripe refund controls are unavailable until payment is confirmed.
- Fully refunded orders remain in All orders and the Refunds filter for audit, but are excluded from actionable preparation queues.
- Public customer-facing status messages remain French. Warehouse UI stays English-only.

## Warehouse refunds

- Warehouse staff can refund a paid order using Stripe PaymentIntent: select multiple product rows with their own quantity steppers (one refund for the combined discounted Checkout prices), or refund the entire remaining balance including shipping.
- Only English UI for refund flows. Mobile-first bottom sheet with **visible per-product selection checkboxes and per-row quantity steppers**, one sticky combined total, an itemized review and a separate explicit irreversible-payment confirmation. Do not hide selection inside a context menu or use one global quantity control.
- Never accept browser-provided refund amounts. Calculate cents on the server, enforce refundable quantities, lock the order during reservation, and reuse each attempt's persistent Stripe idempotency key.
- Keep a refund audit trail in `order_refunds`, with JSON `items` selection snapshot for each multi-product refund, retaining legacy single-item fields. Reserve quantities per order line across both formats. Preserve pending and uncertain attempts against double refunds, and reconcile webhook changes. Do not modify the customer's shared French status labels.
- If the whole payment is refunded or reserved, including through several item refunds, block Warehouse fulfillment/label purchases and stop the pending-order reminders.
- Run migrations and compile Tailwind/Vite assets when changing the refund UI.

## Source catalog / prototype

The original extracted client data is retained at:

```text
design_prototype/products.json
```

Related prototype/demo files are also under `design_prototype/`.

This directory is reference/source material only.

## Repository / deployment

The current GitHub repository is:

```text
markxxv/bmlk
```

The new VPS authenticates to GitHub using a repository-specific writable Deploy Key.

The VPS project is now the canonical working copy that was pushed to `main`.

A server deployment/update pipeline has not yet been finalized and is the next infrastructure task.

## Frontend design rules

These rules are mandatory for all public Blade / Tailwind UI work:

- Use Tailwind CSS v4 as natively as possible.
- Prefer built-in Tailwind utilities over arbitrary values whenever a native utility exists.
- Use built-in shadow classes such as `shadow-sm`, `shadow-md`, etc. Do not create custom arbitrary box shadows unless there is no reasonable native equivalent and it is explicitly requested.
- Use Tailwind's native typography scale such as `text-xs`, `text-sm`, `text-base`, `text-xl`, `text-2xl`, etc. Do not use arbitrary font sizes like `text-[11px]` when a native size is suitable.
- Prefer solid Tailwind palette colors over opacity-based color syntax. For example, prefer `text-zinc-200` instead of `text-black/20`, and `border-zinc-200` instead of `border-black/10`.
- Prefer native Tailwind color families such as `zinc`, `stone`, `neutral`, `white`, `black`, plus the project's intentional brand colors when they are required.
- Keep arbitrary values rare and deliberate. Use them only for genuinely project-specific values that Tailwind does not represent cleanly.
- Wrap every user-facing UI string in Blade's translation helper, including navigation labels, buttons, headings, helper text, accessibility labels and screen-reader text: `{{ __('...') }}`. Do not hard-code visible UI copy directly in Blade.

## Working rules

- Keep implementation minimal and project-specific.
- Do not invent generic ecommerce fields that are not required by the real catalog.
- Never use `$fillable`; use `protected $guarded = ['id'];`.
- Use numeric auto-increment IDs.
- Use Spatie Media Library for images.
- Use Spatie Translatable JSONB for translated fields.
- Keep product slugs globally unique per locale.
- Use Lucide icons in Filament.
- Preserve the established Filament v5 full-width layout.
- Treat `design_prototype/` as source/reference material, not runtime application code.


## Product JavaScript

Product-only frontend JavaScript lives in:

```text
resources/js/product.js
```

It is a separate Vite entry and must only be loaded from the product detail view with:

```blade
@vite('resources/js/product.js')
```

The product gallery uses `embla-carousel`. Do not import Embla into `resources/js/app.js`; pages other than product detail must not download the carousel bundle.


## Event

`App\Models\Event`

Fields:

- `active`
- `sort`
- `name`
- `url`
- `type`
- `description`
- `starts_at`
- `ends_at`
- `country`
- `city`
- `address`
- `price`
- `ticket_url`

Translatable JSONB fields:

- `name`
- `url`
- `description`

`type` is a stable non-translated code such as `training`, `workshop`, `international_tour`, or `event`; labels belong in translation files.

Prices are always EUR, so no currency column is stored.

Sales logic:

- `ticket_url = null` — BLACK MILK sells the ticket internally.
- `ticket_url != null` — ticket purchase goes to the external platform.

`url` is reserved for future event detail pages and is unique per locale.


## Events frontend

- `GET /events` → public events listing page.
- Main navigation links to `route('events')`.
- Home and events page use the same upcoming-events query and date relevance ordering.
- Event type filtering is client-side with Alpine.js and no transition animation.

## Post-delivery review email

- Historical/imported orders keep ratings_enabled=false by default. New checkout orders opt in; do not enable imported orders.
- Save delivered_at from the verified carrier event timestamp (Sendcloud v3 or signed webhook), never from updated_at except for a specifically approved one-off SQL backfill.
- orders:send-review-requests runs every 15 minutes during 10:00–19:00 Europe/Paris business hours, skipping weekends and French public holidays. It sends once after seven complete days, and only to paid, delivered, not-fully-refunded orders with unrated items and ratings_enabled=true.
- review_request_sent_at is claimed before SMTP. Failed send attempts release the claim. Mail links use random 32-byte tokens stored only as SHA-256 hashes; tokens expire after 30 days.
- /avis/{token} is a standalone Alpine-only page for reviewing one order without authentication. Never add marketing, analytics, GTM or cart scripts to resources/js/reviews.js. No order address, phone or email is exposed there.
- The opt-out link is signed and requires a CSRF-protected confirmation POST. Hashed email preferences live in review_email_opt_outs across orders.
- Deployment: php artisan migrate --force, npm run build, php artisan view:cache. Verify with php artisan test --filter=ReviewRequestsTest and php artisan test --filter=ProductRatingsTest.

## Homepage editor

- Filament **Homepage** (`/admin/homepage`) sits immediately below Dashboard and is administrator-only. It uses the Filament 5.11 JavaScript field renderer with React 19; its state is deferred until Publish changes.
- `site_settings.value` is a JSONB document with one `homepage` record: `theme`, `badge_enabled`, and `translations` keyed by every supported storefront locale. Each language includes hero copy, the campaign badge, and homepage SEO. `HomepageSettings` owns the complete field whitelist, bounds, default translations, and server-side validation. Preserve fixed CTA destinations, markup, and palette presets; never accept arbitrary HTML, class names, colours, or URLs from this editor.
- The preview loads the same `components/home-hero.blade.php` as the storefront, without animations, through an admin-only iframe. React synchronizes text and preset changes locally, including native plain-text inline inputs. The editor offers desktop and mobile previews. No request is required while typing.
- Benefit icons are shared across locales in the global `benefit_icons` object (three fixed keys); `HomepageBenefitIcons` validates names against the installed regular Lucide set. The admin-only paginated icon catalogue supports search, and icons are editable both from the sidebar and the preview. Legacy settings keep the existing default icons. Never store SVG markup in the homepage JSON.
- Keep the original Signature preset and the curated Black Friday, Porcelain and Blue Atelier schemes. All four share the existing mascot and packaging stripe. The campaign toggle controls both the large typographic discount and the round mascot medallion. Both use one global integer `badge_percent` (1–100) and the translated `badge` caption; `badge_note` is optional translated offer dates/text. Old JSON documents inherit a default discount without losing saved copy; no schema migration is needed.
- Deployment: `composer install --no-interaction`, `php artisan migrate --force`, `npm ci`, `npm run build`, `php artisan optimize:clear`. Verify `php artisan test --filter=HomepageSettingsTest` and `node --test tests/js/homepage-editor-state.test.js`.
