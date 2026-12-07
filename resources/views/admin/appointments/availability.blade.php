@php
    $editable = auth()->user()->can('panel-action', 'appointments.write');
    $calendarUrls = [
        'events'  => route('admin.appointments.availability.events'),
        'store'   => route('admin.appointments.availability.ranges.store'),
        'range'   => str_replace('/__KIND__/0', '/__KIND__/__ID__', route('admin.appointments.availability.ranges.update', ['kind' => '__KIND__', 'id' => 0])),
        'closure' => route('admin.appointments.availability.closures.toggle'),
    ];
@endphp
<x-app-layout>
    <x-slot name="title">Disponibilités</x-slot>
    <x-slot name="header">Disponibilités pour les rendez-vous</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.appointments.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Rendez-vous</a></x-slot>

    {{-- Calendrier --}}
    <section class="card space-y-4 p-4 sm:p-6"
             x-data="{ choice: null, period: null, notice: null, timer: null, appointment: null, deciding: null }"
             @availability-choose.window="choice = $event.detail; period = null"
             @appointment-open.window="appointment = $event.detail; deciding = null"
             @availability-notice.window="notice = $event.detail; clearTimeout(timer); timer = setTimeout(() => notice = null, $event.detail.type === 'error' ? 10000 : 3500)">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-2xl text-sm text-slate-600">
                @if ($editable)
                    <p><strong>Glissez sur la grille</strong> pour ajouter une plage, puis choisissez « chaque semaine » ou « ce jour uniquement ».
                        Une plage peut aussi se répéter chaque semaine <strong>sur une période</strong> seulement (ex. : du 01/11 au 14/11).
                        <strong>Déplacez ou étirez</strong> une plage pour la modifier, <strong>cliquez</strong> dessus pour la dupliquer ou la supprimer.
                        <strong>Cliquez sur la date</strong> en haut d'une colonne pour fermer ou rouvrir la journée (congés…) ; si des rendez-vous sont prévus ce jour-là, ils sont listés avant confirmation.</p>
                    <p class="mt-1"><strong>Bloquer un horaire</strong> (rendez-vous pris par e-mail ou téléphone, imprévu) : glissez sur la grille puis choisissez « Bloquer ce créneau ».
                        Les rendez-vous déjà prévus sur l'horaire sont listés avant confirmation ; ils sont alors annulés et les visiteurs invités par e-mail à en réserver un autre.</p>
                @else
                    <p>Consultation seule : ce compte n'est pas autorisé à modifier les disponibilités.</p>
                @endif
            </div>
            <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-primary-500"></span> Chaque semaine</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-primary-800"></span> Sur une période</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-accent-500"></span> Ce jour uniquement</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-500"></span> RDV en attente</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-500"></span> RDV confirmé</li>
                <li class="flex items-center gap-1.5"><span class="availability-block-swatch h-3 w-3 rounded"></span> Horaire bloqué</li>
                <li class="flex items-center gap-1.5"><span class="availability-closed-swatch h-3 w-3 rounded"></span> Jour fermé</li>
                @if ($google->isConnected())
                    <li class="flex items-center gap-1.5"><span class="availability-google-swatch h-3 w-3 rounded"></span> Occupé (Google Agenda)</li>
                @endif
            </ul>
        </div>

        <div data-availability-calendar data-editable="{{ $editable ? '1' : '0' }}" class="availability-calendar"
             data-urls="{{ json_encode($calendarUrls) }}"></div>

        {{-- Nouvelle plage : récurrente ou ponctuelle --}}
        <div x-show="choice" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="choice = null">
            <div @click.outside="choice = null" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="choice-title">
                <h2 id="choice-title" class="font-display text-lg font-semibold text-slate-900">Nouvelle disponibilité</h2>
                <p class="text-sm text-slate-600 first-letter:uppercase" x-text="choice?.label"></p>
                <div class="grid gap-2">
                    <button type="button" class="btn-primary justify-start" @click="$dispatch('availability-create', { kind: 'weekly', start: choice.start, end: choice.end }); choice = null">
                        <x-icon name="arrows-updown" class="h-4 w-4" /> <span>Chaque <span x-text="choice?.weekday"></span></span>
                    </button>
                    <button type="button" class="btn-secondary justify-start" x-show="! period" @click="period = { from: choice.start.slice(0, 10), until: '' }">
                        <x-icon name="calendar" class="h-4 w-4" /> <span>Chaque <span x-text="choice?.weekday"></span> sur une période…</span>
                    </button>
                    <form x-show="period" class="space-y-3 rounded-lg border border-slate-200 p-3" @submit.prevent="$dispatch('availability-create', { kind: 'weekly', start: choice.start, end: choice.end, from: period.from, until: period.until }); choice = null">
                        <p class="text-sm font-medium text-slate-700">Chaque <span x-text="choice?.weekday"></span>, uniquement sur cette période :</p>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="text-xs font-medium text-slate-600">Du <input type="date" x-model="period.from" required class="form-input mt-1"></label>
                            <label class="text-xs font-medium text-slate-600">Au <input type="date" x-model="period.until" :min="period?.from" required class="form-input mt-1"></label>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" class="btn-ghost btn-sm" @click="period = null">Retour</button>
                            <button class="btn-primary btn-sm">Ajouter</button>
                        </div>
                    </form>
                    <button type="button" class="btn-secondary justify-start" @click="$dispatch('availability-create', { kind: 'date', start: choice.start, end: choice.end }); choice = null">
                        <x-icon name="calendar" class="h-4 w-4" /> Ce jour uniquement
                    </button>
                    <button type="button" class="btn-secondary justify-start" @click="$dispatch('availability-block', choice); choice = null">
                        <x-icon name="no-symbol" class="h-4 w-4" /> Bloquer ce créneau
                    </button>
                    <button type="button" class="btn-ghost" @click="choice = null">Annuler</button>
                </div>
            </div>
        </div>

        {{-- Plage cliquée : dupliquer (autres jours / autres dates, mêmes horaires) ou supprimer --}}
        @if ($editable)
            <div x-data="availabilityRange" @range-open.window="open($event.detail)">
                <div x-show="range" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="busy || (range = null)">
                    <template x-if="range">
                        <div @click.outside="busy || (range = null)" class="max-h-full w-full max-w-md space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="range-title">
                            <div>
                                <h2 id="range-title" class="font-display text-lg font-semibold text-slate-900" x-text="range.kind === 'weekly' ? 'Plage hebdomadaire' : 'Disponibilité ponctuelle'"></h2>
                                <p class="text-sm text-slate-600" x-text="range.label"></p>
                            </div>

                            <form class="space-y-3 rounded-lg border border-slate-200 p-3" @submit.prevent="duplicate()">
                                <p class="text-sm font-medium text-slate-700">Dupliquer aux mêmes horaires</p>
                                <template x-if="range.kind === 'weekly'">
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach (\App\Models\AvailabilityRule::WEEKDAYS as $number => $day)
                                            <label class="cursor-pointer" x-show="range.weekday !== {{ $number }}">
                                                <input type="checkbox" value="{{ $number }}" x-model.number="weekdays" class="peer sr-only">
                                                <span class="inline-block rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-600 peer-checked:border-primary-600 peer-checked:bg-primary-600 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500">{{ mb_substr($day, 0, 3) }}.</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </template>
                                <template x-if="range.kind === 'date'">
                                    <div class="space-y-2">
                                        <div class="flex gap-2">
                                            <input type="date" x-model="newDate" class="form-input" aria-label="Date de la copie" @keydown.enter.prevent="addDate()">
                                            <button type="button" class="btn-secondary btn-sm" @click="addDate()">Ajouter</button>
                                        </div>
                                        <ul class="flex flex-wrap gap-1.5">
                                            <template x-for="date in dates" :key="date">
                                                <li class="badge-primary">
                                                    <span x-text="new Date(date + 'T12:00').toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' })"></span>
                                                    <button type="button" @click="dates = dates.filter(d => d !== date)" aria-label="Retirer">&times;</button>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                </template>
                                <p class="text-xs text-slate-500" x-show="range.kind === 'weekly' && range.from">La copie garde la même période.</p>
                                <div class="flex justify-end">
                                    <button class="btn-primary btn-sm" :disabled="busy || ! (range.kind === 'weekly' ? weekdays.length : dates.length)"><x-icon name="plus" class="h-4 w-4" /> Dupliquer</button>
                                </div>
                            </form>

                            <p x-show="error" class="form-error" x-text="error"></p>
                            <div class="flex flex-wrap justify-between gap-2">
                                <button type="button" class="btn-secondary btn-sm text-red-600" :disabled="busy" @click="remove()"><x-icon name="trash" class="h-4 w-4" /> Supprimer</button>
                                <button type="button" class="btn-ghost btn-sm" @click="range = null">Fermer</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        @endif

        {{-- Rendez-vous cliqué dans le calendrier : détails et décision --}}
        <div x-show="appointment" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="appointment = null">
            <div @click.outside="appointment = null" class="w-full max-w-lg space-y-4 rounded-2xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="appointment-title">
                <div class="flex items-start justify-between gap-3">
                    <h2 id="appointment-title" class="font-display text-lg font-semibold text-slate-900" x-text="appointment?.when"></h2>
                    <span :class="appointment?.status === 'confirmed' ? 'badge-green' : 'badge-amber'" x-text="appointment?.statusLabel"></span>
                </div>
                <dl class="space-y-1 text-sm text-slate-700">
                    <div><dt class="inline font-medium">Avec :</dt> <dd class="inline" x-text="appointment?.name"></dd></div>
                    <div><dt class="inline font-medium">E-mail :</dt> <dd class="inline"><a :href="'mailto:' + appointment?.email" class="text-primary-600 hover:underline" x-text="appointment?.email"></a></dd></div>
                    <div x-show="appointment?.phone"><dt class="inline font-medium">Téléphone :</dt> <dd class="inline" x-text="appointment?.phone"></dd></div>
                    <div><dt class="inline font-medium">Sujet :</dt> <dd class="inline" x-text="appointment?.topic"></dd></div>
                </dl>
                <p x-show="appointment?.message" class="whitespace-pre-line rounded-lg bg-slate-50 p-3 text-sm text-slate-700" x-text="appointment?.message"></p>

                @if ($editable)
                    <template x-if="appointment?.upcoming">
                        <div class="space-y-3 border-t border-slate-100 pt-4">
                            <div x-show="! deciding" class="flex flex-wrap gap-2">
                                <button type="button" x-show="appointment?.status === 'pending'" @click="deciding = 'confirmed'" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Confirmer</button>
                                <button type="button" @click="deciding = 'declined'" class="btn-secondary text-red-600" x-text="appointment?.status === 'pending' ? 'Refuser' : 'Annuler le rendez-vous'"></button>
                            </div>
                            <form x-show="deciding" method="POST" :action="appointment?.decideUrl" class="space-y-3">
                                @csrf @method('PUT')
                                <input type="hidden" name="decision" :value="deciding">
                                <label for="calendar-note" class="form-label" x-text="deciding === 'confirmed' ? 'Message pour le visiteur (ex. : lien de visioconférence)' : 'Message pour le visiteur (facultatif)'"></label>
                                <textarea id="calendar-note" name="admin_note" rows="2" maxlength="2000" class="form-input"></textarea>
                                <div class="flex gap-2">
                                    <button class="btn-primary" x-text="deciding === 'confirmed' ? 'Confirmer et prévenir' : 'Refuser et prévenir'"></button>
                                    <button type="button" @click="deciding = null" class="btn-ghost">Retour</button>
                                </div>
                            </form>
                        </div>
                    </template>
                @endif
                <div class="text-right"><button type="button" @click="appointment = null" class="btn-ghost btn-sm">Fermer</button></div>
            </div>
        </div>

        {{-- Horaires bloqués : création (avec confirmation si des rendez-vous sont prévus) et détails --}}
        <div x-data="availabilityBlocks({ storeUrl: @js(route('admin.appointments.availability.blocks.store')), closureUrl: @js(route('admin.appointments.availability.closures.toggle')) })"
             @availability-block.window="open($event.detail)" @block-open.window="info = $event.detail" @closure-conflicts.window="openClosure($event.detail)">
            {{-- Fermeture d'une journée où des rendez-vous sont prévus : confirmation --}}
            <div x-show="closing" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="busy || (closing = null)">
                <template x-if="closing">
                <form @submit.prevent="confirmClosure()" @click.outside="busy || (closing = null)" class="max-h-full w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="closure-title">
                    <h2 id="closure-title" class="font-display text-lg font-semibold text-slate-900 first-letter:uppercase" x-text="'Fermer le ' + (closing?.label ?? '')"></h2>
                    <div class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                        <p class="font-medium" x-text="closing?.conflicts.length > 1 ? closing.conflicts.length + ' rendez-vous sont prévus ce jour-là :' : 'Un rendez-vous est prévu ce jour-là :'"></p>
                        <ul class="mt-2 space-y-1">
                            <template x-for="conflict in closing?.conflicts ?? []" :key="conflict.email + conflict.when">
                                <li>
                                    <span class="font-medium" x-text="conflict.when"></span> —
                                    <span x-text="conflict.name"></span> (<span x-text="conflict.email"></span>)
                                    <span class="text-amber-700" x-text="'· ' + conflict.status"></span>
                                </li>
                            </template>
                        </ul>
                        <p class="mt-2">En confirmant, ces rendez-vous seront <strong>annulés</strong> et chaque personne recevra un e-mail l'invitant à réserver un nouveau créneau.</p>
                    </div>
                    <div>
                        <label for="closure-message" class="form-label">Message ajouté à l'e-mail (facultatif)</label>
                        <textarea id="closure-message" x-model="closing.message" rows="3" maxlength="2000" class="form-input" placeholder="Ex. : Toutes mes excuses pour ce contretemps."></textarea>
                    </div>
                    <p x-show="closing?.error" class="form-error" x-text="closing?.error"></p>
                    <div class="flex flex-wrap justify-end gap-2">
                        <button type="button" class="btn-ghost" @click="closing = null">Annuler</button>
                        <button class="btn-primary bg-red-600 hover:bg-red-700" :disabled="busy">Fermer, annuler et prévenir</button>
                    </div>
                </form>
                </template>
            </div>

            <div x-show="form" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="form = null">
                <div @click.outside="busy || (form = null)" class="max-h-full w-full max-w-lg space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="block-title">
                    <h2 id="block-title" class="font-display text-lg font-semibold text-slate-900">Bloquer un horaire</h2>
                    <p class="text-sm text-slate-600 first-letter:uppercase" x-text="form?.label"></p>

                    {{-- Étape 1 : nature du blocage --}}
                    <template x-if="form && ! form.conflicts">
                        <form class="space-y-4" @submit.prevent="save()">
                            <fieldset class="space-y-2">
                                <legend class="form-label">Motif</legend>
                                @foreach (\App\Models\AvailabilityBlock::TYPES as $value => $label)
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input type="radio" value="{{ $value }}" x-model="form.type" class="border-slate-300 text-primary-600 focus:ring-primary-500"> {{ $label }}
                                    </label>
                                @endforeach
                            </fieldset>
                            <div x-show="form.type === 'appointment'">
                                <label for="block-channel" class="form-label">Pris par</label>
                                <select id="block-channel" x-model="form.channel" class="form-input">
                                    @foreach (\App\Models\AvailabilityBlock::CHANNELS as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="block-note" class="form-label">Précisions (facultatif)</label>
                                <input id="block-note" type="text" x-model="form.note" maxlength="255" class="form-input"
                                       :placeholder="form.type === 'appointment' ? 'Ex. : Mme Durand, entretien' : 'Ex. : réunion imprévue'">
                                <p class="form-help">Visible uniquement dans ce calendrier.</p>
                            </div>
                            <p x-show="form.error" class="form-error" x-text="form.error"></p>
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn-ghost" @click="form = null">Annuler</button>
                                <button class="btn-primary" :disabled="busy"><x-icon name="no-symbol" class="h-4 w-4" /> Bloquer</button>
                            </div>
                        </form>
                    </template>

                    {{-- Étape 2 : rendez-vous déjà prévus sur l'horaire → confirmation --}}
                    <template x-if="form?.conflicts">
                        <form class="space-y-4" @submit.prevent="save(true)">
                            <div class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                                <p class="font-medium" x-text="form.conflicts.length > 1 ? form.conflicts.length + ' rendez-vous sont prévus sur cet horaire :' : 'Un rendez-vous est prévu sur cet horaire :'"></p>
                                <ul class="mt-2 space-y-1">
                                    <template x-for="conflict in form.conflicts" :key="conflict.email + conflict.when">
                                        <li>
                                            <span class="font-medium" x-text="conflict.when"></span> —
                                            <span x-text="conflict.name"></span> (<span x-text="conflict.email"></span>)
                                            <span class="text-amber-700" x-text="'· ' + conflict.status"></span>
                                        </li>
                                    </template>
                                </ul>
                                <p class="mt-2">En confirmant, ces rendez-vous seront <strong>annulés</strong> et chaque personne recevra un e-mail l'invitant à réserver un nouveau créneau.</p>
                            </div>
                            <div>
                                <label for="block-message" class="form-label">Message ajouté à l'e-mail (facultatif)</label>
                                <textarea id="block-message" x-model="form.message" rows="3" maxlength="2000" class="form-input" placeholder="Ex. : Toutes mes excuses pour ce contretemps."></textarea>
                            </div>
                            <p x-show="form.error" class="form-error" x-text="form.error"></p>
                            <div class="flex flex-wrap justify-end gap-2">
                                <button type="button" class="btn-ghost" @click="form.conflicts = null">Retour</button>
                                <button class="btn-primary bg-red-600 hover:bg-red-700" :disabled="busy">Confirmer, annuler et prévenir</button>
                            </div>
                        </form>
                    </template>
                </div>
            </div>

            <div x-show="info" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="info = null">
                <div @click.outside="info = null" class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="block-info-title">
                    <h2 id="block-info-title" class="font-display text-lg font-semibold text-slate-900" x-text="info?.when"></h2>
                    <dl class="space-y-1 text-sm text-slate-700">
                        <div><dt class="inline font-medium">Motif :</dt> <dd class="inline" x-text="info?.typeLabel"></dd></div>
                        <div x-show="info?.channel"><dt class="inline font-medium">Pris par :</dt> <dd class="inline" x-text="info?.channel"></dd></div>
                        <div x-show="info?.note"><dt class="inline font-medium">Précisions :</dt> <dd class="inline" x-text="info?.note"></dd></div>
                    </dl>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="info = null" class="btn-ghost">Fermer</button>
                        @if ($editable)
                            <button type="button" @click="remove()" :disabled="busy" class="btn-secondary text-red-600">Supprimer le blocage</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div x-show="notice" x-cloak x-transition role="status"
             :class="notice?.type === 'success' ? 'bg-slate-900 text-white' : 'bg-red-600 text-white'"
             class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-xl px-4 py-2.5 text-sm shadow-lg" x-text="notice?.message"></div>
    </section>

    {{-- Google Agenda --}}
    @if ($google->isConfigured())
        @php($status = $google->status())
        @php($gs = $google->settings())
        <x-admin.section title="Google Agenda" description="Les événements de vos agendas Google bloquent les créneaux correspondants (mise à jour toutes les 10 minutes) ; les rendez-vous confirmés y sont ajoutés automatiquement.">
            @if (! $google->isConnected())
                <p class="text-sm text-slate-600">URI de redirection à autoriser dans la console Google Cloud : <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{{ $google->redirectUri() }}</code></p>
                @if ($editable)
                    <form method="POST" action="{{ route('admin.appointments.google.connect') }}">
                        @csrf
                        <button class="btn-primary"><x-icon name="calendar" class="h-4 w-4" /> Connecter Google Agenda</button>
                    </form>
                @endif
            @else
                <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-slate-600">
                    <p>
                        Connecté{{ $gs['account'] ? ' à '.$gs['account'] : '' }}.
                        @if ($status['synced_at'])
                            Dernière synchronisation : {{ \Illuminate\Support\Carbon::parse($status['synced_at'])->diffForHumans() }}.
                        @endif
                    </p>
                    @if ($editable)
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('admin.appointments.google.sync') }}">@csrf
                                <button class="btn-secondary btn-sm"><x-icon name="arrows-updown" class="h-4 w-4" /> Synchroniser</button>
                            </form>
                            <form method="POST" action="{{ route('admin.appointments.google.disconnect') }}" onsubmit="return confirm('Déconnecter Google Agenda ?')">@csrf @method('DELETE')
                                <button class="btn-ghost btn-sm text-red-600">Déconnecter</button>
                            </form>
                        </div>
                    @endif
                </div>
                @if ($status['error'])
                    <p class="rounded-lg bg-red-50 p-3 text-sm text-red-800">Dernière synchronisation en échec : {{ $status['error'] }}</p>
                @endif

                @if ($googleCalendars === null)
                    <p class="text-sm text-amber-700">Liste des agendas indisponible pour le moment.</p>
                @elseif ($editable)
                    <form method="POST" action="{{ route('admin.appointments.google.update') }}" class="space-y-4">
                        @csrf @method('PUT')
                        <fieldset class="space-y-2">
                            <legend class="form-label">Agendas qui bloquent les créneaux</legend>
                            @foreach ($googleCalendars as $calendar)
                                <label class="flex items-center gap-2 text-sm text-slate-700">
                                    <input type="checkbox" name="calendars[]" value="{{ $calendar['primary'] ? 'primary' : $calendar['id'] }}" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                           @checked(in_array($calendar['primary'] ? 'primary' : $calendar['id'], $gs['calendars'], true))>
                                    {{ $calendar['name'] }} @if ($calendar['primary'])<span class="text-xs text-slate-400">(principal)</span>@endif
                                </label>
                            @endforeach
                            @error('calendars')<p class="form-error">{{ $message }}</p>@enderror
                        </fieldset>
                        <x-form.checkbox name="push" label="Ajouter les rendez-vous confirmés à Google Agenda" :checked="$gs['push']" />
                        <x-form.select name="target" label="Agenda des rendez-vous" :value="$gs['target']"
                                       :options="collect($googleCalendars)->where('writable', true)->mapWithKeys(fn ($c) => [$c['primary'] ? 'primary' : $c['id'] => $c['name']])->all()" required />
                        <div class="flex justify-end"><button class="btn-primary">Enregistrer</button></div>
                    </form>
                @endif
            @endif
        </x-admin.section>
    @endif

    {{-- Réglages --}}
    <form method="POST" action="{{ route('admin.appointments.availability.update') }}" class="space-y-6">
        @csrf @method('PUT')
        <x-admin.section title="Réglages des créneaux" description="Les visiteurs voient les créneaux libres découpés dans vos plages, selon ces réglages.">
            <div class="grid gap-5 sm:grid-cols-3">
                <x-form.select name="duration" label="Durée d'un rendez-vous" :value="$settings['duration']" :options="[15 => '15 min', 20 => '20 min', 30 => '30 min', 45 => '45 min', 60 => '1 h', 90 => '1 h 30']" required />
                <x-form.input name="notice_hours" type="number" min="0" max="336" label="Délai de prévenance (heures)" :value="$settings['notice_hours']" required help="Pas de réservation moins de X heures à l'avance." />
                <x-form.input name="horizon_days" type="number" min="1" max="180" label="Réservable jusqu'à (jours)" :value="$settings['horizon_days']" required />
            </div>
            <x-form.input name="location" label="Lieu ou modalité" :value="$settings['location']" required maxlength="255" help="Affiché aux visiteurs et dans l'invitation d'agenda." />
            <x-form.input name="topics" label="Sujets proposés" :value="implode(', ', $settings['topics'])" required maxlength="500" help="Séparés par des virgules." />
            <fieldset class="space-y-2">
                <legend class="form-label">Rappels par e-mail (rendez-vous confirmés)</legend>
                <x-form.checkbox name="reminder_day" label="La veille (24 h avant), avec l'invitation d'agenda" :checked="$settings['reminder_day']" />
                <x-form.checkbox name="reminder_hour" label="1 h avant" :checked="$settings['reminder_hour']" />
            </fieldset>
        </x-admin.section>
        <x-admin.form-actions can="appointments.write" :cancel="route('admin.appointments.index')" />
    </form>
</x-app-layout>
