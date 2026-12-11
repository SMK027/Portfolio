<?php

namespace App\Services;

use App\Models\Article;
use App\Models\User;
use App\Support\ServicePermissions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LeoFranz\SupervisionClient\SupervisionClient;
use LeoFranz\SupervisionClient\VerificationResult;
use Symfony\Component\HttpFoundation\Response;

/**
 * Supervision des opérations : une requête refusée faute d'habilitation est
 * mise en attente (session), validée par un superviseur (identifiant + PIN),
 * puis rejouée avec un bypass à usage unique (cache, jamais en session).
 *
 * Les superviseurs et leurs habilitations sont gérés sur la plateforme de
 * supervision centralisée (leofranz/supervision-client) : la vérification passe
 * par son API, ou par la copie locale synchronisée si elle est injoignable.
 */
class Supervision
{
    public const PENDING_KEY = 'supervision.pending';

    public const BYPASS_FIELD = '_supervision_bypass';

    /** Message flash : demande mobile refusée ou expirée. */
    public const MOBILE_ERROR = 'supervision_mobile_error';

    public const ATTRIBUTES = ['username' => 'identifiant ou badge superviseur', 'pin' => 'code PIN'];

    /**
     * Identifiant (≤ 32) + PIN de 4 à 12 chiffres, ou badge scanné « SV:… » sans PIN.
     *
     * @return array{username: string, pin: ?string}
     */
    public static function validated(Request $request): array
    {
        $badge = SupervisionClient::isBadgeToken((string) $request->input('username'));

        return $request->validate([
            'username' => $badge ? ['required', 'string', 'max:255'] : ['required', 'string', 'max:32'],
            'pin'      => $badge ? ['exclude'] : ['required', 'digits_between:4,12'],
        ], [], self::ATTRIBUTES) + ['pin' => null];
    }

    /** Identifiant à journaliser : jamais le jeton complet d'un badge. */
    public static function loggableIdentifier(string $identifier): string
    {
        if (! SupervisionClient::isBadgeToken($identifier)) {
            return $identifier;
        }
        $badge = SupervisionClient::parseBadgeToken($identifier);

        return $badge ? $badge['identifier'].' (badge v'.$badge['version'].')' : 'badge illisible';
    }

    /** Résultats arrêtant la vérification des opérations suivantes (identifiants, verrou, plateforme). */
    protected const BLOCKING = ['locked', 'invalid_credentials', 'inactive', 'unavailable', 'platform_rejected'];

    /** Opérations (habilitations) mises en jeu par une vérification d'autorisation refusée. */
    public static function operationsFor(string $ability, array $arguments): array
    {
        $article = collect($arguments)->first(fn ($a) => $a instanceof Article || $a === Article::class);
        if ($article) {
            return match ($ability) {
                'viewAny', 'view'           => ['articles.read'],
                'create', 'update', 'submit' => ['articles.write'],
                'publish', 'review'          => ['articles.publish'],
                'delete'                     => ['articles.delete'],
                default                      => [],
            };
        }

        return match ($ability) {
            'panel'          => array_values(array_filter(explode('|', (string) ($arguments[0] ?? '')))),
            'write-articles' => ['articles.read', 'articles.write'],
            'use-editor'     => ['articles.write', 'projects.write', 'experiences.write', 'profile.write'],
            // Jamais de bypass pour modifier un compte administrateur (élévation de privilèges).
            'manage-users'   => ($arguments[0] ?? null) instanceof User && $arguments[0]->exists && $arguments[0]->global_role !== 'user'
                ? [] : [$arguments[1] ?? 'users.write'],
            // Pages des super-administrateurs (ServicePermissions::SUPER_ADMIN)
            'view-audit-log'          => ['audit.read'],
            'purge-audit-log'         => ['audit.purge'],
            'view-diagnostics'        => ['diagnostics.read'],
            'manage-ip-bans'          => ['ip_bans.manage'],
            'manage-notifications'    => ['notifications.manage'],
            'manage-login-path'       => ['login_path.manage'],
            'manage-sandbox'          => ['sandbox.manage'],
            'manage-service-accounts' => ['service_accounts.manage'],
            'reset-two-factor'        => ['two_factor.reset'],
            default          => [],
        };
    }

