<x-public-layout :page="$page" :title="$page->title">
    <x-page-header :page="$page" />

    <div class="mx-auto max-w-5xl space-y-8 px-4 py-12 sm:px-6">
        @unless ($open)
            <x-empty-state icon="lock" :message="__('La machine est actuellement fermée au public.').' '.($schedule ?? __('Revenez un peu plus tard !'))" />
        @else
            <div class="grid gap-6 md:grid-cols-2">
                <section class="card space-y-3 p-6">
                    <h2 class="font-display text-lg font-semibold text-slate-900">{{ __('Depuis votre terminal') }}</h2>
                    <div x-data="{ copied: false }" class="flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-3 font-mono text-sm text-emerald-300">
                        <span class="flex-1 break-all">{{ $sshCommand }}</span>
                        <button type="button" class="text-xs text-slate-400 hover:text-white" @click="navigator.clipboard.writeText(@js($sshCommand)); copied = true; setTimeout(() => copied = false, 2000)">
                            <span x-show="! copied">{{ __('Copier') }}</span><span x-show="copied" x-cloak>{{ __('Copié') }}</span>
                        </button>
                    </div>
                    @if ($guest)
                        <p class="text-sm text-slate-600">{{ __('Compte invité :') }} <span class="font-mono font-semibold">{{ $guest->username }}</span>, {{ __('mot de passe') }} <span class="font-mono font-semibold">{{ $guest->guestPassword() }}</span></p>
                    @else
                        <p class="text-sm text-slate-600">{{ __('Utilisez l\'identifiant et le mot de passe qui vous ont été transmis.') }}</p>
                    @endif
                </section>
                <section class="card space-y-2 p-6 text-sm text-slate-600">
                    <h2 class="font-display text-lg font-semibold text-slate-900">{{ __('Bon à savoir') }}</h2>
                    <ul class="list-disc space-y-1 pl-5">
                        <li>{{ __('Machine Alpine Linux partagée, aux ressources très limitées (¼ de processeur, 128 Mo de mémoire).') }}</li>
                        <li>{{ __('Pas de droits administrateur ; tunnels et redirections de ports désactivés.') }}</li>
                        <li>{{ $internet ? __('Accès internet disponible.') : __('Pas d\'accès à internet.') }}</li>
                        <li>{{ __('Les fichiers peuvent être effacés à tout moment (réinitialisations, restaurations).') }}</li>
                        <li>{{ __('Sessions web fermées après 15 minutes d\'inactivité. Soyez respectueux des autres visiteurs.') }}</li>
                    </ul>
                </section>
            </div>

            <section id="terminal" x-data="sandboxTerminal(@js(['ticketUrl' => route('sandbox.ticket'), 'username' => $guest?->username, 'password' => $guest?->guestPassword()]))" class="space-y-3">
                <h2 class="font-display text-lg font-semibold text-slate-900">{{ __('Dans le navigateur') }}</h2>
                <div x-show="state === 'idle' || state === 'closed'" class="card space-y-4 p-4">
                    <form @submit.prevent="connect()" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="flex-1">
                            <label for="sandbox-user" class="form-label">{{ __('Identifiant') }}</label>
                            <input id="sandbox-user" x-model="username" required autocomplete="username" autocapitalize="off" spellcheck="false" maxlength="32" class="form-input font-mono">
                        </div>
                        <div class="flex-1">
                            <label for="sandbox-password" class="form-label">{{ __('Mot de passe') }}</label>
                            <input id="sandbox-password" x-model="password" type="password" required autocomplete="current-password" maxlength="72" class="form-input font-mono">
                        </div>
                        <button type="submit" class="btn-primary"><x-icon name="terminal" class="h-4 w-4" /> {{ __('Se connecter') }}</button>
                    </form>
                    @if ($ephemeral)
                        <div class="flex flex-col gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm text-slate-600">{!! __('Pas de compte ? Ouvrez une <strong>session jetable</strong> : un dossier temporaire, effacé à la déconnexion.') !!}</p>
                            <button type="button" @click="connect(true)" class="btn-secondary flex-none">{{ __('Session jetable') }}</button>
                        </div>
                    @endif
                </div>
                <p x-show="message" x-text="message" x-cloak :class="state === 'closed' ? 'text-red-600' : 'text-slate-500'" class="text-sm"></p>

                <div x-show="state === 'connecting' || state === 'connected'" x-cloak
                     :class="fullscreen ? 'fixed inset-0 z-50 flex flex-col rounded-none' : 'rounded-xl shadow-lg'"
                     class="overflow-hidden bg-[#0b1020]">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 px-3 py-2 text-xs text-slate-400">
                        <span class="font-mono" x-text="sessionUser ? sessionUser + '@sandbox' : @js(__('connexion…'))"></span>
                        <span x-show="warning" x-text="warning" class="font-medium text-amber-300"></span>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="copy()" class="rounded px-2 py-1 hover:bg-white/10 hover:text-white" title="{{ __('Copier la sélection (Ctrl+Maj+C)') }}">{{ __('Copier') }}</button>
                            <button type="button" @click="paste()" class="rounded px-2 py-1 hover:bg-white/10 hover:text-white" title="{{ __('Coller (Ctrl+Maj+V)') }}">{{ __('Coller') }}</button>
                            <button type="button" @click="toggleFullscreen()" class="rounded px-2 py-1 hover:bg-white/10 hover:text-white" x-text="fullscreen ? @js(__('Réduire')) : @js(__('Plein écran'))"></button>
                            <button type="button" @click="disconnect()" class="rounded px-2 py-1 text-red-300 hover:bg-red-500/20">{{ __('Quitter') }}</button>
                        </div>
                    </div>
                    <div x-ref="screen" :class="fullscreen ? 'flex-1' : 'h-[28rem]'" class="p-2"></div>
                    {{-- Touches absentes des claviers mobiles --}}
                    <div class="flex gap-1 overflow-x-auto border-t border-white/10 px-2 py-2 sm:hidden">
                        <button type="button" @click="ctrl = ! ctrl" :class="ctrl ? 'bg-primary-500 text-white' : 'bg-white/10 text-slate-200'" class="flex-none rounded px-3 py-1.5 font-mono text-xs">Ctrl</button>
                        <template x-for="name in keys" :key="name">
                            <button type="button" @click="key(name)" class="flex-none rounded bg-white/10 px-3 py-1.5 font-mono text-xs text-slate-200" x-text="name"></button>
                        </template>
                    </div>
                </div>
            </section>
        @endunless

        {{-- Défis Linux : la machine est isolée, la réponse se valide ici pour débloquer les succès --}}
        @if ($challenges)
            <section class="card space-y-4 p-6" x-data="{ number: '1', answer: '', message: '', ok: false, sending: false,
                async submit() {
                    this.sending = true;
                    try {
                        const { data } = await window.axios.post(@js(route('sandbox.challenge')), { number: this.number, answer: this.answer });
                        this.ok = true; this.message = data.message; this.answer = '';
                    } catch (e) {
                        this.ok = false; this.message = e.response?.data?.message ?? @js(__('Vérification impossible pour le moment.'));
                    } finally { this.sending = false; }
                } }">
                <div>
                    <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-slate-900"><x-icon name="trophy" class="h-5 w-5 text-amber-500" /> {{ __('Défis Linux') }}</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {!! __('Sur la machine, tapez :cmd pour découvrir les 5 défis. Réponse trouvée ? Validez-la ici pour débloquer les :link de la machine SSH.', ['cmd' => '<code class="rounded bg-slate-100 px-1 font-mono">defis</code>', 'link' => '<a href="'.e(route('achievements.index')).'" class="font-medium text-primary-600 hover:underline">'.e(__('succès')).'</a>']) !!}
                    </p>
                </div>
                <form @submit.prevent="submit()" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="sm:w-64">
                        <label for="challenge-number" class="form-label">{{ __('Défi') }}</label>
                        <select id="challenge-number" x-model="number" class="form-input">
                            @foreach ($challenges as $number => [$title])
                                <option value="{{ $number }}">{{ $number }}. {{ __($title) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex-1">
                        <label for="challenge-answer" class="form-label">{{ __('Réponse') }}</label>
                        <input id="challenge-answer" x-model="answer" required maxlength="100" autocomplete="off" autocapitalize="off" spellcheck="false" class="form-input font-mono">
                    </div>
                    <button type="submit" class="btn-primary" :disabled="sending"><x-icon name="check" class="h-4 w-4" /> {{ __('Valider') }}</button>
                </form>
                <p x-show="message" x-text="message" x-cloak :class="ok ? 'text-emerald-600' : 'text-red-600'" class="text-sm font-medium" role="status"></p>
            </section>
        @endif
    
        @module('ctf')
        {{-- Défis CTF : drapeaux validés ici, indices contre des points --}}
        <section class="card space-y-5 p-6" aria-labelledby="ctf-title" x-data="{
                score: 0, max: {{ \App\Achievements\SandboxCtf::maxScore() }}, challenges: [], flags: {}, messages: {}, busy: null,
                async load() { try { this.apply((await window.axios.get(@js(route('sandbox.ctf.state')))).data); } catch (e) {} },
                apply(data) { this.score = data.score; this.max = data.max; this.challenges = data.challenges; },
                async hint(c) {
                    if (! confirm(@js(__('Dévoiler un indice retire :penalty % des points de ce défi. Continuer ?', ['penalty' => \App\Achievements\SandboxCtf::HINT_PENALTY])))) return;
                    this.busy = c.number;
                    try { this.apply((await window.axios.post(@js(route('sandbox.ctf.hint')), { number: c.number })).data); } finally { this.busy = null; }
                },
                async submit(c) {
                    this.busy = c.number;
                    try {
                        const { data } = await window.axios.post(@js(route('sandbox.ctf.submit')), { number: c.number, flag: this.flags[c.number] ?? '' });
                        this.apply(data); this.messages[c.number] = { ok: true, text: data.message }; this.flags[c.number] = '';
                    } catch (e) {
                        this.messages[c.number] = { ok: false, text: e.response?.data?.message ?? @js(__('Vérification impossible pour le moment.')) };
                    } finally { this.busy = null; }
                },
            }" x-init="load()">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 id="ctf-title" class="flex items-center gap-2 font-display text-lg font-semibold text-slate-900"><x-icon name="badge" class="h-5 w-5 text-rose-500" /> {{ __('Défis CTF') }}</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {!! __('Sur la machine, consultez :file : chaque défi cache un drapeau <code class="rounded bg-slate-100 px-1 font-mono">FLAG{…}</code>. Chaque indice coûte :penalty % des points du défi.', ['file' => '<code class="rounded bg-slate-100 px-1 font-mono">~/ctf/LISEZMOI.txt</code>', 'penalty' => \App\Achievements\SandboxCtf::HINT_PENALTY]) !!}
                    </p>
                </div>
                <p class="text-right"><span class="font-display text-3xl font-bold text-slate-900" x-text="score">0</span> <span class="text-slate-500">/ <span x-text="max"></span> {{ __('pts') }}</span></p>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <template x-for="c in challenges" :key="c.number">
                    <article class="rounded-xl border border-slate-200 p-4" :class="c.solved && 'border-emerald-300 bg-emerald-50/50 dark:bg-emerald-950/20'">
                        <header class="flex items-center justify-between gap-2">
                            <h3 class="font-semibold text-slate-900"><span x-text="c.number + '. ' + c.title"></span> <span x-show="c.solved" class="text-emerald-600">✔</span></h3>
                            <span class="text-sm text-slate-500" x-text="c.solved ? '+' + c.available + ' pts' : c.available + ' / ' + c.points + ' pts'"></span>
                        </header>
                        <ul class="mt-2 space-y-1 text-sm text-amber-800 dark:text-amber-300" x-show="c.hints.length">
                            <template x-for="(h, i) in c.hints" :key="i"><li class="rounded bg-amber-50 px-2 py-1 dark:bg-amber-950/30" x-text="'💡 ' + h"></li></template>
                        </ul>
                        <form x-show="! c.solved" @submit.prevent="submit(c)" class="mt-3 flex gap-2">
                            <label class="sr-only" :for="'flag-' + c.number">{{ __('Drapeau') }}</label>
                            <input :id="'flag-' + c.number" x-model="flags[c.number]" required maxlength="120" placeholder="FLAG{…}" autocomplete="off" autocapitalize="off" spellcheck="false" class="form-input flex-1 font-mono text-sm">
                            <button type="submit" class="btn-primary btn-sm" :disabled="busy === c.number">{{ __('Valider') }}</button>
                        </form>
                        <button type="button" x-show="! c.solved && c.hintsLeft > 0" @click="hint(c)" :disabled="busy === c.number" class="mt-2 text-xs font-medium text-amber-700 hover:underline dark:text-amber-400">
                            {{ __('Obtenir un indice') }} (<span x-text="c.hintsLeft"></span>)
                        </button>
                        <p x-show="messages[c.number]" x-text="messages[c.number]?.text" :class="messages[c.number]?.ok ? 'text-emerald-600' : 'text-red-600'" class="mt-2 text-sm font-medium" role="status"></p>
                    </article>
                </template>
            </div>
        </section>
        @endmodule
    </div>
</x-public-layout>
