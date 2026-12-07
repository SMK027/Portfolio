<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\Page;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\EditorJsRenderer;
use App\Services\Recaptcha;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Adresses localisées : route() renvoie la version /en/… en anglais.
        $this->app->singleton('url', function ($app) {
            $routes = $app['router']->getRoutes();
            $app->instance('routes', $routes);

            return new \App\Routing\LocalizedUrlGenerator(
                $routes,
                $app->rebinding('request', fn ($app, $request) => $app['url']->setRequest($request)),
                $app['config']['app.asset_url'],
            );
        });

        $this->app->singleton(Recaptcha::class);
        $this->app->singleton(EditorJsRenderer::class);
        $this->app->singleton(\App\Services\Maintenance::class);
        $this->app->singleton(\App\Services\Achievements::class);
        $this->app->singleton(AuditTrail::class);
    }

    /**
     * Événements d'authentification enregistrés dans le journal d'activité.
     */
    protected function registerAuditListeners(): void
    {
        $audit = fn () => app(AuditTrail::class);

        Event::listen(Login::class, fn (Login $e) => $audit()->record('auth.login', $e->user, meta: ['remember' => $e->remember], force: true));
        // Connexion réussie : les échecs précédents de l'IP ne comptent plus pour le bannissement.
        Event::listen(Login::class, fn () => app(\App\Services\LoginBan::class)->clearFailures(request()->ip()));
        Event::listen(Logout::class, fn (Logout $e) => $e->user && $audit()->record('auth.logout', $e->user, force: true));
        Event::listen(Failed::class, fn (Failed $e) => $audit()->record('auth.failed', $e->user, meta: [
            'email' => Str::limit((string) ($e->credentials['email'] ?? ''), 100),
        ], force: true, label: $e->user ? null : Str::limit((string) ($e->credentials['email'] ?? ''), 100)));
        Event::listen(Lockout::class, fn (Lockout $e) => $audit()->record('auth.lockout', meta: [
            'email' => Str::limit((string) $e->request->input('email'), 100),
        ], force: true));
        Event::listen(PasswordReset::class, fn (PasswordReset $e) => $audit()->record('auth.password_reset', $e->user, force: true));

        // Notification Discord des connexions au panel (comptes humains administrateurs)
        Event::listen(Login::class, function (Login $e) {
            if ($e->user instanceof User && $e->user->isAdmin() && ! $e->user->isMachine()) {
                app(\App\Services\DiscordNotifier::class)->notify('admin_login', 'Connexion à l\'administration', null, [
                    'Compte'   => $e->user->name,
                    'Adresse IP' => request()->ip(),
                    'Pays'     => \App\Services\GeoIp::label(app(\App\Services\GeoIp::class)->country(request()->ip(), request()->header('CF-IPCountry'))),
                ]);
            }
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // @module('cle') … @endmodule : contenu affiché seulement si le module est actif (App\Support\Modules).
        \Illuminate\Support\Facades\Blade::if('module', fn (string $key) => \App\Support\Modules::enabled($key));

        Carbon::setLocale(config('app.locale'));

        // Comptes : super-admins ; bots autorisés, pour les seuls comptes contributeurs.
        Gate::define('manage-users', fn (User $user, ?User $target = null, string $permission = 'users.write') => $user->isSuperAdmin()
            || ($user->hasPanelPermission($permission) && (! $target?->exists || $target->global_role === 'user')));
        Gate::define('write-articles', fn (User $user) => $user->canWriteArticles());
        // Section du panel : administrateurs, ou bots autorisés (« a|b » = l'une ou l'autre)
        Gate::define('panel', fn (User $user, string $permissions) => $user->canUsePanel($permissions));
        // Interface : action affichée si le compte est autorisé, ou si un superviseur peut
        // la valider ponctuellement (la route exige toujours « panel », d'où l'écran superviseur).
        Gate::define('panel-action', fn (User $user, string $permissions) => $user->canUsePanel($permissions)
            || \App\Services\Supervision::canBeRequested($user, explode('|', $permissions)));
        // Outils de l'éditeur (images, conversions) : rédacteurs d'articles ou de projets
        Gate::define('use-editor', fn (User $user) => $user->canWriteArticles()
            || $user->canUsePanel('projects.write|experiences.write|profile.write'));
        // Supervision : le bypass validé par un superviseur accorde l'opération,
        // pour la seule requête rejouée ; les refus sont notés pour proposer la validation.
        Gate::before(function (User $user, string $ability, array $arguments) {
            $granted = request()->attributes->get('supervision.granted');

            return $granted && array_intersect(\App\Services\Supervision::operationsFor($ability, $arguments), $granted) ? true : null;
        });
        Gate::after(function (User $user, string $ability, ?bool $result, array $arguments) {
            if ($result === false) {
                $operations = \App\Services\Supervision::operationsFor($ability, $arguments);
                if (\App\Services\Supervision::concerns($user, $operations)) {
                    request()->attributes->set('supervision.denied', $operations);
                }
            }
        });

        // Double authentification : comptes humains uniquement (jamais bots ni services)
        Gate::define('use-two-factor', fn (User $user) => ! $user->isMachine());
        Gate::define('view-audit-log', fn (User $user) => $user->isSuperAdmin());
        Gate::define('purge-audit-log', fn (User $user) => $user->isSuperAdmin());
        Gate::define('view-diagnostics', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage-service-accounts', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage-login-path', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage-ip-bans', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage-notifications', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage-sandbox', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manage-supervisors', fn (User $user) => $user->isSuperAdmin());
        Gate::define('reset-two-factor', fn (User $user) => $user->isSuperAdmin());

        // API : 120 requêtes par minute et par code d'application (ou par IP sans code).
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by(
            $request->bearerToken() ? hash('sha256', $request->bearerToken()) : $request->ip()
        ));

        $this->registerAuditListeners();

        // Menu et présentation partagés par toutes les pages publiques.
        View::composer('layouts.public', function ($view) {
            $user = auth()->user();

            $view->with([
                'navPages'      => Page::visibleTo($user)->where('key', '!=', 'home'),
                'navGroups'     => Page::navigationFor($user),
                'homePage'      => Page::findByKey('home'),
                'siteProfile'   => Profile::current(),
                'isAdmin'       => (bool) $user?->isAdmin(),
                'announcements' => Announcement::visible()->ordered()->get(),
                'indexable'     => Setting::siteIsIndexable(),
                'maintenance'   => app(\App\Services\Maintenance::class)->isActive(),
                'achievementsEnabled' => \App\Models\AchievementSettings::enabled(),
                'easterEggTriggers' => app(\App\Services\EasterEggs::class)->triggers(),
            ]);
        });

        // @editorjs($article->content) : rendu HTML sûr d'un contenu Editor.js
        Blade::directive('editorjs', fn ($expression) => "<?php echo app(\App\Services\EditorJsRenderer::class)->render({$expression}); ?>");
    }
}
