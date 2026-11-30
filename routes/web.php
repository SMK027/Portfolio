<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArticleFileController;
use App\Http\Controllers\BackgroundController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectFileController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Site public
|--------------------------------------------------------------------------
| Chaque page est protégée par le middleware "page:{clé}" : si la page est
| privée, seuls les administrateurs connectés peuvent y accéder.
*/

// Images d'aperçu Open Graph générées (App\Services\OgImage).
Route::middleware('throttle:60,1')->prefix('og')->name('og.')->group(function () {
    Route::get('/article/{article}.png', [\App\Http\Controllers\OgImageController::class, 'article'])->name('article');
    Route::get('/projet/{project}.png', [\App\Http\Controllers\OgImageController::class, 'project'])->name('project');
    Route::get('/page/{key}.png', [\App\Http\Controllers\OgImageController::class, 'page'])->where('key', '[a-z0-9-]+')->name('page');
});
// Page de statut publique (hors maintenance et file d'attente).
Route::get('/statut', [\App\Http\Controllers\StatusController::class, 'show'])->name('status');
Route::get('/statut.json', [\App\Http\Controllers\StatusController::class, 'json'])->middleware('throttle:60,1')->name('status.json');
// Liens recruteur : page de synthèse personnalisée et suivie (lien secret, jamais indexée).
Route::prefix('r/{token}')->where(['token' => '[A-Za-z0-9]{40}'])->name('recruiter.')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [\App\Http\Controllers\RecruiterController::class, 'show'])->name('show');
    Route::post('/duree', [\App\Http\Controllers\RecruiterController::class, 'duration'])->name('duration');
    Route::get('/cv', [\App\Http\Controllers\RecruiterController::class, 'cv'])->name('cv');
});
Route::get('/robots.txt', RobotsController::class)->name('robots');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
// File d'attente : rang du visiteur, interrogé par la page d'attente.
Route::get('/file-attente/statut', [\App\Http\Controllers\WaitingRoomController::class, 'status'])->middleware('throttle:30,1')->name('waiting-room.status');

Route::post('/stats/duree', \App\Http\Controllers\PageViewDurationController::class)->middleware('throttle:120,1')->name('stats.duration');
Route::get('/cv', \App\Http\Controllers\CvController::class)->middleware('throttle:30,1')->name('cv.download');
Route::post('/cv', [\App\Http\Controllers\CvController::class, 'download'])->middleware('throttle:5,1')->name('cv.download.submit');

// Application installable (PWA) : manifeste, icônes et page hors connexion (service worker : public/sw.js)
Route::get('/manifest.webmanifest', [\App\Http\Controllers\PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/pwa/icone-{size}.png', [\App\Http\Controllers\PwaController::class, 'icon'])->whereNumber('size')->name('pwa.icon');
Route::get('/hors-ligne', [\App\Http\Controllers\PwaController::class, 'offline'])->name('pwa.offline');

// Erreur 429 : validation superviseur puis rejeu de la requête bloquée (App\Services\ThrottleSupervision).
Route::get('/limite/superviseur', [\App\Http\Controllers\ThrottleSupervisionController::class, 'show'])->name('throttle-supervision.show');
Route::post('/limite/superviseur', [\App\Http\Controllers\ThrottleSupervisionController::class, 'store'])->name('throttle-supervision.store');

Route::get('/', HomeController::class)->middleware('page:home')->name('home');
Route::post('/acces/{key}', \App\Http\Controllers\PageUnlockController::class)->middleware('throttle:20,1')->name('pages.unlock');

// Page d'easter eggs : accessible uniquement via un déclencheur caché (lien signé, puis session).
Route::controller(\App\Http\Controllers\EasterEggController::class)->prefix('surprise')->name('easter-eggs.')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('/declencheur', 'trigger')->middleware('throttle:20,1')->name('trigger');
    Route::post('/{egg}/deverrouiller', 'unlock')->middleware('throttle:30,1')->name('unlock');
    Route::get('/{egg}/images/{image}', 'image')->scopeBindings()->name('image');
    Route::get('/{egg}/code', 'code')->name('code');
});

// Succès : page publique et événements signalés par le navigateur.
Route::get('/succes', [\App\Http\Controllers\AchievementController::class, 'index'])->name('achievements.index');
Route::post('/succes/evenement', [\App\Http\Controllers\AchievementController::class, 'event'])->middleware('throttle:30,1')->name('achievements.event');