    /**
     * Comptes soumis à la supervision : personnes non administratrices et bots ;
     * pour les opérations des super-administrateurs, tout compte qui ne l'est pas
     * (administrateurs compris). Jamais les comptes de service.
     */
    public static function concerns(?User $user, array $operations = []): bool
    {
        if (! $user || $user->isService()) {
            return false;
        }

        return ! $user->isAdmin() || (! $user->isSuperAdmin() && ServicePermissions::superAdminOnly($operations));
    }

    /**
     * Un superviseur peut-il valider l'une de ces opérations ? D'après la copie
     * locale synchronisée ; sans copie, supposé si la plateforme est configurée.
     */
    public static function available(array $operations): bool
    {
        if (! $operations) {
            return false;
        }
        // Copie locale lue une fois par requête (menu, actions affichées…).
        $attributes = request()->attributes;
        if (! $attributes->has('supervision.snapshot')) {
            $attributes->set('supervision.snapshot', app(SupervisionClient::class)->store()->snapshot());
        }
        $snapshot = $attributes->get('supervision.snapshot');
        if (! $snapshot) {
            return filled(config('supervision.url')) && filled(config('supervision.key'));
        }

        return collect($snapshot['supervisors'] ?? [])->contains(fn (array $s) => array_intersect($operations, $s['permissions'] ?? [])
            && (empty($s['expires_at']) || now()->lt($s['expires_at'])));
    }

    /**
     * Vérifie l'identifiant et le PIN auprès de la plateforme, opération par opération,
     * et journalise le résultat. Renvoie les opérations accordées et le superviseur.
     *
     * @param  list<string>  $operations
     * @return array{operations: list<string>, supervisor: array{identifier: string, name: ?string}}
     *
     * @throws ValidationException identifiants refusés ou aucune opération accordée (champ « pin »)
     */
    public static function verify(Request $request, string $identifier, ?string $pin, array $operations, array $context = []): array
    {
        $audit = app(AuditTrail::class);
        $client = app(SupervisionClient::class);
        $actor = $request->user()?->name ?? 'visiteur ('.$request->ip().')';
        $granted = [];
        $supervisor = null;
        $result = null;

        foreach ($operations as $operation) {
            $result = $client->verify($identifier, $pin, $operation, $actor, $context);
            if ($result->granted) {
                $granted[] = $operation;
                $supervisor = $result->supervisor;
            } elseif (in_array($result->result, self::BLOCKING, true)) {
                break;
            }
        }

        if (! $granted) {
            $audit->record($result?->result === 'locked' ? 'supervision.locked' : 'supervision.failed', meta: array_filter([
                'identifiant' => self::loggableIdentifier($identifier),
                'raison'      => $result ? self::reason($result) : null,
                'source'      => $result?->source,
                'opérations'  => $operations,
            ] + $context), force: true);

            throw ValidationException::withMessages([$pin === null ? 'username' : 'pin' => self::message($result)]);
        }

        $supervisor = ['identifier' => $supervisor['identifier'] ?? self::loggableIdentifier($identifier), 'name' => $supervisor['name'] ?? null];
        $audit->record('supervision.granted', meta: [
            'superviseur' => self::supervisorLabel($supervisor),
            'compte'      => $actor,
            'opérations'  => $granted,
            'source'      => $result->source,
            'méthode'     => $pin === null ? 'badge' : 'PIN',
        ] + $context, force: true);

        return ['operations' => $granted, 'supervisor' => $supervisor];
    }

    /** Option « Valider sur mobile » proposée sur les écrans superviseur. */
    public static function mobileEnabled(): bool
    {
        return (bool) config('supervision.ui.mobile', true);
    }

