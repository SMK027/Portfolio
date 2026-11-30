<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DiscordNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Notifications Discord (super-administrateurs) : voir App\Services\DiscordNotifier. */
class NotificationController extends Controller
{
    public function __construct(protected DiscordNotifier $discord)
    {
    }

    public function edit(): View
    {
        $settings = $this->discord->settings();

        return view('admin.notifications.edit', [
            'configured' => $settings['webhook'] !== null,
            'webhookHint' => $settings['webhook'] ? '…/'.substr($settings['webhook'], -6) : null,
            'events'     => $settings['events'],
            'digestEmail' => app(\App\Services\WeeklyDigest::class)->emailEnabled(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'webhook'  => ['nullable', 'string', 'max:300', 'regex:'.DiscordNotifier::WEBHOOK_PATTERN],
            'events'   => ['array'],
            'events.*' => [Rule::in(array_keys(DiscordNotifier::EVENTS))],
            'forget'   => ['nullable', 'boolean'],
        ], [
            'webhook.regex' => 'Collez l\'URL du webhook fournie par Discord (https://discord.com/api/webhooks/…).',
        ]);

        \App\Models\Setting::set(\App\Services\WeeklyDigest::EMAIL_SETTING, $request->boolean('digest_email'));
        // Événements des modules désactivés (non affichés) : cochés comme avant.
        $hidden = array_diff(array_keys(DiscordNotifier::EVENTS), array_keys(DiscordNotifier::availableEvents()));
        $events = [...($data['events'] ?? []), ...array_intersect($this->discord->settings()['events'], $hidden)];
        $this->discord->save($data['webhook'] ?? null, $events, $request->boolean('forget'));

        return back()->with('success', $request->boolean('forget') ? 'Webhook supprimé : plus aucune notification n\'est envoyée.' : 'Notifications enregistrées.');
    }

    public function test(): RedirectResponse
    {
        $error = $this->discord->test();

        return back()->with($error ? 'error' : 'success', $error ? "Échec de l'envoi : {$error}" : 'Message de test envoyé dans le salon Discord.');
    }

    /** Envoi immédiat du résumé hebdomadaire (aperçu des 7 derniers jours). */
    public function digest(\App\Services\WeeklyDigest $digest): RedirectResponse
    {
        $sent = $digest->send();

        return back()->with($sent ? 'success' : 'error', $sent ? "Résumé envoyé ({$sent} envoi(s))." : 'Aucun canal actif : cochez l\'e-mail ou l\'événement Discord.');
    }
}
