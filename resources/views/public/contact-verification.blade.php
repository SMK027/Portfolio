<x-public-layout :page="$page" :title="__('Vérification de votre adresse e-mail')">
    <div class="mx-auto max-w-xl px-4 py-12 sm:px-6">
        <div class="card p-6 sm:p-8">
            <x-flash class="mb-6" />

            <h1 class="font-display text-2xl font-semibold text-slate-900">{{ __('Vérifiez votre adresse e-mail') }}</h1>
            <p class="mt-3 text-sm text-slate-600">
                {{ __('Un code à 6 chiffres a été envoyé à') }} <strong class="text-slate-800">{{ $email }}</strong>.
                {{ __('Saisissez-le ci-dessous pour envoyer votre message. Il est valable :minutes minutes.', ['minutes' => $minutes]) }}
            </p>

            <form method="POST" action="{{ route('contact.verify') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="code" class="form-label">{{ __('Code de vérification') }}</label>
                    <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7"
                           required autofocus class="form-input mt-1 w-full text-center font-mono text-2xl tracking-[0.5em]" placeholder="000000">
                    @error('code')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary w-full justify-center py-3">
                    {{ __('Confirmer et envoyer le message') }} <x-icon name="arrow-right" class="h-4 w-4" />
                </button>
            </form>

            <div class="mt-6 border-t border-slate-100 pt-4 text-sm text-slate-600">
                @if ($blockedUntil)
                    <p class="text-amber-800">
                        {{ __('Limite de :max envois de code atteinte : nouvel envoi possible à partir du :date.', ['max' => \App\Models\ContactVerification::MAX_SENDS, 'date' => $blockedUntil->timezone(config('app.timezone'))->translatedFormat(__('j F Y à H:i'))]) }}
                    </p>
                @else
                    <form method="POST" action="{{ route('contact.resend') }}" class="flex flex-wrap items-center justify-between gap-2">
                        @csrf
                        <span>{{ __('Code non reçu ? Pensez à vérifier vos courriers indésirables.') }}</span>
                        <button type="submit" class="font-medium text-primary-600 hover:underline">
                            {{ trans_choice('Renvoyer un code (:count envoi restant)|Renvoyer un code (:count envois restants)', $remaining) }}
                        </button>
                    </form>
                @endif
                <a href="{{ route('contact.show') }}" class="mt-3 inline-block text-slate-500 hover:underline">{{ __('Revenir au formulaire') }}</a>
            </div>

            @if ($supervisable)
                <details class="mt-6 border-t border-slate-100 pt-4 text-sm" @if ($errors->has('username') || $errors->has('pin') || $errors->getBag('mobile')->any() || session(\App\Services\Supervision::MOBILE_ERROR) || \App\Services\Supervision::mobilePending(request(), 'contact')) open @endif>
                    <summary class="cursor-pointer text-slate-500 hover:text-slate-700">{{ __('Validation superviseur') }}</summary>
                    <form method="POST" action="{{ route('contact.supervise') }}" class="mt-4 space-y-4">
                        @csrf
                        <p class="text-xs text-slate-500">{{ __('Un superviseur habilité peut valider l\'envoi du message sans le code reçu par e-mail.') }}</p>
                        <x-supervision-fields />
                        <button type="submit" class="btn-secondary w-full justify-center">{{ __('Valider l\'envoi') }}</button>
                    </form>
                    <x-supervision-mobile scope="contact" route="contact.supervise.mobile" class="mt-4 space-y-3 border-t border-slate-100 pt-4" />
                </details>
            @endif
        </div>
    </div>
</x-public-layout>
