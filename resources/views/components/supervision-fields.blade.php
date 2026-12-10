{{--
    Champs de validation superviseur : identifiant (ou badge scanné « SV:… ») + code PIN.
    Le PIN est masqué et facultatif dès qu'un badge est saisi ; Entrée passe de l'identifiant au PIN.
--}}
@props(['autofocus' => false])
@php
    $badge = str_starts_with((string) old('username'), 'SV:');
    $errorsFor = $errors->get('username') + $errors->get('pin');
@endphp
<div class="space-y-4" data-supervision-fields>
    <div>
        <label for="sv-username" class="form-label">{{ __('Identifiant ou badge superviseur') }} <span class="text-red-500">*</span></label>
        <input id="sv-username" name="username" value="{{ $badge ? '' : old('username') }}" required maxlength="255"
               autocomplete="off" spellcheck="false" class="form-input" @if ($autofocus) autofocus @endif
               aria-describedby="sv-username-help" @if ($errorsFor) aria-invalid="true" aria-errormessage="sv-error" @endif>
        <p id="sv-username-help" class="form-help">{{ __('Saisissez votre identifiant, ou scannez votre badge : le code PIN n\'est alors pas demandé.') }}</p>
    </div>
    <div data-supervision-pin>
        <label for="sv-pin" class="form-label">{{ __('Code PIN') }} <span class="text-red-500">*</span></label>
        <input id="sv-pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,12}" required minlength="4" maxlength="12"
               autocomplete="off" class="form-input" @if ($errorsFor) aria-invalid="true" aria-errormessage="sv-error" @endif>
    </div>
    @if ($errorsFor)
        <div id="sv-error" role="alert">
            @foreach ($errorsFor as $message)
                <p class="form-error">{{ $message }}</p>
            @endforeach
        </div>
    @endif
</div>
@once
    <script>
        document.querySelectorAll('[data-supervision-fields]').forEach((root) => {
            const id = root.querySelector('[name="username"]');
            const block = root.querySelector('[data-supervision-pin]');
            const pin = block.querySelector('input');
            const sync = () => {
                const badge = id.value.trim().startsWith('SV:');
                block.hidden = badge;
                pin.required = pin.disabled = badge;
            };
            id.addEventListener('input', sync);
            id.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !id.value.trim().startsWith('SV:')) { e.preventDefault(); pin.focus(); }
            });
            sync();
        });
    </script>
@endonce