    /**
     * Envoie une demande d'approbation sur le mobile du superviseur, une par opération,
     * et la garde en session sous $scope (un écran = un scope) jusqu'à la réponse.
     *
     * @param  list<string>  $operations
     *
     * @throws ValidationException aucune demande n'a pu être envoyée (champ « username »)
     */
    public static function requestMobile(Request $request, string $scope, string $identifier, array $operations, array $context = []): void
    {
        $client = app(SupervisionClient::class);
        $actor = $request->user()?->name ?? 'visiteur ('.$request->ip().')';
        $approvals = [];
        $failure = null;

        foreach ($operations as $operation) {
            $response = $client->requestApproval($identifier, $operation, $actor, $context);
            if (($response['status'] ?? null) === 'pending' && ! empty($response['id'])) {
                $approvals[$operation] = (string) $response['id'];
            } else {
                $failure ??= $response;
            }
        }

        if (! $approvals) {
            app(AuditTrail::class)->record('supervision.failed', meta: array_filter([
                'identifiant' => $identifier,
                'méthode'     => 'mobile',
                'raison'      => 'demande mobile impossible : '.($failure['result'] ?? 'inconnu'),
                'opérations'  => $operations,
            ] + $context), force: true);

            throw ValidationException::withMessages(['username' => match ($failure['result'] ?? null) {
                'no_device'   => 'Ce superviseur n\'a pas d\'appareil mobile enrôlé : utilisez votre PIN ou votre badge.',
                'unavailable' => 'La validation sur mobile est momentanément indisponible : utilisez votre PIN ou votre badge.',
                default       => 'Demande impossible pour ce superviseur.',
            }]);
        }

        $request->session()->put('supervision.mobile.'.$scope, [
            'identifier' => $identifier,
            'approvals'  => $approvals,
            'decisions'  => [],
            'context'    => $context,
            'expires'    => now()->addMinutes(3)->getTimestamp(),
        ]);
    }

    /** Demande mobile en cours pour cet écran. */
    public static function mobilePending(Request $request, string $scope): ?array
    {
        $mobile = $request->session()->get('supervision.mobile.'.$scope);
        if ($mobile && $mobile['expires'] < now()->getTimestamp()) {
            self::forgetMobile($request, $scope);

            return null;
        }

        return $mobile;
    }

    public static function forgetMobile(Request $request, string $scope): void
    {
        $request->session()->forget('supervision.mobile.'.$scope);
    }

    /**
     * Réponse du superviseur : « pending » tant qu'une demande reste sans réponse, puis
     * « approved » (opérations accordées) ou « denied » (message). La décision est journalisée
     * et la demande retirée de la session.
     *
     * @return array{state: string, message?: string, operations?: list<string>, supervisor?: array{identifier: string, name: ?string}}
     */
    public static function mobileStatus(Request $request, string $scope): array
    {
        $mobile = self::mobilePending($request, $scope);
        if (! $mobile) {
            return ['state' => 'denied', 'message' => 'Aucune demande en cours (délai dépassé ?). Recommencez.'];
        }

        $client = app(SupervisionClient::class);
        foreach ($mobile['approvals'] as $operation => $id) {
            if (isset($mobile['decisions'][$operation])) {
                continue;
            }
            $status = $client->approvalStatus($id, $operation);
            if ($status instanceof VerificationResult) {
                $mobile['decisions'][$operation] = ['granted' => $status->granted, 'result' => $status->result, 'supervisor' => $status->supervisor];
            }
        }
        $request->session()->put('supervision.mobile.'.$scope, $mobile);

        if (count($mobile['decisions']) < count($mobile['approvals'])) {
            return ['state' => 'pending'];
        }

        self::forgetMobile($request, $scope);
        $granted = array_keys(array_filter($mobile['decisions'], fn ($d) => $d['granted']));
        $audit = app(AuditTrail::class);

        if (! $granted) {
            $results = array_unique(array_column($mobile['decisions'], 'result'));
            $audit->record('supervision.failed', meta: [
                'identifiant' => $mobile['identifier'],
                'méthode'     => 'mobile',
                'raison'      => 'refus sur mobile : '.implode(', ', $results),
                'opérations'  => array_keys($mobile['approvals']),
            ] + $mobile['context'], force: true);

            return ['state' => 'denied', 'message' => match (true) {
                in_array('refused', $results, true) => 'Le superviseur a refusé l\'opération.',
                in_array('expired', $results, true) => 'Demande expirée sans réponse du superviseur.',
                default                             => 'Ce superviseur n\'est pas habilité à valider cette opération.',
            }];
        }

        $supervisor = collect($mobile['decisions'])->firstWhere('granted', true)['supervisor'] ?? null;
        $supervisor = ['identifier' => $supervisor['identifier'] ?? $mobile['identifier'], 'name' => $supervisor['name'] ?? null];
        $audit->record('supervision.granted', meta: [
            'superviseur' => self::supervisorLabel($supervisor),
            'compte'      => $request->user()?->name ?? 'visiteur ('.$request->ip().')',
            'opérations'  => $granted,
            'source'      => 'api',
            'méthode'     => 'mobile',
        ] + $mobile['context'], force: true);

        return ['state' => 'approved', 'operations' => $granted, 'supervisor' => $supervisor];
    }