Route::get('/formations', [BackgroundController::class, 'formations'])->middleware('page:formations')->name('formations');
Route::get('/diplomes', [BackgroundController::class, 'diplomas'])->middleware('page:diplomes')->name('diplomes');
Route::get('/certifications', [BackgroundController::class, 'certifications'])->middleware('page:certifications')->name('certifications');
Route::get('/competences', [BackgroundController::class, 'skills'])->middleware('page:competences')->name('competences');
Route::get('/experiences', [BackgroundController::class, 'experiences'])->middleware('page:experiences')->name('experiences');
Route::get('/loisirs', [BackgroundController::class, 'hobbies'])->middleware('page:loisirs')->name('loisirs');

Route::middleware('page:projets')->prefix('projets')->name('projects.')->group(function () {
    Route::get('/', [ProjectController::class, 'index'])->name('index');
    Route::get('/themes/{theme}', [ProjectController::class, 'theme'])->name('theme');
    Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
    Route::post('/{project}/deverrouiller', [ProjectController::class, 'unlock'])->middleware('throttle:20,1')->name('unlock');
    Route::get('/{project:id}/fichiers/{file}', [ProjectFileController::class, 'show'])
        ->scopeBindings()
        ->name('files.show');
});

Route::middleware('page:veille')->prefix('veille')->name('articles.')->group(function () {
    Route::get('/', [ArticleController::class, 'index'])->name('index');
    Route::get('/flux.xml', \App\Http\Controllers\ArticleFeedController::class)->name('feed');
    Route::get('/{article}', [ArticleController::class, 'show'])->name('show');
    Route::post('/{article}/reactions', \App\Http\Controllers\ArticleReactionController::class)->middleware('throttle:30,1')->name('reactions');
});

