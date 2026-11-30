<?php

namespace App\Routing;

use Illuminate\Routing\UrlGenerator;

/**
 * En anglais, route('projects.show', …) renvoie l'adresse de la route « en.projects.show »
 * (/en/projets/…) quand elle existe : les vues n'ont pas à connaître la langue.
 * route('fr:projects.show') force la version française (sélecteur de langue).
 */
class LocalizedUrlGenerator extends UrlGenerator
{
    public function route($name, $parameters = [], $absolute = true)
    {
        if (is_string($name)) {
            if (str_starts_with($name, 'fr:')) {
                $name = substr($name, 3);
            } elseif (app()->getLocale() === 'en' && ! str_starts_with($name, 'en.') && $this->routes->getByName('en.'.$name)) {
                $name = 'en.'.$name;
            }
        }

        return parent::route($name, $parameters, $absolute);
    }
}