    /** « 0012 (Léo FRANZ) » */
    public static function supervisorLabel(?array $supervisor): ?string
    {
        return $supervisor ? $supervisor['identifier'].(! empty($supervisor['name']) && $supervisor['name'] !== $supervisor['identifier'] ? ' ('.$supervisor['name'].')' : '') : null;
    }

    /** Message affiché à l'utilisateur : générique, sauf verrouillage et indisponibilité. */
    protected static function message(?VerificationResult $result): string
    {
        return match ($result?->result) {
            'locked'                         => 'Identifiant superviseur verrouillé temporairement (trop de tentatives) : réessayez dans 15 minutes.',
            'unavailable', 'platform_rejected' => 'La supervision est momentanément indisponible : réessayez plus tard.',
            'forbidden', 'unknown_permission', 'not_assigned' => 'Ce superviseur n\'est pas habilité à valider cette opération.',
            default                          => 'Identifiant, code PIN ou badge incorrect, ou superviseur désactivé.',
        };
    }

    /** Raison détaillée inscrite au journal d'activité. */
    protected static function reason(VerificationResult $result): string
    {
        return match ($result->result) {
            'locked'              => 'identifiant verrouillé (trop de tentatives)',
            'invalid_credentials' => 'identifiant, PIN ou badge invalide',
            'inactive'            => 'superviseur désactivé',
            'unknown_permission'  => 'opération absente du catalogue de la plateforme',
            'not_assigned'        => 'superviseur non affecté à l\'application',
            'forbidden'           => 'opération non autorisée pour ce superviseur',
            'unavailable'         => 'plateforme injoignable et copie locale indisponible',
            'platform_rejected'   => 'requête refusée par la plateforme'.($result->message ? ' : '.$result->message : ''),
            default               => $result->result,
        };
    }

    /** Réponse au refus : écran superviseur si l'opération est débloquable, sinon null (403 habituel). */
    public function challenge(Request $request): ?Response
    {
        $operations = (array) $request->attributes->get('supervision.denied', []);

        if (! $operations || ! self::concerns($request->user(), $operations) || $this->targetsPrivilegedAccount($request)) {
            return null;
        }

        return $this->require($request, $operations);
    }

    /**
     * Validation superviseur exigée explicitement par un contrôleur, quel que soit
     * le compte (administrateurs compris) : écran superviseur, ou null si aucun
     * superviseur ne peut valider ces opérations.
     */
    public function require(Request $request, array $operations): ?Response
    {
        $user = $request->user();

        if (! $user || $request->expectsJson()
            || $request->attributes->has('supervision.granted') || $request->is('supervision', 'supervision/*')
            || ! self::available($operations)) {
            return null;
        }

        $id = Str::random(32);
        $this->discardPending($request);
        $request->session()->put(self::PENDING_KEY, [
            'id'         => $id,
            'user_id'    => $user->id,
            'method'     => $request->method(),
            'url'        => $request->fullUrl(),
            'path'       => $request->path(),
            'referer'    => $request->headers->get('referer'),
            'input'      => $request->isMethod('GET') ? [] : Arr::except($request->input(), ['_token', '_method', self::BYPASS_FIELD]),
            'files'      => $this->storeFiles($request, $id),
            'operations' => $operations,
            'expires'    => now()->addMinutes(15)->getTimestamp(),
        ]);

        return redirect()->route('supervision.show');
    }

    /** Opération validée par un superviseur pour cette requête (bypass consommé). */
    public static function granted(Request $request, string $operation): bool
    {
        return in_array($operation, (array) $request->attributes->get('supervision.granted', []), true);
    }

    /** Requête visant un compte autre qu'un contributeur : jamais débloquable. */
    protected function targetsPrivilegedAccount(Request $request): bool
    {
        $target = $request->route('user');

        return $target instanceof User && $target->global_role !== 'user';
    }

    /** Opérations qu'un superviseur pourrait valider pour ce compte (affichage des actions). */
    public static function canBeRequested(User $user, array $operations): bool
    {
        return self::concerns($user, $operations) && self::available($operations);
    }

