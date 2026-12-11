<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArticleFileController;
use App\Http\Controllers\BackgroundController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectFileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pages publiques traduites
|--------------------------------------------------------------------------
| Enregistrées deux fois par routes/web.php : en français (sans préfixe) et en
| anglais (préfixe /en, noms « en.* »). route('x') renvoie automatiquement
| l'adresse anglaise quand la langue active est l'anglais (LocalizedUrlGenerator).
| Chaque page est protégée par le middleware "page:{clé}" : si la page est
| privée, seuls les administrateurs connectés peuvent y accéder.
*/

// Page de statut publique (hors maintenance et file d'attente).
Route::get('/statut', [\App\Http\Controllers\StatusController::class, 'show'])->name('status');
// Liens recruteur : page de synthèse personnalisée et suivie (lien secret, jamais indexée).
Route::prefix('r/{token}')->where(['token' => '[A-Za-z0-9]{40}'])->name('recruiter.')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [\App\Http\Controllers\RecruiterController::class, 'show'])->name('show');
    Route::post('/duree', [\App\Http\Controllers\RecruiterController::class, 'duration'])->name('duration');
    Route::get('/cv', [\App\Http\Controllers\RecruiterController::class, 'cv'])->name('cv');
});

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
Route::post('/terminal/commande-cachee', [\App\Http\Controllers\TerminalController::class, 'secret'])->middleware('throttle:30,1')->name('terminal.secret');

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
    Route::controller(ContactController::class)->prefix('/contact/verification/superviseur/mobile')->name('contact.supervise.mobile')->group(function () {
        Route::post('/', 'mobile')->middleware('throttle:10,10');
        Route::get('/', 'mobileStatus')->middleware('throttle:60,1')->name('.status');
        Route::get('/reprise', 'mobileResume')->name('.resume');
        Route::delete('/', 'mobileCancel')->name('.cancel');
    });
    Route::post('/contact/verification/renvoyer', [ContactController::class, 'resend'])
        ->middleware('throttle:5,10')
        ->name('contact.resend');
});
