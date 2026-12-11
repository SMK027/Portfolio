{{--
    « Valider sur mobile » : identifiant seul, approbation sur le téléphone du superviseur.
    $route : préfixe des routes (POST $route, GET $route.status, GET $route.resume, DELETE $route.cancel).
--}}
@props(['scope', 'route'])
@php
    $mobile = \App\Services\Supervision::mobilePending(request(), $scope);
    $denied = session(\App\Services\Supervision::MOBILE_ERROR);
    $errorsFor = $errors->getBag('mobile')->get('username');
@endphp
@if (\App\Services\Supervision::mobileEnabled())
    <div {{ $attributes->merge(['class' => 'space-y-3 border-t border-slate-100 pt-4']) }}>
        @if ($mobile)
            <div data-supervision-wait="{{ route($route.'.status') }}" class="space-y-3">
                <p role="status" aria-live="polite" class="text-sm text-slate-700" data-supervision-wait-message>
                    {{ __('Demande envoyée sur le mobile du superviseur :identifier. En attente de sa réponse…', ['identifier' => $mobile['identifier']]) }}
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route($route.'.resume') }}" class="btn-secondary btn-sm">{{ __('Actualiser') }}</a>
                    <form method="POST" action="{{ route($route.'.cancel') }}">
                        @csrf @method('DELETE')
                        <button class="btn-ghost btn-sm">{{ __('Annuler la demande') }}</button>
                    </form>
                </div>
            </div>
            @once
                <script>
                    document.querySelectorAll('[data-supervision-wait]').forEach((root) => {
                        const message = root.querySelector('[data-supervision-wait-message]');
                        const poll = async () => {
                            try {
                                const response = await fetch(root.dataset.supervisionWait, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                                const data = await response.json();
                                if (data.state === 'pending') return setTimeout(poll, 2000);
                                if (data.message) message.textContent = data.message;
                                location.href = data.url;
                            } catch (e) {
                                setTimeout(poll, 4000);
                            }
                        };
                        setTimeout(poll, 2000);
                    });
                </script>
            @endonce
        @else
            <form method="POST" action="{{ route($route) }}" class="space-y-3">
                @csrf
                <p class="text-sm text-slate-600">{{ __('Ou validez sur le mobile du superviseur, par empreinte ou visage : saisissez seulement son identifiant.') }}</p>
                @if ($denied)
                    <p role="alert" class="form-error">{{ $denied }}</p>
                @endif
                <div>
                    <label for="sv-mobile-{{ $scope }}" class="form-label">{{ __('Identifiant superviseur') }}</label>
                    <input id="sv-mobile-{{ $scope }}" name="username" value="{{ $errorsFor ? old('username') : '' }}" required maxlength="32" autocomplete="off" class="form-input"
                           @if ($errorsFor) aria-invalid="true" aria-errormessage="sv-mobile-error-{{ $scope }}" @endif>
                    @if ($errorsFor)
                        <div id="sv-mobile-error-{{ $scope }}" role="alert">
                            @foreach ($errorsFor as $message)<p class="form-error">{{ $message }}</p>@endforeach
                        </div>
                    @endif
                </div>
                <button type="submit" class="btn-secondary w-full justify-center">{{ __('Valider sur mobile') }}</button>
            </form>
        @endif
    </div>
@endif