    public function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::PENDING_KEY);
        if (! $pending || $pending['expires'] < now()->getTimestamp() || $pending['user_id'] !== $request->user()?->id) {
            if ($pending) {
                $this->discardPending($request);
            }

            return null;
        }

        return $pending;
    }

    public function discardPending(Request $request, bool $keepFiles = false): void
    {
        $pending = $request->session()->pull(self::PENDING_KEY);
        if ($pending && ! $keepFiles) {
            Storage::disk('local')->deleteDirectory('supervision/'.$pending['id']);
        }
    }

    /** Bypass à usage unique pour la requête en attente ; renvoie le jeton. */
    public function grant(Request $request, array $pending, array $operations, array $supervisor): string
    {
        $token = Str::random(48);
        Cache::put('supervision.bypass.'.$token, [
            'user_id'    => $pending['user_id'],
            'method'     => $pending['method'],
            'path'       => $pending['path'],
            'operations' => $operations,
            'files'      => $pending['files'],
            'pending_id' => $pending['id'],
            'referer'    => $pending['referer'],
            'supervisor' => self::supervisorLabel($supervisor),
        ], now()->addMinutes(2));
        $this->discardPending($request, keepFiles: true);

        return $token;
    }

    /** Consomme le bypass joint à la requête (une seule fois) et l'applique à cette requête uniquement. */
    public function applyBypass(Request $request): void
    {
        $token = $request->query(self::BYPASS_FIELD) ?? $request->request->get(self::BYPASS_FIELD);
        if (! is_string($token) || $token === '') {
            return;
        }
        $request->query->remove(self::BYPASS_FIELD);
        $request->request->remove(self::BYPASS_FIELD);

        $bypass = Cache::pull('supervision.bypass.'.$token);
        if (! $bypass || $bypass['user_id'] !== $request->user()?->id
            || $bypass['method'] !== $request->method() || $bypass['path'] !== $request->path()) {
            app(AuditTrail::class)->record('supervision.rejected', meta: array_filter([
                'superviseur' => $bypass['supervisor'] ?? null,
                'raison'  => ! $bypass ? 'jeton inconnu, expiré ou déjà utilisé' : 'jeton présenté pour une autre requête ou un autre compte',
                'requête' => $request->method().' /'.$request->path(),
            ]), force: true);

            return;
        }

        $request->attributes->set('supervision.granted', $bypass['operations']);
        app(AuditTrail::class)->record('supervision.used', meta: [
            'superviseur' => $bypass['supervisor'],
            'compte'     => $request->user()->name,
            'opérations' => $bypass['operations'],
            'requête'    => $request->method().' /'.$request->path(),
            'fichiers'   => count($bypass['files']),
        ], force: true);
        if ($bypass['referer']) {
            $request->headers->set('referer', $bypass['referer']); // back() après une erreur de validation
        }
        if ($bypass['files']) {
            $files = [];
            foreach ($bypass['files'] as $key => [$path, $name, $mime]) {
                $files[$key] = new UploadedFile(Storage::disk('local')->path($path), $name, $mime, null, true);
            }
            $request->files->add(Arr::undot($files));
            app()->terminating(fn () => Storage::disk('local')->deleteDirectory('supervision/'.$bypass['pending_id']));
        }
    }

    /** Fichiers du formulaire conservés le temps de la validation. */
    protected function storeFiles(Request $request, string $id): array
    {
        $stored = [];
        foreach (Arr::dot($request->allFiles()) as $key => $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $stored[$key] = [$file->storeAs('supervision/'.$id, Str::random(16), 'local'), $file->getClientOriginalName(), $file->getClientMimeType()];
            }
        }

        return $stored;
    }

    /** Champs à plat pour le formulaire de rejeu : [« a[b][0] » => valeur]. */
    public static function flatten(array $input, string $prefix = ''): array
    {
        $fields = [];
        foreach ($input as $key => $value) {
            $name = $prefix === '' ? (string) $key : $prefix.'['.$key.']';
            if (is_array($value)) {
                $fields += self::flatten($value, $name);
            } elseif ($value !== null) {
                $fields[$name] = is_bool($value) ? (int) $value : (string) $value;
            }
        }

        return $fields;
    }
}
