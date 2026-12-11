# Portfolio

Portfolio personnel construit sur Laravel 13 (Blade, Alpine.js, Tailwind CSS), avec un back-office complet.

## Fonctionnalités

**Site public** (responsive mobile / PC)
- **Accueil** : présentation (photo, accroche, texte « À propos », liens, CV), aperçus des compétences, projets et articles
- **Formations**, **Diplômes**, **Certifications**, **Compétences**
- **Projets** classés par thèmes (cartes avec image de fond). Chaque projet a un titre, une date, une description mise en forme avec l'éditeur de texte (comme les articles), des liens et dépôts GitHub, des fichiers (images en carrousel, PDF, Word, Excel, PowerPoint, LibreOffice, ZIP), une miniature, des compétences et des thèmes
- **Veille technologique** : articles épinglés en tête, puis triés du plus récent au plus ancien. Chaque article a un auteur, des co-auteurs, des thèmes, une miniature, des pièces jointes (images en carrousel, documents à télécharger, comme pour les projets) et un contenu mis en forme avec [Editor.js](https://github.com/codex-team/editor.js) (titres, listes, citations, code, tableaux, images, vidéos, couleurs, surlignage, alignement). Un article publié affiche une barre de progression de lecture et propose des réactions emoji anonymes (👍 ❤️ 🔥 💡 🎉) : une par emoji et par visiteur, reconnu par une empreinte hachée (IP + navigateur), sans cookie.
- **Contact** : nom, prénom, e-mail, objet, message et consentement obligatoire. Le formulaire est protégé par Google reCAPTCHA v3, un champ piège et une limite de débit. Chaque message est enregistré en base et notifié par e-mail
- **Messages reçus** (panel) : recherche (nom, e-mail, objet, contenu), filtres « lus / non lus » et par période, action « Marquer comme non lu » pour garder un message à traiter.

**Import / export** (*Administration → Import / export*) :
- **Export** : JSON de tout ou partie du contenu (présentation, pages, thèmes, compétences, formations, expériences, diplômes, certifications, loisirs, projets, articles, annonces, recommandations rédigées). Il sert de sauvegarde ou de base de migration.
- **Import** en deux temps : une simulation détaille ce qui sera créé, mis à jour ou ignoré, puis l'import est confirmé. Un élément déjà présent (même slug, même titre…) est mis à jour et non dupliqué ; relancer un import est donc sans risque.
- **Format souple** (voir le **fichier modèle** téléchargeable) :
  - dates `2024`, `2024-09` ou `2024-09-15`, la précision étant déduite du format ;
  - thèmes et compétences désignés par leur nom, et créés s'ils manquent ;
  - auteurs désignés par leur e-mail ;
  - contenu d'article en HTML (`content_html`) accepté et converti en blocs Editor.js, avec récupération possible des images distantes.
- **Non inclus** : les fichiers (photos, images de fond, badges, pièces jointes), les invitations à recommandation encore en attente (liens personnels), les réactions aux articles, l'historique des téléchargements du CV et les réglages de notifications.

**Éditeur visuel ou Markdown** (articles, projets et missions des expériences) : un sélecteur permet d'écrire avec l'éditeur visuel (Editor.js) ou en Markdown (GitHub Flavored Markdown), avec une barre de mise en forme et un aperçu en direct.
- Le contenu est converti automatiquement à chaque changement d'éditeur ; le choix d'éditeur et le texte Markdown saisi sont conservés.
- Le contenu est toujours enregistré au même format (blocs Editor.js), ce qui garantit un rendu identique sur le site quel que soit l'éditeur.
- Ce que Markdown ne sait pas exprimer (couleurs, surlignage, soulignement, alignement, options d'image, avertissements, vidéos) apparaît en HTML dans le Markdown et n'est jamais perdu. La conversion aller-retour est testée sur tous les types de blocs.

**Éditeur de texte (Editor.js)** : le contenu collé est conservé.
- Images collées (balise `<img>`, capture en base64, lien direct) : elles sont récupérées et hébergées sur le site. Le téléchargement est protégé contre les requêtes vers le réseau interne (SSRF).
- Vidéos intégrées (`<iframe>` YouTube, Vimeo, CodePen) : elles deviennent des blocs vidéo ; les autres iframes deviennent un lien.
- Listes imbriquées : leur structure est conservée.
- Galerie d'un projet ou d'un article : le bouton « Insérer dans le texte » place une image déjà envoyée dans le contenu.

**Annonces** : des bandeaux s'affichent sous le menu, sur toutes les pages publiques (recherche de stage ou d'alternance, disponibilité, actualité…). Depuis *Administration → Annonces*, chaque annonce se règle ainsi :
- titre, message et style (mise en avant, recherche / disponibilité, information, important) ;
- lien facultatif avec un bouton ;
- période de diffusion (début et fin programmables) et ordre d'affichage ;
- masquage possible par le visiteur. Une annonce masquée réapparaît si vous la modifiez.

**Application installable (PWA)** : le site peut être installé sur mobile ou ordinateur. Le manifeste est `/manifest.webmanifest`. Les icônes sont générées à partir de la photo de présentation, ou à défaut des initiales.
- Le service worker (`public/sw.js`) charge les pages depuis le réseau d'abord. Une page déjà lue, un article de veille notamment, reste consultable hors connexion. Sinon, la page `/hors-ligne` liste les pages disponibles.
- Les fichiers compilés et les images sont mis en cache.
- Ne sont jamais mis en cache : administration, connexion, CV, formulaires et liens personnels.
- Les personnes connectées n'utilisent pas le service worker, et leur cache est vidé : aucune page privée ne reste sur l'appareil.
- Pour forcer le renouvellement des caches, changez `VERSION` dans `public/sw.js`.

**Machine SSH** (*Comptes et sécurité → Machine SSH*, super-administrateurs) : une machine Linux bac à sable, isolée et bridée, déployée à part (`sandbox/`, voir [sandbox/README.md](sandbox/README.md)).
- Le panel règle l'accès public (port SSH et terminal web) et l'accès internet. Il gère un compte invité, dont le mot de passe est affiché sur la page publique, et des comptes nominatifs avec expiration.
- Il affiche l'état (processeur, mémoire, espace disque par compte, sessions) et permet de fermer des sessions, de redémarrer et de réinitialiser la machine, ainsi que de mettre à jour ses paquets.
- **Accès** : horaires d'ouverture (jours et plage horaire, y compris à cheval sur minuit) et ouverture temporaire pour une démo. Internet peut se couper automatiquement après N minutes.
- **Ressources et limites**, appliquées sans redémarrage : processeur, mémoire et processus de la machine ; par compte, processus, mémoire, taille des fichiers et quota disque ; nombre de connexions.
- **Maintenance automatique** :
  - message d'accueil modifiable ;
  - réinitialisation chaque nuit ou chaque lundi, en restaurant une sauvegarde de référence ;
  - nouveau mot de passe invité chaque nuit ou chaque lundi.
- **Échecs de connexion regroupés par adresse IP** (24 h, 7 j ou 30 j) : nombre, identifiants tentés, motifs, période, et bouton « Bannir » qui pré-remplit le bannissement manuel. Le journal détaillé masque les échecs par défaut.
- **Historique des connexions** relevé chaque minute. Les IP sont effacées après 3 mois et les lignes supprimées après 13 mois.
- **Alertes Discord** (événement « Machine SSH ») : machine arrêtée, agent injoignable, quota saturé, rafale de connexions refusées, réinitialisation planifiée.
- Sauvegardes et restaurations des dossiers personnels : manuelles ou automatiques chaque nuit, téléchargeables.
- La page publique `/machine-ssh` est privée par défaut. Elle donne la commande SSH et un terminal dans le navigateur. Le terminal propose le plein écran, le copier-coller (Ctrl+Maj+C / Ctrl+Maj+V), une barre de touches sur mobile et un compte à rebours avant la fermeture pour inactivité.
- **Comptes de gestion (root)** : chaque super-administrateur peut créer un compte `adm-…`, authentifié par clé SSH uniquement, sur un port dédié toujours ouvert (2224). Le compte est retiré automatiquement s'il perd ce rôle. Les connexions sont journalisées et signalées sur Discord.
- **Session jetable** (option) : sans compte, un compte temporaire est créé à la connexion au terminal web puis supprimé avec son dossier à la déconnexion.
- **Défis Linux** : chaque nouveau compte reçoit `~/defis` (fichier caché, `grep`, permissions, `find`, pipes). La commande `defis` suit la progression et vérifie les réponses.
- Le mode `/terminal` du portfolio propose une commande `ssh` qui ouvre la machine.

**Mode terminal** (`/terminal`) : le portfolio parcouru en ligne de commande. On l'ouvre par le lien « >_ terminal » du pied de page, ou par la touche ² (ou `) sur une page publique, hors champ de saisie.
- Commandes : `help`, `ls`, `cd`, `cat`, `open`, `whoami`, `contact`, `cv`, `neofetch`… avec complétion par Tab et historique (↑/↓).
- Le contenu suit la visibilité des pages. La page n'est pas indexée.
- Évitez ² et ` dans les combinaisons d'easter eggs : ces touches ouvrent le terminal.

**Recommandations** (*Échanges → Recommandations*) : créez une invitation par personne sollicitée (tuteur, enseignant, collègue…) et transmettez-lui le lien personnel `/recommandation/…`, qui peut avoir une date d'expiration.
- L'auteur rédige sa recommandation (nom, poste, entreprise, relation, lien, texte) et donne son accord de publication. Il peut la modifier tant qu'elle n'est pas publiée.
- Vous relisez puis publiez ou refusez. Une recommandation « mise en avant » apparaît aussi sur l'accueil (trois au plus).
- La page publique `/recommandations` est privée par défaut : rendez-la publique dans *Pages & visibilité*.
- Chaque envoi peut être notifié sur Discord. Autorisations bot : `recommendations.read|write|delete`.

**Visibilité des pages** : chaque page peut être rendue privée depuis *Administration → Pages & visibilité*. Une page privée :
- disparaît du menu et renvoie une erreur 404 aux visiteurs ;
- reste visible, avec un cadenas, pour les administrateurs connectés.

Les fichiers de projets sont servis par l'application et suivent la visibilité de la page « Projets ». Vous pouvez aussi renommer les pages, les réordonner et modifier leur introduction.

**Référencement** : *Administration → Référencement* permet de désindexer tout le site. Les pages reçoivent alors une balise `noindex` et toutes les réponses l'en-tête `X-Robots-Tag: noindex, nofollow`. Le `robots.txt`, généré dynamiquement, bloque les images publiques (`/storage/`) mais laisse les pages explorables, pour que les moteurs lisent la consigne et retirent les pages déjà indexées. L'administration et la connexion ne sont jamais indexées.

**Notifications Discord** (*Comptes et sécurité → Notifications Discord*, super-administrateurs) : un webhook de salon reçoit les événements choisis. Ce sont les nouveaux messages de contact, les demandes de rendez-vous, les téléchargements du CV avec un code, les recommandations à modérer, la découverte des easter eggs, les bannissements d'IP et les connexions à l'administration.
- L'URL du webhook est chiffrée en base. Elle n'est jamais placée dans la file d'attente et n'est plus affichée une fois enregistrée. Seules les adresses `https://discord.com/api/webhooks/…` sont acceptées.
- L'envoi passe par la file d'attente, avec 3 tentatives. Un échec n'empêche jamais l'action du visiteur.
- Les mentions (`@everyone`…) sont désactivées. Un bouton envoie un message de test.

**Statistiques de visite** (*Site → Statistiques*), à usage statistique uniquement : pages vues, visiteurs, visites, nouveaux / récurrents, temps moyen par visite et par page, pays, type d'appareil, navigateur, système, pages les plus vues, sites d'origine et détail des dernières pages vues (avec IP, visibles des seuls administrateurs).
- cookie propre au site `pv_vid` (13 mois) pour reconnaître un visiteur qui revient, cookie de visite `pv_sid` (30 min d'inactivité) ; temps de lecture mesuré quand la page est visible et envoyé en la quittant ;
- pays, région et ville (approximatifs, centre de la ville au mieux) déduits de bases locales (DB-IP City/Country Lite via `geoip2/geoip2`, CC BY 4.0, `php artisan portfolio:geoip-update`, mise à jour mensuelle automatique) : aucune IP envoyée à un tiers ;
- IP effacées après 3 mois, données supprimées après 13 mois ; robots, personnes connectées et navigateurs DNT / GPC ignorés. Autorisation bot : `stats.read` (sans les IP).
- **RGPD** : ces données sont personnelles ; mentionnez cette mesure d'audience (finalité, durées, cookies, droit d'opposition) dans vos mentions légales.

**Recherche** : bouton loupe, Ctrl+K / ⌘K ou « / » sur le site public ; articles publiés, projets, thèmes, compétences, parcours et certifications. Seules les pages publiques sont fouillées, pour tout le monde (administrateurs compris).

**CV** (*Présentation*) : le fichier PDF est stocké hors du dossier public et servi par `/cv`. La case « Autoriser le téléchargement du CV » permet de le bloquer : le bouton disparaît et le lien ne répond plus ; l'aperçu reste disponible dans le panel. Page de résultats : `/recherche?q=…`.

**Codes d'accès au CV** : chaque téléchargement avec un code est consigné (date, pays et ville approximatifs, appareil, navigateur). Le lien « Historique » de la liste des codes l'affiche. Vous savez ainsi quel destinataire a ouvert le CV, et quand. Les IP, visibles des seuls administrateurs, sont effacées après 3 mois.

**Menus** : le site public regroupe ses pages en sous-menus (*Parcours* : formations, expériences, diplômes, certifications, compétences, loisirs ; *Contact* : contact, rendez-vous ; Projets et Veille en accès direct), à modifier dans `Page::NAV_GROUPS`. Le panel range ses sections en groupes repliables (Parcours, Réalisations, Veille, Échanges, Site, Comptes et sécurité) définis dans `PanelSections::GROUPS` ; le groupe de la page en cours s'ouvre et l'état est mémorisé.

**Mode sombre** : bouton dans l'en-tête du site public (par défaut, le réglage de l'appareil ; choix mémorisé dans le navigateur).

