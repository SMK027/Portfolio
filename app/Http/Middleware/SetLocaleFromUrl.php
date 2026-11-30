<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Langue du site déduite de l'adresse : /en/… en anglais, sinon français.
 * Les routes anglaises (« en.* ») reprennent leur nom français pour la requête
 * en cours : routeIs(), statistiques et succès fonctionnent à l'identique.
 */
class SetLocaleFromUrl
{
    public const LOCALES = ['fr', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $name = $route?->getName();

        if ($name !== null && str_starts_with($name, 'en.')) {
            $route->setAction(array_merge($route->getAction(), ['as' => Str::after($name, 'en.')]));
            $route->defaults('_locale', 'en');
            $locale = 'en';
        } else {
            $locale = 'fr'; // langue principale du site (indépendante de APP_LOCALE)
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    /** La requête courante est-elle servie en anglais ? */
    public static function isEnglish(): bool
    {
        return app()->getLocale() === 'en';
    }

    /**
     * Adresse de la page courante dans une autre langue (null si la page n'est pas traduite).
     */
    public static function alternateUrl(Request $request, string $locale): ?string
    {
        $route = $request->route();
        $name = $route?->getName();
        if (! $name || ! app('router')->has('en.'.$name) || \App\Support\Modules::disabled('anglais')) {
            return null;
        }

        $target = $locale === 'en' ? 'en.'.$name : $name;
        $query = $request->query();

        return app('url')->toRoute(app('router')->getRoutes()->getByName($target), $route->parameters(), true)
            .($query ? '?'.http_build_query($query) : '');
    }
}
