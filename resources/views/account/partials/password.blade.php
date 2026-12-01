@php($resetting = $resetting ?? false)
<form method="POST" action="{{ route($resetting ? 'password.update' : 'account.password') }}" x-data="{
    visible: false, generating: false, generated: false, failed: false,
    async makePassword(form) {
        if (this.generating) return;
        this.generating = true;
        this.failed = false;
        this.generated = false;
        try {
            const response = await fetch(form.dataset.generatorUrl, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': form.elements.namedItem('_token').value
                }
            });
            if (!response.ok) throw new Error('Password generation HTTP ' + response.status);
            if (!(response.headers.get('content-type') || '').includes('application/json')) throw new Error('Unexpected password generation response');
            const { password } = await response.json();
            if (typeof password !== 'string' || password.length < 12) throw new Error('Invalid password');
            for (const field of [form.elements.namedItem('password'), form.elements.namedItem('password_confirmation')]) {
                field.value = password;
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            }
            this.visible = false;
            this.generated = true;
        } catch (error) {
            console.warn('Password generation failed:', error.message);
            this.failed = true;
        } finally {
            this.generating = false;
        }
    },
    prepareSubmit(form) {
        this.visible = false;
        form.elements.namedItem('password').type = 'password';
        form.elements.namedItem('password_confirmation').type = 'password';
    }
}" data-generator-url="{{ route('account.password.generate', [], false) }}" @submit="prepareSubmit($event.currentTarget)" class="space-y-4">
    @csrf
    @if ($resetting)
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="password-email" class="mb-2 block text-sm font-medium">{{ __('E-mail') }}</label>
            <input id="password-email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="username" autocapitalize="none" spellcheck="false" required class="w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-base outline-none focus:border-bmlk-brand">
        </div>
    @else
        <input type="email" name="email" id="password-email" value="{{ auth()->user()->email }}" autocomplete="username" hidden>
        @if (auth()->user()->password)
            <div>
                <label for="current-password" class="mb-2 block text-sm font-medium">{{ __('Mot de passe actuel') }}</label>
                <input id="current-password" name="current_password" type="password" autocomplete="current-password" required class="w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-base outline-none focus:border-bmlk-brand">
            </div>
        @endif
    @endif
    <p class="text-sm leading-6 text-zinc-500">{{ __('Créez votre mot de passe pour retrouver votre compte sur tous vos appareils. Votre navigateur peut le sauvegarder.') }}</p>
    <button type="button" @click="makePassword($event.currentTarget.form)" :disabled="generating" :aria-busy="generating" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-bmlk-soft px-4 py-3 text-sm font-medium text-bmlk-brand disabled:opacity-50">
        <x-lucide-shuffle class="h-4 w-4" aria-hidden="true" />{{ __('Générer un mot de passe') }}
    </button>
    <p x-cloak x-show="generated" role="status" class="text-sm text-emerald-700">{{ __('Votre mot de passe sécurisé est prêt. Enregistrez-le, puis acceptez la sauvegarde proposée par votre navigateur.') }}</p>
    <p x-cloak x-show="failed" role="alert" class="text-sm text-red-600">{{ __('Le service est momentanément indisponible. Veuillez réessayer plus tard.') }}</p>
    <div>
        <label for="new-password" class="mb-2 block text-sm font-medium">{{ __('Mot de passe (12 caractères minimum)') }}</label>
        <div class="relative">
            <input x-ref="password" id="new-password" name="password" type="password" :type="visible ? 'text' : 'password'" @input="generated = false" autocomplete="new-password" passwordrules="minlength: 12;" minlength="12" required autocapitalize="none" spellcheck="false" class="w-full rounded-xl border border-zinc-200 bg-white py-3 pl-4 pr-12 text-base outline-none focus:border-bmlk-brand">
            <button type="button" @click="visible = !visible" :aria-pressed="visible" aria-label="{{ __('Afficher / masquer') }}" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-zinc-500">
                <x-lucide-eye class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
    </div>
    <div>
        <label for="confirm-password" class="mb-2 block text-sm font-medium">{{ __('Confirmer le mot de passe') }}</label>
        <input x-ref="confirm" id="confirm-password" name="password_confirmation" type="password" :type="visible ? 'text' : 'password'" @input="generated = false" autocomplete="new-password" minlength="12" required autocapitalize="none" spellcheck="false" class="w-full rounded-xl border border-zinc-200 bg-white px-4 py-3 text-base outline-none focus:border-bmlk-brand">
    </div>
    @if ($errors->any())<p role="alert" class="text-sm text-red-600">{{ $errors->first() }}</p>@endif
    <button type="submit" :disabled="generating" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-bmlk-brand px-6 py-3 text-sm font-medium text-white hover:opacity-90 disabled:opacity-50">
        <x-lucide-lock-keyhole class="h-4 w-4" aria-hidden="true" />{{ __('Enregistrer mon mot de passe') }}
    </button>
</form>