**Articles — relecture et historique** :
- *Lien de relecture* (consultation d'un brouillon → « Lien de relecture ») : lien secret valable 24 h, 7 ou 30 jours pour faire relire un brouillon sans compte ; révocable, régénérable ;
- *Historique* : une version à chaque modification du titre, du résumé ou du contenu (panel, API, restauration), 50 conservées ; comparaison ligne à ligne et restauration.

**Projets — dépôts GitHub** : chaque lien `github.com/propriétaire/dépôt` affiche description, étoiles, forks, langage, licence et dernière activité (API GitHub, cache 12 h rafraîchi toutes les 6 h). `GITHUB_TOKEN` (facultatif) relève la limite de 60 requêtes par heure.

**Rendez-vous** (*Site → Rendez-vous*, page publique `/rendez-vous`, privée par défaut) :
- disponibilités dans un calendrier (FullCalendar) : glisser sur la grille pour ajouter une plage « chaque semaine » ou « ce jour uniquement », déplacer / étirer pour modifier, cliquer pour supprimer, cliquer sur une date pour fermer la journée ; réglages : durée, délai de prévenance, horizon, lieu et sujets ;
- le visiteur choisit un créneau libre et reçoit un accusé avec lien d'annulation ; vous êtes notifié ;
- vous confirmez (avec un message, ex. lien de visio — invitation `.ics` jointe) ou refusez ; double réservation impossible ;
- **rappels par e-mail** des rendez-vous confirmés : la veille (24 h avant, avec l'invitation `.ics`) et 1 h avant, avec le message de confirmation (ex. lien de visio) et le lien d'annulation ; chacun activable dans les réglages. Un rendez-vous confirmé tardivement ne reçoit pas de rappel redondant ;
- **horaires bloqués** (glisser sur la grille → « Bloquer ce créneau ») : rendez-vous pris par un autre moyen (e-mail, téléphone…) ou modification de dernière minute ; aucun créneau n'y est proposé ;
- **blocage ou fermeture d'un jour avec des rendez-vous prévus** : ils sont listés avant confirmation ; une fois confirmé, ils sont annulés et chaque visiteur reçoit un e-mail l'invitant à réserver un nouveau créneau (message facultatif joint) ;
- autorisations bot : `appointments.read`, `appointments.write`, `appointments.delete`.

**SEO et performances** :
- `sitemap.xml` liste les pages publiques, les projets, les thèmes et les articles publiés (vide quand le site est désindexé) ; le `robots.txt` y renvoie ;
- chaque page publique porte une URL canonique, les balises Open Graph et Twitter, et des données structurées JSON-LD (`Person` sur l'accueil, `BlogPosting` sur les articles) ;
- les images envoyées (photo, badges, couvertures, images des projets et articles, images de l'éditeur, y compris ajoutées par URL) sont **redimensionnées** (1920 px maximum sur le côté le plus long), **orientées** selon leurs données EXIF et **converties en WebP** ; les GIF (animations) et les images que la conversion n'allégerait pas sont conservés tels quels. Les images déjà en ligne ne sont pas modifiées ;
- les images hors écran et les vidéos intégrées sont chargées à la demande (`loading="lazy"`), l'image principale de chaque page est prioritaire (`fetchpriority="high"`) ; les polices ne bloquent plus l'affichage ; les scripts sont des modules (différés) et Editor.js n'est chargé que dans l'éditeur ;
- Apache compresse les réponses texte et met en cache les assets versionnés (`/build/assets/`, 1 an) et les fichiers publics (`/storage/`, 7 jours).

**Maintenance** : *Administration → Maintenance* met le site en maintenance, avec une date de désactivation automatique et un motif, tous deux facultatifs. Les visiteurs voient alors une page de maintenance (motif, date de retour, compte à rebours) à la place des pages et des fichiers. Elle est renvoyée avec un **statut HTTP 200** pour ne pas fausser la surveillance de disponibilité. Les administrateurs connectés continuent de naviguer et de modifier le site, et la page de connexion reste accessible. Les collaborateurs (contributeurs) conservent l'accès au panel d'administration pour la rédaction d'articles (avec leurs pièces jointes et « Mon compte ») ; le site public leur reste masqué.

**E-mails tolérants aux pannes** : une panne SMTP, une configuration `MAIL_*` invalide ou un compte de messagerie désactivé ne bloquent jamais le site. Dans ce cas :
- les messages de contact restent enregistrés et consultables dans l'admin, avec la mention « E-mail non envoyé » ;
- la réinitialisation de mot de passe affiche un message au lieu d'une erreur ;
- un délai SMTP court (`MAIL_TIMEOUT`) évite les pages bloquées ;
- le tableau de bord signale la dernière erreur d'envoi, et un bouton « Tester l'envoi d'e-mails » (page Messages) permet de vérifier la configuration.

**Rôles**
| Rôle | Droits |
|---|---|
| Super-administrateur | Tout, y compris la gestion des comptes |
| Administrateur | Gestion du contenu, accès aux pages privées |
| Contributeur | Accès à la rédaction d'articles uniquement : consulte tous les articles (brouillons compris), modifie ceux dont il est auteur ou co-auteur, crée des brouillons et les soumet à validation |

**Auteur des articles** : l'auteur principal peut être n'importe quel compte actif (personne, bot ou compte de service) ; les co-auteurs, qui obtiennent le droit de modifier l'article, sont toujours des personnes. Peuvent le changer :
- les administrateurs ;
- un contributeur, pour les articles dont il est l'auteur principal : il reste alors co-auteur ;
- les bots et les clients API disposant de l'autorisation `articles.write` (champs `author` et `coauthors` de l'API ; `author` accepte l'e-mail ou l'identifiant du compte).

Dans le formulaire, l'auteur et les co-auteurs se choisissent par auto-complétion (nom, identifiant ou e-mail).

**Supervision des opérations** (plateforme de supervision centralisée, package `leofranz/supervision-client`) : quand un compte personnel, un contributeur ou un bot tente une opération pour laquelle il n'est pas habilité (consulter, créer, modifier, supprimer…), un superviseur peut la valider avec son identifiant et son code PIN (4 à 12 chiffres) :
- les superviseurs, leurs affectations et les opérations qu'ils peuvent valider sont gérés sur la plateforme centrale, commune à toutes les applications ; le catalogue des opérations (`ServicePermissions::catalog()`) lui est déclaré à chaque synchronisation ;
- l'identifiant et le PIN sont vérifiés par l'API de la plateforme, opération par opération ; si elle est injoignable, sur la copie locale synchronisée toutes les 5 min (`storage/app/private/supervision`, 7 jours au plus), les validations locales étant remontées ensuite ;
- la requête (champs et fichiers) est mise en attente 15 min en session, puis rejouée automatiquement ; le bypass est à usage unique, valable 2 min, limité à cette opération et jamais conservé en session ;
- aucun bypass ne permet de modifier un compte autre qu'un contributeur ; sans superviseur habilité, l'opération est simplement refusée ; 5 PIN erronés verrouillent l'identifiant 15 min ; validations et échecs au journal d'activité (et au journal central).

Un superviseur peut aussi **scanner son badge** (`SV:…`) dans le champ identifiant : le PIN n'est alors pas demandé, y compris en mode secours (copie locale chiffrée). Il peut enfin **valider sur mobile** : on saisit seulement son identifiant, il approuve par empreinte ou visage dans l'application *Supervision*, et l'opération reprend automatiquement (pas de mode secours : la plateforme doit répondre ; `SUPERVISION_MOBILE=false` retire l'option). L'état de la plateforme et de la copie locale figure sur la page *Diagnostic* ; l'événement Discord « Supervision » alerte quand la copie locale devient absente ou expirée, puis quand elle est rétablie (contrôle toutes les 15 min).

Configuration : `SUPERVISION_URL`, `SUPERVISION_KEY` (clé d'API de l'application sur la plateforme), `SUPERVISION_TIMEOUT`, `SUPERVISION_FALLBACK`, `SUPERVISION_FALLBACK_MAX_AGE`, `SUPERVISION_SCHEDULE` ; `php artisan supervision:sync` et `php artisan supervision:status`. Le package provient d'un dépôt Git privé : indiquer dans `.env` le chemin de la clé de déploiement (`SUPERVISION_SSH_KEY=/home/debian/.ssh/deploy_supervision`), ou le socket d'un agent SSH.

**Double authentification** (*Mon compte → Double authentification*, comptes humains uniquement — jamais les bots ni les comptes de service) :
- **clés de sécurité** (WebAuthn / FIDO2 : YubiKey, Titan, empreinte ou visage de l'appareil…) et/ou **application d'authentification** (codes TOTP à 6 chiffres : Google Authenticator, Authy, 1Password…) ;
- à l'activation du premier facteur, 8 **codes de secours** à usage unique sont affichés une seule fois (seules leurs empreintes sont conservées) ; ils peuvent être régénérés ;
- à la connexion, le mot de passe est vérifié puis le second facteur demandé, **avant** l'ouverture de la session ; 5 erreurs bloquent l'étape 5 minutes ; tout est journalisé ;
- désactiver un facteur ou régénérer les codes demande le mot de passe actuel ; un super-administrateur peut réinitialiser la double authentification d'un compte (*Comptes → Modifier*) ;
- les clés de sécurité exigent le HTTPS (ou `localhost` en développement) et sont liées au nom de domaine du site.
- **connexion directe par clé** (administrateurs, super-administrateurs et personnel) : bouton « Se connecter avec une clé de sécurité » sur la page de connexion, sans mot de passe. La clé doit vérifier l'utilisateur (PIN, empreinte ou visage) : cela vaut double authentification. Les clés « résidentes » (passkeys) proposent le compte d'elles-mêmes ; sinon, saisir l'e-mail avant de cliquer. Les contributeurs utilisent toujours mot de passe + second facteur.

**Comptes « Personnel »** (*Comptes → Nouveau compte*, rôle « Personnel », gérés par les super-administrateurs uniquement) : comptes **humains** aux habilitations limitées, comme les bots :
- connexion par mot de passe, double authentification (application ou clé) et connexion directe par clé de sécurité ; page « Mon compte » ;
- le compte ne voit dans le panel que les sections cochées dans ses autorisations (mêmes autorisations que les bots : consulter, modifier, supprimer…) ; sans autorisation, il arrive sur une page d'information ;
- **désactivation programmée** (facultative) : à la date et l'heure choisies, la connexion est refusée et toute session ouverte est coupée à la requête suivante ; une tâche planifiée (chaque minute) marque ensuite le compte « désactivé » dans le journal d'activité. Sans date, le compte n'est jamais désactivé automatiquement. La case « Compte actif » permet aussi de le désactiver ou de le réactiver à tout moment ;
- **avertissements** : la personne est prévenue par e-mail quelques jours avant la désactivation (`STAFF_DEACTIVATION_WARNING_DAYS`, 3 par défaut, 0 pour ne jamais prévenir ; renvoyé si la date change), et les super-administrateurs reçoivent un e-mail le jour où le compte est désactivé ;
- un membre du personnel autorisé sur les comptes ne gère que des contributeurs, comme un bot.

**Comptes de service, bots et API** (*Sécurité → Comptes de service et bots*, super-administrateurs uniquement) :
- un compte de service n'accède jamais au panel : il utilise l'API `/api/v1` avec des **codes d'application** (`Authorization: Bearer pfs_…`) ;
- un **bot** se connecte au panel sur `/login/bot` (ou `…/bot` sous l'adresse de connexion personnalisée) avec un code d'application (jamais par mot de passe). Il ne voit que les sections couvertes par ses autorisations (menu « Sections autorisées »), n'a pas de page « Mon compte » et n'utilise pas l'API. Il garde l'accès au panel pendant une maintenance ; avec l'autorisation « Accéder aux pages publiques pendant une maintenance » (`maintenance.bypass`), il voit aussi le site public (hors pages privées) ;
- chaque code a un intitulé ; il n'est affiché qu'une fois, et seule son empreinte SHA-256 est conservée. Un code peut être **désactivé / réactivé**, ou **supprimé définitivement** en cas de compromission. L'effet est immédiat : l'API le refuse et toute session de bot ouverte avec ce code est coupée dès la requête suivante (de même si le compte est désactivé) ;
- chaque compte reçoit des autorisations précises, section par section du menu : **consulter**, **modifier** et **supprimer** pour la présentation, les formations, expériences, diplômes, certifications, compétences, loisirs, thèmes, projets, articles (plus « publier »), annonces, messages, pages, référencement, maintenance et comptes, ainsi que l'export et l'import. Toute requête hors autorisation est refusée et journalisée ;
- avec la seule consultation, les formulaires s'affichent en lecture seule et les boutons de création et de suppression sont masqués. Un bot autorisé sur les comptes ne gère que des **contributeurs** : il ne peut ni créer, ni modifier, ni supprimer un administrateur ;
- les autorisations marquées « bots uniquement » (sections sans route d'API) sont sans effet pour un compte de service ;
- l'API est limitée à 120 requêtes par minute et par code. La documentation des routes se trouve dans la page des comptes de service.

**Adresse de connexion** (*Sécurité → Adresse de connexion*, super-administrateurs, mot de passe actuel exigé) : remplace `/login` par une adresse choisie (ex. `/acces-prive`). Elle s'applique à toutes les connexions au panel : mot de passe, clé de sécurité (`…/cle`) et bots (`…/bot`) ; l'API `/api/v1` n'est pas concernée. Une fois l'adresse personnalisée, l'ancienne répond 404, le lien « Espace administrateur » disparaît du site et de la page de maintenance, et les pages du panel répondent 404 aux visiteurs non connectés au lieu de rediriger vers la connexion. Les adresses déjà utilisées par le site sont refusées. Le changement est journalisé et, en production, le cache des routes est reconstruit automatiquement. Adresse oubliée :

```bash
docker compose exec app php artisan portfolio:login-path           # affiche l'adresse
docker compose exec app php artisan portfolio:login-path --reset   # rétablit /login
```

**Bannissement des adresses IP** (fail2ban, *Sécurité → Adresses IP bannies*, super-administrateurs) : après **3 échecs de connexion en 15 minutes** depuis une même adresse IP (mot de passe, clé de sécurité, code de bot ou second facteur), cette adresse est bannie de **tout le site, API comprise**, pendant **45 minutes** (réponse 403 avec en-tête `Retry-After`). Une connexion réussie remet le compteur à zéro. Les super-administrateurs voient les bannissements en cours, peuvent les **lever** ou les **modifier** (date de fin, sans date de fin, motif) et **bannir une adresse manuellement** (IPv4 ou IPv6, avec ou sans date de fin ; les adresses de la liste blanche sont refusées ; bannir sa **propre adresse** exige la validation d'un superviseur habilité à « Bannir sa propre adresse IP », puis coupe aussitôt l'accès). Pour chaque bannissement, le **code HTTP** renvoyé à l'adresse est réglable (403 par défaut ; 200, 404, 410, 429, 500, 503…) ; un bannissement manuel affiche son **motif** à l'adresse bannie, un bannissement automatique le message générique sur les échecs de connexion. Chaque bannissement, modification et levée est enregistré dans le journal d'activité et dans `storage/logs/security-AAAA-MM-JJ.log` (conservé 90 jours) ; les bannissements terminés sont supprimés après 3 mois. Seuils réglables dans `.env` : `LOGIN_BAN_MAX_ATTEMPTS`, `LOGIN_BAN_WINDOW`, `LOGIN_BAN_DURATION` (minutes), `LOGIN_BAN_ENABLED=false` pour désactiver. **Liste blanche** : `LOGIN_BAN_WHITELIST` (IP ou plages CIDR séparées par des virgules, ex. `203.0.113.7,192.168.1.0/24`) ; ces adresses ne sont jamais bannies, ni bloquées par un bannissement antérieur. Si vous avez banni votre propre adresse :

```bash
docker compose exec app php artisan portfolio:ip-ban                      # liste les adresses bannies
docker compose exec app php artisan portfolio:ip-ban 203.0.113.7 --lift   # lève un bannissement
```

**Historique d'une IP** (*Sécurité → Historique d'une IP*, super-administrateurs) : saisir une adresse IPv4 ou IPv6 affiche une synthèse (localisation, première et dernière visite, pages vues, visites, appareils, bannissement en cours avec lien pour bannir) et la chronologie de tout ce qu'elle a fait : pages vues (durée de lecture, site d'origine), messages de contact, demandes de rendez-vous, opérations du journal d'activité. Les IP des statistiques, du journal et des bannissements mènent directement à cette page. L'historique ne remonte pas au-delà de 3 mois (effacement des IP des visites) et chaque consultation est journalisée.

**Journal d'activité** (*Sécurité → Journal d'activité*, super-administrateurs) : toutes les opérations d'administration faites depuis le panel, l'API ou la console sont enregistrées :
- connexions, déconnexions, échecs et blocages ;
- créations, modifications (avec les champs avant / après) et suppressions ;
- validations d'articles, imports et exports, codes créés ou révoqués, refus d'accès à l'API, lectures de messages via l'API…

Les secrets ne sont jamais enregistrés et les actions du site public sont ignorées. Le journal ne peut être ni modifié ni supprimé depuis l'application. Conservation : chaque nuit, les entrées de plus d'**1 mois** sont archivées (masquées par défaut, filtre « Archives » pour les consulter) et celles de plus de **3 mois** sont supprimées définitivement.

**Validation des articles des contributeurs** :
- les articles créés par un contributeur restent en brouillon ; il les **soumet pour validation** quand ils sont prêts ;
- un administrateur les relit, puis les **publie** (immédiatement ou à une date programmée) ou les **renvoie en brouillon** avec un commentaire ;
- chaque étape déclenche un e-mail (soumission aux administrateurs, décision à l'auteur), et les articles à valider sont signalés dans le menu et sur le tableau de bord ;
- un contributeur ne peut ni publier, ni programmer, ni épingler, ni changer l'auteur principal, ni supprimer un article, ni créer de thème. Il peut corriger un article déjà publié dont il est auteur ou co-auteur, qui reste alors publié.

L'inscription publique est désactivée : les comptes se créent depuis l'administration.

## Démarrage (Docker, développement)

```bash
cp .env.example .env
docker compose -f docker-compose.dev.yml up -d --build
```

| Service | URL |
|---|---|
| Site | http://localhost:8120 |
| Administration | http://localhost:8120/admin |
| phpMyAdmin | http://localhost:8121 |
| Mailpit (e-mails reçus) | http://localhost:8032 |
| MariaDB (depuis l'hôte) | `localhost:3322` |

Les conteneurs, le réseau et les routeurs Traefik (production) sont nommés d'après le **dossier d'installation** (nom de projet Compose), par exemple `portfoliov2-app-1` pour le dossier `Portfolio v2`. Plusieurs copies du projet peuvent donc tourner côte à côte ; pensez seulement à leur attribuer des ports différents. Pour imposer un nom, définissez `COMPOSE_PROJECT_NAME` dans `.env`.

Les ports se modifient via `APP_PORT`, `PMA_PORT`, `DB_FORWARD_PORT`, `MAILPIT_UI_PORT` et `MAILPIT_SMTP_PORT` dans `.env`.

Les fichiers `docker-compose*.yml` utilisent **les mêmes noms de variables que Laravel** (`DB_DATABASE`, `MAIL_HOST`, `MAIL_SCHEME`…). Le fichier `.env` est donc l'unique source de configuration, pour l'application comme pour Docker.

## Production (`docker-compose.yml`)

La production **n'embarque pas de base de données**. L'application utilise un serveur MariaDB/MySQL centralisé, joignable via le réseau Docker externe **`db_internal`**. Le conteneur rejoint aussi le réseau externe `proxy` de Traefik.

Prérequis :
- les réseaux externes `db_internal` et `proxy` existent ;
- la base et l'utilisateur sont créés sur le serveur central.

Variables obligatoires (le démarrage est refusé sans elles) :

| Variable | Rôle |
|---|---|
| `DB_HOST` | Nom du conteneur (ou alias) du serveur central sur le réseau `db_internal` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Base et identifiants sur le serveur central |

Variables facultatives :
- `DB_PORT` (3306 par défaut) ;
- `DB_WAIT_TIMEOUT` : au démarrage, le conteneur attend jusqu'à ce délai (60 s par défaut) que la base réponde avant de lancer les migrations ;
- `APP_DOMAIN` : domaine routé par Traefik ;
- `APP_PORT` : port publié sur l'hôte.

L'image n'embarque pas `.env` : toutes les variables utiles à Laravel sont transmises par `docker-compose.yml`.

```bash
docker compose -f docker-compose.yml up -d --build
```

En développement, `docker-compose.dev.yml` fournit toujours son propre MariaDB, avec phpMyAdmin et Mailpit.

**En-têtes de sécurité** : toutes les réponses portent une politique CSP (origines limitées à celles du site : Bunny Fonts, reCAPTCHA, vidéos intégrées), `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` et, en HTTPS, `Strict-Transport-Security`. Si vous intégrez un nouveau service externe, ajoutez son origine dans `App\Http\Middleware\AddSecurityHeaders` ; `SECURITY_HEADERS=false` les désactive.

**E-mails en arrière-plan** : les notifications (contact, rendez-vous, validation d'articles) passent par la file d'attente (`QUEUE_CONNECTION=database`), traitée par un processus lancé par le conteneur (journal : `/var/log/laravel-queue.log`). Trois tentatives espacées ; après le dernier échec, l'erreur s'affiche sur le tableau de bord. L'e-mail de test et la réinitialisation de mot de passe restent envoyés immédiatement. Avec `QUEUE_CONNECTION=sync`, tout est envoyé directement.

L'image de production compile elle-même les assets (étape Node du `Dockerfile`) : aucun `npm run build` n'est nécessaire sur le serveur. Laravel fait confiance aux en-têtes `X-Forwarded-*` de Traefik (réseaux Docker privés uniquement), ce qui lui permet de générer des URL en `https://`.

### Dépannage : accents mal encodés (« Ã© » au lieu de « é »)

Des textes importés depuis une source mal décodée (ancien site, fichier converti) peuvent contenir « Ã© », « â€™ »… La commande suivante les détecte dans tout le contenu et affiche un aperçu, sans rien modifier :

```bash
docker compose exec app php artisan portfolio:repair-encoding           # simulation
docker compose exec app php artisan portfolio:repair-encoding --apply   # réparation
```

La réparation est faite séquence par séquence : les accents corrects d'un même texte ne sont pas touchés. L'import JSON répare aussi automatiquement ces textes et le signale dans la simulation.

### Dépannage : « Bad Gateway » (502)

Traefik a trouvé le routeur (le certificat est émis), mais rien ne répond sur le port 80 du conteneur. Apache ne démarre qu'**après** l'attente de la base et les migrations : pendant cette phase, ou si le conteneur redémarre en boucle, Docker affiche « Up » alors que Traefik renvoie 502.

```bash
docker compose ps                        # « Restarting » ou « Up » depuis quelques secondes seulement ?
docker compose logs app --tail 50        # messages [entrypoint] : base injoignable, APP_KEY vide, migration en erreur…
curl -I http://127.0.0.1:${APP_PORT:-8089}    # l'application répond-elle en direct, sans Traefik ?
docker network inspect proxy --format '{{range .Containers}}{{.Name}} {{end}}'        # Traefik ET l'app doivent y figurer
docker network inspect db_internal --format '{{range .Containers}}{{.Name}} {{end}}'  # l'app ET le serveur de base
```

Causes fréquentes :
- `DB_HOST` ne correspond pas au nom du conteneur de base sur `db_internal` ;
- l'utilisateur MariaDB n'est pas autorisé depuis le réseau Docker (hôte `%`) : l'erreur est `[1045] Access denied for user '…'@'172.x.x.x'` ;
- le mot de passe contient `$` : dans `.env`, Docker Compose remplace `$…` par une variable. Entourez alors la valeur d'apostrophes simples (`DB_PASSWORD='mot$de$passe'`) ;
- `APP_KEY` est vide ;
- Traefik n'est pas relié au réseau `proxy`.

L'entrypoint distingue les erreurs définitives (identifiants refusés, base inexistante, droits manquants), signalées immédiatement avec une piste de correction, d'un serveur pas encore prêt, attendu jusqu'à `DB_WAIT_TIMEOUT`.

Création de l'utilisateur sur le serveur central :
```sql
CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'portfolio'@'%' IDENTIFIED BY 'mot_de_passe';
ALTER USER 'portfolio'@'%' IDENTIFIED BY 'mot_de_passe';   -- si l'utilisateur existait déjà
GRANT ALL PRIVILEGES ON portfolio_db.* TO 'portfolio'@'%';
FLUSH PRIVILEGES;
```


Au démarrage, le conteneur :
- génère la clé de l'application si besoin ;
- applique les migrations ;
- crée le premier compte **`admin@app.local` / `password`** s'il n'existe encore aucun administrateur. **Changez ce mot de passe dès la première connexion** (*Mon compte*).

Le service `node` recompile les assets à chaque modification (`vite build --watch`).

**Données de démonstration** (facultatif) :
```bash
docker compose -f docker-compose.dev.yml exec -u www-data app php artisan db:seed --class=DemoSeeder
```

## Configuration

| Variable | Rôle |
|---|---|
| `RECAPTCHA_SITE_KEY` / `RECAPTCHA_SECRET_KEY` | Clés reCAPTCHA **v3** ([console Google](https://www.google.com/recaptcha/admin)) |
| `RECAPTCHA_MIN_SCORE` | Score minimal accepté (0.5 par défaut) |
| `APP_TIMEZONE` | Fuseau horaire des dates saisies et affichées (`Europe/Paris` par défaut) |
| `MAIL_TIMEOUT` | Délai maximal de connexion SMTP en secondes (5 par défaut) |
| `CONTACT_RECIPIENT` | Destinataire des messages. Par défaut : l'e-mail de la présentation, sinon `MAIL_FROM_ADDRESS` |

Sans clés reCAPTCHA, la vérification est **ignorée en local et en test** (avec un avertissement dans les logs) et **les envois sont refusés en production**.

Pour changer la couleur principale du site, modifiez `primary` / `accent` dans `tailwind.config.js`.

### Vérifier la configuration

`portfolio:env-check` compare la configuration réelle (`.env` et variables du conteneur) avec `.env.example` : variables critiques absentes ou vides, variables documentées manquantes, règles de production (`APP_DEBUG`, HTTPS, reCAPTCHA, mots de passe d'exemple…), variables inconnues (fautes de frappe) et variables non transmises par `docker-compose.yml`. Le code de sortie vaut 1 en cas d'erreur, ce qui permet de l'utiliser avant un déploiement. Le résumé figure aussi sur la page de diagnostic.

```bash
php artisan portfolio:env-check                  # erreurs et avertissements
php artisan portfolio:env-check --all            # avec les informations
php artisan portfolio:env-check --production     # règles de production, quel que soit APP_ENV
php artisan portfolio:env-check --strict         # échoue aussi sur les avertissements
docker compose exec app php artisan portfolio:env-check   # en production
```

## Tests

```bash
docker compose -f docker-compose.dev.yml exec -u www-data -e HOME=/tmp app php artisan test
```

Lancez les tests dans le conteneur : au démarrage, celui-ci attribue `storage/` à `www-data`, que l'utilisateur de l'hôte ne peut plus écrire. Les tests utilisent toujours une base SQLite en mémoire (`force="true"` dans `phpunit.xml`), jamais la base de développement.

Les tests couvrent notamment la visibilité des pages, les accès à l'administration, le formulaire de contact et reCAPTCHA, les projets et leurs fichiers, les articles et le rendu sécurisé d'Editor.js.

## Architecture

| Élément | Emplacement |
|---|---|
| Visibilité des pages | `app/Http/Middleware/EnsurePageIsAccessible.php` (`->middleware('page:projets')`), table `pages` |
| Accès administration | `app/Http/Middleware/EnsureUserIsAdmin.php` |
| Rendu Editor.js → HTML | `app/Services/EditorJsRenderer.php`, directive Blade `@editorjs(...)`. Chaque bloc est rendu explicitement et le texte enrichi passe par HTMLPurifier |
| Vérification reCAPTCHA | `app/Services/Recaptcha.php` |
| Éditeur (JS) | `resources/js/editor.js`, chargé uniquement sur les pages qui en contiennent un |
| Carrousel, formulaire de contact | `resources/js/components/` |
| Vues publiques / admin | `resources/views/public/`, `resources/views/admin/` |

Stockage des fichiers :
- **disque `public`** : photo, CV, badges, fonds de thèmes, miniatures et illustrations d'articles ;
- **disque `local`** (privé) : pièces jointes des projets et des articles, servies par `ProjectFileController` et `ArticleFileController`. Elles suivent la visibilité de la page parente et, pour les articles, leur statut (brouillon, programmé). Le code est partagé via `IsAttachment` (modèles), `StoresAttachments` (upload) et `ServesAttachments` (envoi).
