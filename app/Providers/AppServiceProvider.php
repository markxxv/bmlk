<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\Event;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use App\Observers\TranslatableSlugObserver;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Each customer action gets its own quota. Laravel's generic numeric
        // throttle shares a counter between different routes for the same user.
        RateLimiter::for('account-role-applications', fn (Request $request) =>
            Limit::perMinute(3)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
        );
        RateLimiter::for('account-influencer-code', fn (Request $request) =>
            Limit::perMinute(3)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
        );

        RateLimiter::for('warehouse-labels', fn (Request $request) =>
            Limit::perSecond(1)->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
                ->response(fn (Request $request, array $headers) =>
                    redirect()->route('warehouse.orders.show', $request->route('order') instanceof \App\Models\Order
                        ? $request->route('order')->order_number : $request->route('order'))
                        ->withErrors(['label' => 'Another label request was just submitted. Wait one second, then try again if the label has not already been created.'])
                        ->withHeaders($headers)
                )
        );

        RateLimiter::for('founder-photo-upload', fn (Request $request) =>
            Limit::perMinute(120)->by('founder-photo:'.($request->user()?->getAuthIdentifier() ?? $request->ip()))
        );

        // Public catalogue snapshot: isolated per-IP and site-wide budgets.
        RateLimiter::for('storefront-search', fn (Request $request) => [
            Limit::perMinute(30)->by('search-ip:'.$request->ip()),
            Limit::perMinute(600)->by('search-global'),
        ]);

        Blade::component('layouts.app', 'layout');

        // Localized routes are generated with a {locale} segment; the default
        // locale is served unprefixed, so strip its segment from the path.
        $defaultLocale = config('app.default_locale', config('app.locale'));
        URL::defaults(['locale' => $defaultLocale]);
        URL::formatPathUsing(function (string $path) use ($defaultLocale): string {
            $prefix = '/'.$defaultLocale;

            if ($path === $prefix) {
                return '/';
            }

            return str_starts_with($path, $prefix.'/') ? substr($path, strlen($prefix)) : $path;
        });

        // Use one default page size for every Filament resource table.
        Table::configureUsing(fn (Table $table): Table => $table
            ->defaultPaginationPageOption(50)
            ->paginationPageOptions([10, 25, 50, 100]));

        // Reuse the same branded Blade email design as the order receipts.
        // Laravel still owns its signed verification and reset-token logic.
        VerifyEmail::toMailUsing(function (object $notifiable, string $verificationUrl): MailMessage {
            return (new MailMessage)
                ->subject('BLACK MILK · '.__('Confirmez votre adresse e-mail'))
                ->view('emails.account-action', [
                    'title' => __('Confirmez votre adresse e-mail'),
                    'name' => $notifiable->name,
                    'bodyText' => __('Confirmez votre adresse e-mail pour sécuriser votre compte BLACK MILK et retrouver toutes vos commandes.'),
                    'actionLabel' => __('Confirmer mon adresse e-mail'),
                    'actionUrl' => $verificationUrl,
                    'expiry' => __('Ce lien est valable pendant :minutes minutes.', ['minutes' => config('auth.verification.expire', 60)]),
                    'disclaimer' => __('Si vous n’avez pas créé de compte, vous pouvez ignorer cet e-mail.'),
                ]);
        });

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $resetUrl = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

            return (new MailMessage)
                ->subject('BLACK MILK · '.__('Créez votre mot de passe'))
                ->view('emails.account-action', [
                    'title' => __('Votre mot de passe'),
                    'name' => $notifiable->name,
                    'bodyText' => __('Vous pouvez définir un nouveau mot de passe pour accéder à votre espace BLACK MILK et consulter vos commandes.'),
                    'actionLabel' => __('Créer mon mot de passe'),
                    'actionUrl' => $resetUrl,
                    'expiry' => __('Ce lien est valable pendant :minutes minutes.', ['minutes' => config('auth.passwords.users.expire', 60)]),
                    'disclaimer' => __('Si vous n’avez pas demandé ce lien, aucune action n’est nécessaire.'),
                ]);
        });

        View::composer('layouts.footer', function ($view) {
            $view->with('footerCategories', Category::query()
                ->whereKeyNot(7)
                ->whereHas('products', fn ($query) => $query->where('active', true))
                ->orderBy('id')
                ->limit(8)
                ->get(['id', 'name', 'slug']));

            $qualiopiPage = Page::query()->where('active', true)->find(5, ['id', 'slug']);

            $view->with('footerQualiopiSlug', $qualiopiPage?->getTranslation('slug', app()->getLocale(), false)
                ?: $qualiopiPage?->getTranslation('slug', 'fr', false));
        });

        Product::observe(TranslatableSlugObserver::class);
        Category::observe(TranslatableSlugObserver::class);
        Page::observe(TranslatableSlugObserver::class);
        Event::observe(TranslatableSlugObserver::class);
    }
}
