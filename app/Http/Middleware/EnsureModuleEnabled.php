<?php

namespace App\Http\Middleware;

use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Route d'un module désactivé (publique ou d'administration) : 404. */
class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        // Nom d'origine (les routes anglaises sont renommées par SetLocaleFromUrl).
        $name = $request->route()?->getName();
        $original = ($request->route()?->defaults['_locale'] ?? null) === 'en' ? 'en.'.$name : $name;

        foreach (Modules::forRouteAll($original) as $module) {
            abort_if(Modules::disabled($module), 404);
        }

        return $next($request);
    }
}