// Brouillon partagé (lien secret et temporaire), indépendant de la visibilité de la page Veille
Route::get('/veille/apercu/{token}', [ArticleController::class, 'preview'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:30,1')->name('articles.preview');

// Pièces jointes d'articles : accessibles au public selon la page Veille et la
// publication, et aux rédacteurs (y compris brouillons) — voir ArticleFileController.
Route::get('/veille/{article:id}/fichiers/{file}', [ArticleFileController::class, 'show'])
    ->scopeBindings()
    ->name('articles.files.show');

Route::middleware('page:machine-ssh')->prefix('machine-ssh')->name('sandbox.')->group(function () {
    Route::get('/', [\App\Http\Controllers\SandboxController::class, 'show'])->name('show');
    Route::post('/ticket', [\App\Http\Controllers\SandboxController::class, 'ticket'])->middleware('throttle:10,1')->name('ticket');
    Route::post('/defis', [\App\Http\Controllers\SandboxController::class, 'challenge'])->middleware('throttle:10,1')->name('challenge');
    Route::get('/ctf', [\App\Http\Controllers\SandboxCtfController::class, 'state'])->middleware('throttle:30,1')->name('ctf.state');
    Route::post('/ctf/indice', [\App\Http\Controllers\SandboxCtfController::class, 'hint'])->middleware('throttle:20,1')->name('ctf.hint');
    Route::post('/ctf/drapeau', [\App\Http\Controllers\SandboxCtfController::class, 'submit'])->middleware('throttle:10,1')->name('ctf.submit');
});

Route::get('/terminal', \App\Http\Controllers\TerminalController::class)->name('terminal');

Route::get('/recherche', \App\Http\Controllers\SearchController::class)->middleware('throttle:60,1')->name('search');

Route::middleware('page:rendez-vous')->prefix('rendez-vous')->name('appointments.')->group(function () {
    Route::get('/', [\App\Http\Controllers\AppointmentController::class, 'show'])->name('show');
    Route::post('/', [\App\Http\Controllers\AppointmentController::class, 'store'])->middleware('throttle:5,10')->name('store');
});
// Annulation par le visiteur : lien personnel reçu par e-mail (indépendant de la visibilité de la page)
Route::get('/rendez-vous/annuler/{token}', [\App\Http\Controllers\AppointmentController::class, 'cancelForm'])
    ->where('token', '[A-Za-z0-9]{48}')->name('appointments.cancel');
Route::post('/rendez-vous/annuler/{token}', [\App\Http\Controllers\AppointmentController::class, 'cancel'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:10,1');
Route::post('/rendez-vous/annuler/{token}/deplacer', [\App\Http\Controllers\AppointmentController::class, 'reschedule'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:5,10')->name('appointments.reschedule');

Route::get('/recommandations', [\App\Http\Controllers\RecommendationController::class, 'index'])->middleware('page:recommandations')->name('recommendations.index');
// Rédaction par l'auteur invité : lien personnel (indépendant de la visibilité de la page)
Route::get('/recommandation/{token}', [\App\Http\Controllers\RecommendationController::class, 'invite'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:30,1')->name('recommendations.invite');
Route::post('/recommandation/{token}', [\App\Http\Controllers\RecommendationController::class, 'submit'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:5,10')->name('recommendations.submit');

Route::middleware('page:contact')->group(function () {
    Route::get('/contact', [ContactController::class, 'show'])->name('contact.show');
    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware('throttle:5,10')
        ->name('contact.store');
    Route::get('/contact/verification', [ContactController::class, 'verification'])->name('contact.verification');
    Route::post('/contact/verification', [ContactController::class, 'verify'])
        ->middleware('throttle:15,10')
        ->name('contact.verify');
    Route::post('/contact/verification/superviseur', [ContactController::class, 'supervise'])
        ->middleware('throttle:10,10')
        ->name('contact.supervise');
    Route::post('/contact/verification/renvoyer', [ContactController::class, 'resend'])
        ->middleware('throttle:5,10')
        ->name('contact.resend');
});

/*
|--------------------------------------------------------------------------
| Espace connecté
|--------------------------------------------------------------------------
*/

// Point d'entrée après connexion : back-office pour les admins, compte sinon.
Route::get('/dashboard', function () {
    $user = auth()->user();

    return match (true) {
        $user->isAdmin()          => redirect()->route('admin.dashboard'),
        $user->hasLimitedAccess() => redirect()->route(\App\Support\PanelSections::firstRouteFor($user) ?? 'bot.idle'),
        $user->canWriteArticles() => redirect()->route('admin.articles.index'),
        default                   => redirect()->route('profile.edit'),
    };
})->middleware('auth')->name('dashboard');

// Bot ou personnel sans aucune autorisation : page d'information
Route::get('/admin/aucun-acces', fn () => view('admin.bot-idle'))->middleware('auth')->name('bot.idle');

// Validation superviseur d'une opération non habilitée
Route::middleware('auth')->prefix('supervision')->name('supervision.')->controller(\App\Http\Controllers\SupervisionController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
    Route::delete('/', 'destroy')->name('destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Double authentification du compte : personnes uniquement
Route::middleware(['auth', 'can:use-two-factor'])->prefix('profile/double-authentification')->name('two-factor.')
    ->controller(\App\Http\Controllers\TwoFactorController::class)->group(function () {
        Route::post('/application', 'startTotp')->name('totp.start');
        Route::put('/application', 'confirmTotp')->middleware('throttle:10,1')->name('totp.confirm');
        Route::delete('/application/annuler', 'cancelTotp')->name('totp.cancel');
        Route::delete('/application', 'disableTotp')->name('totp.disable');
        Route::post('/cles/options', 'keyOptions')->name('keys.options');
        Route::post('/cles', 'storeKey')->middleware('throttle:10,1')->name('keys.store');
        Route::delete('/cles/{key}', 'destroyKey')->name('keys.destroy');
        Route::post('/codes-de-secours', 'regenerateRecoveryCodes')->name('recovery-codes');
    });

/*
|--------------------------------------------------------------------------
| Administration
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::post('/email-test', Admin\MailTestController::class)
        ->middleware('throttle:5,1')
        ->name('mail.test');

    // Comptes de service et leurs autorisations : super-administrateurs uniquement
    Route::middleware('can:manage-service-accounts')->group(function () {
        Route::resource('comptes-service', Admin\ServiceAccountController::class)
            ->parameters(['comptes-service' => 'serviceAccount'])->names('service-accounts');
        Route::post('/comptes-service/{serviceAccount}/codes', [Admin\ServiceAccountController::class, 'issueToken'])->name('service-accounts.tokens.store');
        Route::patch('/comptes-service/{serviceAccount}/codes/{token}', [Admin\ServiceAccountController::class, 'toggleToken'])->name('service-accounts.tokens.toggle');
        Route::delete('/comptes-service/{serviceAccount}/codes/{token}', [Admin\ServiceAccountController::class, 'destroyToken'])->name('service-accounts.tokens.destroy');
    });

    // Adresse de la page de connexion : super-administrateurs uniquement
    Route::middleware('can:manage-login-path')->group(function () {
        Route::get('/adresse-connexion', [Admin\LoginPathController::class, 'edit'])->name('login-path.edit');
        Route::put('/adresse-connexion', [Admin\LoginPathController::class, 'update'])->middleware('throttle:10,1')->name('login-path.update');
    });

    // Adresses IP bannies (échecs de connexion ou bannissement manuel) : super-administrateurs uniquement
    Route::resource('ip-bannies', Admin\IpBanController::class)
        ->except(['show'])
        ->parameters(['ip-bannies' => 'ipBan'])->names('ip-bans')
        ->middleware('can:manage-ip-bans');

    // Liste noire de pays : super-administrateurs uniquement
    Route::middleware('can:manage-ip-bans')->group(function () {
        Route::get('/pays-bloques', [Admin\BlockedCountryController::class, 'edit'])->name('blocked-countries.edit');
        Route::put('/pays-bloques', [Admin\BlockedCountryController::class, 'update'])->name('blocked-countries.update');
    });

    // Notifications Discord : super-administrateurs uniquement (l'URL du webhook est un secret)
    Route::middleware('can:manage-notifications')->controller(Admin\NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::post('/test', 'test')->middleware('throttle:5,1')->name('test');
        Route::post('/resume', 'digest')->middleware('throttle:3,1')->name('digest');
    });

    // Machine SSH bac à sable : super-administrateurs uniquement (voir sandbox/README.md)
    Route::middleware('can:manage-sandbox')->controller(Admin\SandboxController::class)->prefix('machine-ssh')->name('sandbox.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/reglages', 'updateSettings')->name('settings');
        Route::post('/ouverture-temporaire', 'openTemporarily')->name('open');
        Route::put('/ressources', 'updateResources')->name('resources');
        Route::put('/maintenance', 'updateMaintenance')->name('maintenance');
        Route::post('/invite/mot-de-passe', 'rotateGuest')->name('guest.rotate');
        Route::post('/mise-a-jour', 'upgrade')->middleware('throttle:3,10')->name('upgrade');
        Route::post('/comptes', 'storeAccount')->name('accounts.store');
        // Comptes de gestion (root) : mot de passe reconfirmé pour créer un accès ou ajouter une clé
        Route::post('/gestion', 'storeManager')->middleware('password.confirm')->name('managers.store');
        Route::post('/gestion/cles', 'storeManagerKey')->middleware('password.confirm')->name('managers.keys.store');
        Route::delete('/gestion/cles', 'destroyManagerKey')->name('managers.keys.destroy');
        Route::delete('/gestion/{manager}', 'destroyManager')->name('managers.destroy');
        Route::put('/comptes/{account}', 'updateAccount')->name('accounts.update');
        Route::delete('/comptes/{account}', 'destroyAccount')->name('accounts.destroy');
        Route::post('/sessions/fermer', 'killSessions')->name('sessions.kill');
        Route::post('/redemarrer', 'restart')->middleware('throttle:5,1')->name('restart');
        Route::post('/reinitialiser', 'reset')->middleware('throttle:5,1')->name('reset');
        Route::post('/sauvegardes', 'storeBackup')->middleware('throttle:10,1')->name('backups.store');
        Route::post('/sauvegardes/{backup}/restaurer', 'restoreBackup')->where('backup', '[a-f0-9]{16}')->middleware('throttle:5,1')->name('backups.restore');
        Route::get('/sauvegardes/{backup}/telecharger', 'downloadBackup')->where('backup', '[a-f0-9]{16}')->name('backups.download');
        Route::delete('/sauvegardes/{backup}', 'destroyBackup')->where('backup', '[a-f0-9]{16}')->name('backups.destroy');
    });

    // Superviseurs : super-administrateurs uniquement
    Route::resource('superviseurs', Admin\SupervisorController::class)->except('show')
        ->parameters(['superviseurs' => 'supervisor'])->names('supervisors')->middleware('can:manage-service-accounts');

    Route::get('/diagnostic', [Admin\DiagnosticsController::class, 'show'])->middleware('can:view-diagnostics')->name('diagnostics');
    Route::get('/diagnostic/etat', [Admin\DiagnosticsController::class, 'data'])->middleware(['can:view-diagnostics', 'throttle:60,1'])->name('diagnostics.data');
    Route::get('/journal', [Admin\AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/historique-ip', Admin\IpHistoryController::class)->middleware('can:view-audit-log')->name('ip-history');
    Route::get('/journal/purge', [Admin\AuditLogController::class, 'purgeForm'])->name('audit.purge');
    Route::delete('/journal/purge', [Admin\AuditLogController::class, 'purge'])->middleware('throttle:5,1')->name('audit.purge.destroy');
    Route::get('/journal/{log}', [Admin\AuditLogController::class, 'show'])->whereNumber('log')->name('audit.show');
});

/*
|--------------------------------------------------------------------------
| Sections accessibles aux bots selon leurs autorisations
|--------------------------------------------------------------------------
| « can:panel,<autorisation> » : administrateurs, ou bots disposant de
| l'autorisation (plusieurs possibles, séparées par « | »).
*/

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    // Guillemets : sans eux, le middleware « can » y verrait un nom de paramètre de route.
    $panel = fn (string $permissions) => "can:panel,'{$permissions}'";

    // Contenu à lecture / écriture / suppression : la page de modification sert
    // aussi de consultation (formulaire en lecture seule sans « .write »).
    $crud = function (string $uri, string $controller, string $permission, array $parameters = []) use ($panel) {
        return Route::resource($uri, $controller)->except('show')->parameters($parameters)
            ->middlewareFor(['index', 'edit'], $panel("{$permission}.read|{$permission}.write|{$permission}.delete"))
            ->middlewareFor(['create', 'store', 'update'], $panel("{$permission}.write"))
            ->middlewareFor('destroy', $panel("{$permission}.delete"));
    };

    Route::get('/presentation/cv', [\App\Http\Controllers\CvController::class, 'preview'])->middleware($panel('profile.read|profile.write'))->name('profile.cv');
    Route::get('/presentation/cv/codes', [Admin\CvAccessCodeController::class, 'index'])->middleware($panel('profile.read|profile.write'))->name('profile.cv-codes.index');
    Route::get('/presentation/cv/codes/{code}', [Admin\CvAccessCodeController::class, 'show'])->middleware($panel('profile.read|profile.write'))->name('profile.cv-codes.show');
    Route::post('/presentation/cv/codes', [Admin\CvAccessCodeController::class, 'store'])->middleware($panel('profile.write'))->name('profile.cv-codes.store');
    Route::delete('/presentation/cv/codes/{code}', [Admin\CvAccessCodeController::class, 'destroy'])->middleware($panel('profile.write'))->name('profile.cv-codes.destroy');
    Route::get('/presentation', [Admin\ProfileController::class, 'edit'])->middleware($panel('profile.read|profile.write'))->name('profile.edit');
    Route::put('/presentation', [Admin\ProfileController::class, 'update'])->middleware($panel('profile.write'))->name('profile.update');

    $crud('formations', Admin\EducationController::class, 'educations', ['formations' => 'education']);
    $crud('experiences', Admin\ExperienceController::class, 'experiences');
    $crud('diplomes', Admin\DiplomaController::class, 'diplomas', ['diplomes' => 'diploma']);
    $crud('certifications', Admin\CertificationController::class, 'certifications');
    Route::post('/competences/categories', [Admin\SkillCategoryController::class, 'store'])->middleware($panel('skills.write'))->name('competences.categories.store');
    Route::put('/competences/categories/{category}', [Admin\SkillCategoryController::class, 'update'])->middleware($panel('skills.write'))->name('competences.categories.update');
    Route::delete('/competences/categories/{category}', [Admin\SkillCategoryController::class, 'destroy'])->middleware($panel('skills.delete'))->name('competences.categories.destroy');
    $crud('competences', Admin\SkillController::class, 'skills', ['competences' => 'skill']);
    $crud('loisirs', Admin\HobbyController::class, 'hobbies', ['loisirs' => 'hobby']);
    Route::post('/themes/rapide', [Admin\ThemeController::class, 'quickStore'])->middleware($panel('themes.write'))->name('themes.quick');
    $crud('themes', Admin\ThemeController::class, 'themes');

    $crud('projets', Admin\ProjectController::class, 'projects', ['projets' => 'project']);
    Route::delete('/projets/{project}/fichiers/{file}', [Admin\ProjectController::class, 'destroyFile'])
        ->scopeBindings()->middleware($panel('projects.write'))->name('projets.files.destroy');

    $crud('annonces', Admin\AnnouncementController::class, 'announcements', ['annonces' => 'announcement']);
    Route::put('/succes/reglages', [Admin\AchievementController::class, 'updateSettings'])->middleware($panel('achievements.write'))->name('succes.settings');
    Route::delete('/succes/progression', [Admin\AchievementController::class, 'resetProgress'])->middleware($panel('achievements.delete'))->name('succes.reset');
    $crud('succes', Admin\AchievementController::class, 'achievements', ['succes' => 'achievement']);
    Route::put('/easter-eggs/reglages', [Admin\EasterEggController::class, 'updateSettings'])->middleware($panel('easter_eggs.write'))->name('easter-eggs.settings');
    $crud('easter-eggs', Admin\EasterEggController::class, 'easter_eggs', ['easter-eggs' => 'easterEgg']);

    // Suivi de la recherche de stage : une habilitation par action, pour les contacts et les remarques.
    // La consultation (internship.read) ouvre la liste ; les autres habilitations s'y ajoutent.
    // Liens recruteur (page de synthèse suivie)
    Route::prefix('liens-recruteur')->name('recruiter-links.')->controller(Admin\RecruiterLinkController::class)->group(function () use ($panel) {
        Route::get('/', 'index')->middleware($panel('internship.read'))->name('index');
        Route::get('/nouveau', 'create')->middleware($panel('internship.create'))->name('create');
        Route::post('/', 'store')->middleware($panel('internship.create'))->name('store');
        Route::get('/{link}', 'show')->middleware($panel('internship.read'))->name('show');
        Route::get('/{link}/modifier', 'edit')->middleware($panel('internship.update'))->name('edit');
        Route::put('/{link}', 'update')->middleware($panel('internship.update'))->name('update');
        Route::delete('/{link}', 'destroy')->middleware($panel('internship.delete'))->name('destroy');
    });

    Route::prefix('recherche-stage')->name('internship.')->controller(Admin\InternshipSearchController::class)->group(function () use ($panel) {
        Route::get('/', 'index')->middleware($panel('internship.read'))->name('index');
        Route::get('/export/{format}', 'export')->whereIn('format', ['pdf', 'excel'])->middleware($panel('internship.read'))->name('export');
        Route::post('/masse', 'bulk')->middleware($panel('internship.update|internship.delete'))->name('bulk');
        Route::get('/tableau', 'grid')->middleware($panel('internship.update'))->name('grid');
        Route::put('/tableau', 'updateGrid')->middleware($panel('internship.update'))->name('grid.update');
        Route::get('/nouveau', 'create')->middleware($panel('internship.create'))->name('create');
        Route::get('/doublons', 'duplicates')->middleware($panel('internship.create|internship.update'))->name('duplicates');
        Route::post('/', 'store')->middleware($panel('internship.create'))->name('store');
        Route::get('/{contact}/modifier', 'edit')->middleware($panel('internship.read|internship.update'))->name('edit');
        Route::put('/{contact}', 'update')->middleware($panel('internship.update'))->name('update');
        Route::delete('/{contact}', 'destroy')->middleware($panel('internship.delete'))->name('destroy');
        Route::post('/remarques', 'storeRemark')->middleware($panel('internship_remarks.create'))->name('remarks.store');
        Route::put('/remarques/{remark}', 'updateRemark')->middleware($panel('internship_remarks.update'))->name('remarks.update');
        Route::delete('/remarques/{remark}', 'destroyRemark')->middleware($panel('internship_remarks.delete'))->name('remarks.destroy');
    });

    Route::get('/messages', [Admin\ContactMessageController::class, 'index'])->middleware($panel('messages.read'))->name('messages.index');
    Route::get('/messages/{message}', [Admin\ContactMessageController::class, 'show'])->middleware($panel('messages.read'))->name('messages.show');
    Route::patch('/messages/{message}/non-lu', [Admin\ContactMessageController::class, 'markUnread'])->middleware($panel('messages.read'))->name('messages.unread');
    Route::delete('/messages/{message}', [Admin\ContactMessageController::class, 'destroy'])->middleware($panel('messages.delete'))->name('messages.destroy');

    Route::get('/recommandations', [Admin\RecommendationController::class, 'index'])->middleware($panel('recommendations.read|recommendations.write|recommendations.delete'))->name('recommendations.index');
    Route::post('/recommandations', [Admin\RecommendationController::class, 'store'])->middleware($panel('recommendations.write'))->name('recommendations.store');
    Route::get('/recommandations/{recommendation}/modifier', [Admin\RecommendationController::class, 'edit'])->middleware($panel('recommendations.read|recommendations.write|recommendations.delete'))->name('recommendations.edit');
    Route::put('/recommandations/{recommendation}', [Admin\RecommendationController::class, 'update'])->middleware($panel('recommendations.write'))->name('recommendations.update');
    Route::delete('/recommandations/{recommendation}', [Admin\RecommendationController::class, 'destroy'])->middleware($panel('recommendations.delete'))->name('recommendations.destroy');

    Route::get('/rendez-vous', [Admin\AppointmentController::class, 'index'])->middleware($panel('appointments.read|appointments.write'))->name('appointments.index');
    // Avant « /rendez-vous/{appointment} », qui capturerait « google-agenda ».
    Route::controller(Admin\GoogleCalendarController::class)->prefix('/rendez-vous/google-agenda')->name('appointments.google.')->group(function () use ($panel) {
        Route::post('/connexion', 'redirect')->middleware($panel('appointments.write'))->name('connect');
        Route::get('/retour', 'callback')->middleware($panel('appointments.write'))->name('callback');
        Route::put('/', 'update')->middleware($panel('appointments.write'))->name('update');
        Route::post('/synchroniser', 'sync')->middleware($panel('appointments.write'))->name('sync');
        Route::delete('/', 'disconnect')->middleware($panel('appointments.write'))->name('disconnect');
    });
    Route::put('/rendez-vous/{appointment}/decision', [Admin\AppointmentController::class, 'decide'])->middleware($panel('appointments.write'))->name('appointments.decide');
    Route::delete('/rendez-vous/{appointment}', [Admin\AppointmentController::class, 'destroy'])->middleware($panel('appointments.delete'))->name('appointments.destroy');
    Route::get('/rendez-vous/disponibilites', [Admin\AppointmentController::class, 'editAvailability'])->middleware($panel('appointments.read|appointments.write'))->name('appointments.availability');
    Route::put('/rendez-vous/disponibilites', [Admin\AppointmentController::class, 'updateSettings'])->middleware($panel('appointments.write'))->name('appointments.availability.update');
    Route::get('/rendez-vous/disponibilites/evenements', [Admin\AppointmentController::class, 'events'])->middleware($panel('appointments.read|appointments.write'))->name('appointments.availability.events');
    Route::post('/rendez-vous/disponibilites/plages', [Admin\AppointmentController::class, 'storeRange'])->middleware($panel('appointments.write'))->name('appointments.availability.ranges.store');
    Route::put('/rendez-vous/disponibilites/plages/{kind}/{id}', [Admin\AppointmentController::class, 'updateRange'])->whereNumber('id')->middleware($panel('appointments.write'))->name('appointments.availability.ranges.update');
    Route::post('/rendez-vous/disponibilites/plages/{kind}/{id}/dupliquer', [Admin\AppointmentController::class, 'duplicateRange'])->whereNumber('id')->middleware($panel('appointments.write'))->name('appointments.availability.ranges.duplicate');
    Route::delete('/rendez-vous/disponibilites/plages/{kind}/{id}', [Admin\AppointmentController::class, 'destroyRange'])->whereNumber('id')->middleware($panel('appointments.write'))->name('appointments.availability.ranges.destroy');
    Route::post('/rendez-vous/disponibilites/blocages', [Admin\AppointmentController::class, 'storeBlock'])->middleware($panel('appointments.write'))->name('appointments.availability.blocks.store');
    Route::delete('/rendez-vous/disponibilites/blocages/{block}', [Admin\AppointmentController::class, 'destroyBlock'])->middleware($panel('appointments.write'))->name('appointments.availability.blocks.destroy');
    Route::post('/rendez-vous/disponibilites/fermetures', [Admin\AppointmentController::class, 'toggleClosure'])->middleware($panel('appointments.write'))->name('appointments.availability.closures.toggle');

    Route::get('/pages', [Admin\PageController::class, 'index'])->middleware($panel('pages.read|pages.write'))->name('pages.index');
    Route::put('/pages', [Admin\PageController::class, 'update'])->middleware($panel('pages.write'))->name('pages.update');

    Route::get('/audits-qualite', Admin\QualityAuditController::class)->middleware($panel('seo.read|seo.write'))->name('quality-audits');
    Route::get('/completude', Admin\ContentAuditController::class)->middleware($panel('seo.read|seo.write'))->name('content-audit');
    Route::get('/referencement', [Admin\SeoController::class, 'edit'])->middleware($panel('seo.read|seo.write'))->name('seo.edit');
    Route::put('/referencement', [Admin\SeoController::class, 'update'])->middleware($panel('seo.write'))->name('seo.update');

    Route::get('/statistiques', Admin\StatisticsController::class)->middleware($panel('stats.read'))->name('statistics');
    Route::get('/statistiques/export', [Admin\StatisticsController::class, 'export'])->middleware($panel('stats.read'))->name('statistics.export');

    Route::get('/maintenance', [Admin\MaintenanceController::class, 'edit'])->middleware($panel('maintenance.read|maintenance.manage'))->name('maintenance.edit');
    Route::put('/maintenance', [Admin\MaintenanceController::class, 'update'])->middleware($panel('maintenance.manage'))->name('maintenance.update');

    Route::get('/file-attente', [Admin\WaitingRoomController::class, 'edit'])->middleware($panel('waiting_room.read|waiting_room.manage'))->name('waiting-room.edit');
    Route::put('/file-attente', [Admin\WaitingRoomController::class, 'update'])->middleware($panel('waiting_room.manage'))->name('waiting-room.update');
    Route::post('/file-attente/admettre', [Admin\WaitingRoomController::class, 'admitAll'])->middleware($panel('waiting_room.manage'))->name('waiting-room.admit');

    // Comptes : consultation par les admins ; création, modification et suppression
    // par les super-admins, ou par les bots autorisés pour les contributeurs (voir UserController).
    Route::resource('utilisateurs', Admin\UserController::class)
        ->except('show')->parameters(['utilisateurs' => 'user'])
        ->middlewareFor('index', $panel('users.read|users.write|users.delete'))
        ->middlewareFor(['create', 'store', 'edit', 'update'], $panel('users.write'))
        ->middlewareFor('destroy', $panel('users.delete'));
    Route::delete('/utilisateurs/{user}/double-authentification', [Admin\UserController::class, 'resetTwoFactor'])->name('utilisateurs.two-factor.reset');

    Route::prefix('import-export')->name('transfer.')->controller(Admin\TransferController::class)->group(function () use ($panel) {
        Route::get('/', 'index')->middleware($panel('content.export|content.import'))->name('index');
        Route::post('/export', 'export')->middleware($panel('content.export'))->name('export');
        Route::get('/modele', 'example')->middleware($panel('content.import'))->name('example');
        Route::post('/simulation', 'preview')->middleware($panel('content.import'))->name('preview');
        Route::post('/import', 'import')->middleware($panel('content.import'))->name('import');
        Route::delete('/import', 'cancel')->middleware($panel('content.import'))->name('cancel');
    });
});

/*
|--------------------------------------------------------------------------
| Rédaction d'articles : administrateurs et contributeurs
|--------------------------------------------------------------------------
| Les droits fins (modifier, publier, valider, supprimer) sont vérifiés par
| App\Policies\ArticlePolicy.
*/

Route::middleware(['auth', 'can:write-articles'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('articles', Admin\ArticleController::class);
    Route::post('/articles/{article}/valider', [Admin\ArticleController::class, 'approve'])->name('articles.approve');
    Route::get('/articles/{article}/versions', [Admin\ArticleRevisionController::class, 'index'])->name('articles.revisions.index');
    Route::get('/articles/{article}/versions/{revision}', [Admin\ArticleRevisionController::class, 'show'])->name('articles.revisions.show');
    Route::post('/articles/{article}/versions/{revision}/restaurer', [Admin\ArticleRevisionController::class, 'restore'])->name('articles.revisions.restore');
    Route::post('/articles/{article}/apercu', [Admin\ArticleController::class, 'sharePreview'])->name('articles.preview.store');
    Route::delete('/articles/{article}/apercu', [Admin\ArticleController::class, 'revokePreview'])->name('articles.preview.destroy');
    Route::post('/articles/{article}/renvoyer', [Admin\ArticleController::class, 'requestChanges'])->name('articles.request-changes');
});

Route::middleware(['auth', 'can:use-editor'])->prefix('admin')->name('admin.')->group(function () {
    // Outils de l'éditeur : illustrations et conversions visuel ⇄ Markdown
    Route::post('/uploads/image', Admin\EditorUploadController::class)
        ->middleware('throttle:60,1')
        ->name('uploads.image');
    Route::post('/uploads/image-url', Admin\EditorImageUrlController::class)
        ->middleware('throttle:120,1')
        ->name('uploads.image-url');
    Route::post('/editeur/vers-markdown', [Admin\EditorConversionController::class, 'toMarkdown'])
        ->middleware('throttle:120,1')->name('editor.to-markdown');
    Route::post('/editeur/vers-blocs', [Admin\EditorConversionController::class, 'toBlocks'])
        ->middleware('throttle:240,1')->name('editor.to-blocks');
});

require __DIR__.'/auth.php';
