# Rappelo

**Les appels manqués des artisans deviennent des rendez-vous.**
Quand un artisan ne peut pas décrocher, son client reçoit un SMS avec un lien pour décrire sa demande, photos comprises. L'artisan répond en un clic et le client choisit son créneau.

```
Appel manqué ─► SMS au client ─► Formulaire (type, urgence, photos) ─► L'artisan propose 1 à 3 créneaux ─► Le client réserve ─► Rappel la veille
```

Pour les artisans belges : plombiers, électriciens, serruriers, couvreurs… En français, néerlandais et anglais.

## Stack

| | |
|---|---|
| Back | Laravel 13 · PHP 8.3 · SQLite (dev) · files d'attente en base |
| Front | Livewire 4 · Flux UI · Tailwind 4 · Vite · PWA |
| Admin | Filament 5 sur `/admin` |
| Auth | Fortify : mot de passe, lien magique par e-mail, 2FA, passkeys |
| Paiement | Stripe via Laravel Cashier 16 |
| Téléphonie | Twilio (voix) ; SMS au choix : téléphone Android, Vonage ou Twilio |
| Notifications | Web push (`laravel-notification-channels/webpush`), sans service payant |
| Anti-robot | Cloudflare Turnstile |
| Facture électronique | Peppol (UBL BIS 3.0) via Billit |
| Installation | Docker (FrankenPHP), ou PHP et Node sur la machine |
| Qualité | Pest 4 · Larastan · Pint |

## Démarrer avec Docker

Rien d'autre à installer : ni PHP, ni Composer, ni Node.

```bash
docker compose up
```

Puis http://localhost:8010. La première fois, tout s'installe seul : dépendances, `.env`, base et données de démo. Le code, la base et le `.env` restent dans ce dossier ; un `.env` ou une base déjà présents sont gardés.

| Pour | Commande |
|---|---|
| Lancer une commande | `docker compose exec app php artisan …` |
| Modifier le design en direct | `docker compose --profile vite up` |
| Voir les e-mails sans les envoyer (http://localhost:8025) | `docker compose --profile mail up`, avec `MAIL_MAILER=smtp`, `MAIL_HOST=mailpit`, `MAIL_PORT=1025` |
| Tester sur son téléphone | `docker compose down`, puis `docker compose run --rm app php artisan rappelo:live` |
| Lancer les tests | `docker compose exec app php artisan test --compact` |
| Tout arrêter | `docker compose down` |

Port 8010 déjà pris ? Arrête `composer run dev`, ou choisis-en un autre avec `APP_PORT=8020 docker compose up` (et le même port dans `APP_URL`).

**En production** : copie `.env.production.example` en `.env.production`, remplis les lignes vides, puis `docker compose -f compose.prod.yaml up -d --build`. Le certificat https est automatique. La base et les photos sont dans le volume `storage`. Suite : [Mettre en vente](#mettre-en-vente).

## Démarrer sans Docker

```bash
composer setup                     # dépendances, .env, clé, migrations, build
php artisan migrate:fresh --seed   # données de démo (vide la base !)
composer run dev                   # serveur, file d'attente, tâches planifiées, logs et Vite
```

L'app tourne sur l'`APP_URL` du `.env` (en local : http://localhost:8010).

> ⚠️ `composer run dev` charge le `.env` au démarrage. **Relance-le après chaque modification du `.env`.**

## Comptes de démo (seeder)

| Rôle | Connexion | Où |
|---|---|---|
| Artisan | `dupont@example.com` / `password` | `/app` : demandes, agenda, clients, réglages, abonnement |
| Admin | `admin@example.com` / `password` | connexion sur `/login`, puis `/admin` : artisans, factures, appels, SMS, journaux |
| Client | pas de compte | `/d/plomberie-dupont` : formulaire public de Plomberie Dupont |

Le seeder crée aussi cinq autres artisans pour remplir l'admin, dont deux plombiers proposés au client quand Plomberie Dupont refuse une demande.

### Numéros de test

```bash
php artisan db:seed --class=TestNumbersSeeder
```

Ajoute des numéros sans rien effacer ; `migrate:fresh --seed` les crée aussi.

| Numéro | Qui |
|---|---|
| 04 000 00 01 | numéro Rappelo de Plomberie Dupont (`…02` à `…06` : les autres artisans) |
| 04 000 00 07 à 04 000 00 09 | numéros libres : le prochain artisan inscrit en reçoit un |
| 0470 00 00 01, 0470 00 00 02 | clients connus, sur GSM : ils reçoivent un SMS |
| 04 000 00 11 | client connu, sur un fixe : à rappeler |
| 0470 00 00 03 | cliente hors de la zone d'intervention |
| `RAPPELO_TEST_PHONE` | toi, comme client, si le numéro est dans le `.env` |

Pour jouer un appel, tape un de ces GSM dans **Tester Rappelo**. Les numéros Rappelo sont fictifs : **ne compose pas leur code de renvoi sur ton vrai GSM**, tes appels sans réponse se perdraient.

**Vérifier les vrais envois :** `php artisan rappelo:test-delivery` envoie un SMS et un e-mail de test à `RAPPELO_TEST_PHONE` / `RAPPELO_TEST_EMAIL`, renseignés dans le `.env` uniquement. Options : `--sms-only`, `--mail-only`, et `--push=dupont@example.com` pour les appareils d'un compte.

## Tout tester en 2 minutes

Connecte-toi en artisan et ouvre **Tester Rappelo** (`/app/essais`) :

1. **Activer les notifications** : une vraie notification s'affiche sur l'appareil.
2. **Faux appel manqué** depuis un GSM, un fixe ou un numéro masqué.
3. **Fausse demande**, normale ou urgente, puis réponse comme artisan et choix du créneau comme client.
4. **Chaque message**, un par un : urgence, rappel de la veille, refus, paiement refusé…

Tous les SMS, e-mails et notifications s'affichent à droite avec leurs liens, même sans Twilio ni serveur e-mail. « Effacer les essais » remet tout au propre. La limite par heure se règle avec `RAPPELO_TESTS_PER_HOUR`.

**Rien ne s'affiche ?** La file d'attente ne tourne pas : lance `composer run dev`.

### Sur ton téléphone, en direct

Arrête `composer run dev`, puis :

```bash
php artisan rappelo:live
```

La commande prépare les pages, ouvre une adresse `https` temporaire (Cloudflare, gratuit et sans compte), démarre le serveur, la file d'attente et les tâches planifiées, puis affiche un **QR code** : scanne-le, tu es connecté. Si `cloudflared` manque, elle affiche la ligne qui l'installe.

L'adresse est publique, comptes de démo compris : arrête avec `Ctrl+C` dès que tu as fini.

### De vrais messages, sans déranger personne

Avec `APP_ENV=local`, **tous** les vrais SMS et e-mails partent vers `RAPPELO_TEST_PHONE` et `RAPPELO_TEST_EMAIL`, jamais vers les clients de démo. Les journaux gardent le destinataire prévu. Sans numéro de test, aucun vrai SMS ne part.

### De vrais SMS gratuits

**Avec un téléphone Android** (il envoie avec sa carte SIM et son forfait) :

1. Installe l'APK de [SMS Gateway for Android](https://github.com/capcom6/android-sms-gateway/releases) et autorise l'envoi de SMS.
2. Dans l'app, active **Cloud Server** et démarre le service : un identifiant et un mot de passe s'affichent.
3. Dans le `.env` :

```bash
RAPPELO_SMS_DRIVER=android
RAPPELO_SMS_COST=0
SMS_GATE_USERNAME=
SMS_GATE_PASSWORD=
```

4. `php artisan rappelo:test-delivery --sms-only`

Pour les essais uniquement : les messages passent par le serveur de l'app et partent de ton numéro.

**Sans Android**, le crédit d'essai de Vonage envoie vers des numéros vérifiés, avec une mention publicitaire : `RAPPELO_SMS_DRIVER=vonage`, `VONAGE_KEY`, `VONAGE_SECRET`.

Si un SMS échoue, la raison s'affiche sur **Tester Rappelo** et dans `/admin`.

### De vrais e-mails gratuits

**Avec un compte Gmail** (500 e-mails par jour) :

1. Active la validation en deux étapes du compte Google, puis crée un [mot de passe d'application](https://myaccount.google.com/apppasswords).
2. Dans le `.env` :

```bash
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=ton-adresse@gmail.com
MAIL_PASSWORD="xxxx xxxx xxxx xxxx"
MAIL_FROM_ADDRESS=ton-adresse@gmail.com
```

3. `php artisan rappelo:test-delivery --mail-only`

**Sans rien envoyer** : [Mailpit](https://mailpit.axllent.org) affiche les e-mails dans une fausse boîte sur http://localhost:8025 (`MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`).

### Notifications push

- Une fois par installation : `php artisan webpush:vapid`. Ne change plus ces clés ensuite : tous les appareils seraient désabonnés.
- Elles exigent `localhost` ou une adresse en `https` : sur un téléphone, passe par `rappelo:live` ci-dessus.
- iPhone : ouvrir l'adresse dans Safari, Partager → « Sur l'écran d'accueil », puis activer depuis l'icône (iOS 16.4 minimum).

## Un nouvel artisan, de l'inscription au premier appel

1. Il s'inscrit avec son GSM et accepte les conditions. L'essai commence, sans carte bancaire.
2. **Mise en route** (`/app/mise-en-route`) : il confirme son GSM avec un code reçu par SMS. Sans ce code, aucun SMS ne part vers ses clients.
3. Il reçoit aussitôt un **numéro Rappelo**, pris dans le stock.
4. Il compose le code affiché (`**61*…#`) : ses appels sans réponse arrivent dans Rappelo. La page se valide seule au premier appel.

**Le stock de numéros** se gère dans `/admin` → **Numéros Rappelo** :

- « Importer depuis Twilio » reprend les numéros du compte et règle leur adresse d'appel. L'app n'achète jamais de numéro.
- Autre opérateur : « Ajouter à la main », avec l'adresse `https://ton-domaine.be/webhooks/voice` (POST) pour tous les numéros.
- S'il reste 2 numéros ou moins, les admins reçoivent un e-mail. Un artisan sans numéro est servi dès que le stock est rempli.
- Un numéro rendu attend 90 jours avant d'aller à un autre artisan.

## Services externes : tout se teste gratuitement

Sans aucune clé, l'app fonctionne : SMS, e-mails et Peppol sont écrits dans les logs.

| Service | Pour tester | Variables `.env` |
|---|---|---|
| **Stripe** | Mode test gratuit. Carte `4242 4242 4242 4242`, date future, CVC au choix | `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_PRODUCT`, `STRIPE_TAX_RATE` |
| **Webhooks Stripe** | `stripe listen --forward-to localhost:8010/stripe/webhook` | `STRIPE_WEBHOOK_SECRET` (donné par la CLI) |
| **Turnstile** | Clés de test Cloudflare (toujours valides, sur tous les domaines) : `1x00000000000000000000AA` / `1x0000000000000000000000000000000AA` | `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET` |
| **Twilio** | Essai : ~100 SMS sur 30 jours, vers 5 numéros vérifiés au maximum, uniquement avec les modèles de message de Twilio. Un numéro belge exige un dossier réglementaire. | `RAPPELO_SMS_DRIVER=twilio`, `TWILIO_*` |
| **Billit (Peppol)** | Sandbox gratuite sur my.sandbox.billit.be ; identifiants à demander à support@billit.eu | `RAPPELO_PEPPOL_DRIVER=billit`, `BILLIT_*`, `RAPPELO_SELLER_*` |

### Tarifs : ils se gèrent dans Stripe, pas dans le code

- `STRIPE_PRODUCT` pointe vers le produit Stripe. Ses tarifs actifs, **mensuel et annuel**, sont affichés automatiquement. Les tarifs à 0 € sont ignorés. Les prix sont gardés en cache 10 minutes.
- **Essai : 1 mois** (`RAPPELO_TRIAL_DAYS=30`), sans carte bancaire. Si l'artisan s'abonne pendant l'essai, Stripe ne prélève qu'à la fin de l'essai.
- `RAPPELO_MONTHLY_PRICE` ne sert que de prix de secours quand Stripe ne répond pas.

## Fonctionnalités clés

- **Rendez-vous** : le client choisit parmi les créneaux proposés, ou l'artisan fixe lui-même le moment convenu par téléphone (depuis une demande, l'agenda, un appel manqué ou une fiche client).
- **Côté client** : il ajoute le rendez-vous à son calendrier, le déplace ou l'annule depuis sa page de suivi. L'artisan est prévenu.
- **Refus** : le client voit jusqu'à trois artisans du même métier, dans son secteur, et leur envoie sa demande déjà remplie. Rien ne part sans son accord. Le métier se choisit à l'inscription, dans les Réglages ou dans l'admin.
- **Urgences** : l'artisan choisit les types d'intervention qui peuvent être urgents (Réglages, ou admin → fiche artisan → Types d'intervention). Le client urgent voit toujours les numéros de secours (112, gaz).
- **Factures** : synchronisées depuis Stripe et visibles dans l'admin. Rappel par facture ou pour plusieurs factures sélectionnées.
- **Peppol** : chaque facture émise part en UBL vers le réseau Peppol si l'artisan a un numéro de TVA belge.
- **Langues FR/NL/EN** : interface, SMS, e-mails et message vocal. Le client reçoit les messages dans la langue utilisée sur le formulaire. Les traductions sont dans `lang/*.json` ; la clé est la phrase en français.
- **RGPD** : données en Europe, demandes effacées après 12 mois, export CSV pour l'artisan.

## Tâches planifiées

| Commande | Quand |
|---|---|
| `appointments:send-reminders` | toutes les heures |
| `billing:sync --days=35` | 2 h |
| `companies:suspend-overdue` | 3 h |
| `rappelo:purge-expired-data` | 4 h |
| `companies:send-trial-reminders` | 9 h |
| `companies:reset-sms-usage` | 0 h 05 : recompte les SMS du mois |
| `rappelo:backup` | 1 h 30 : copie de la base |
| `rappelo:assign-numbers` | toutes les heures : numéros pour les artisans qui attendent |

En production : `* * * * * php artisan schedule:run` dans le cron, et un `queue:work` permanent.

## Qualité

```bash
composer test                       # Pint + PHPStan + tous les tests
php artisan test --compact          # tests seuls
vendor/bin/pint --dirty             # formatage
```

## Mettre en vente

```bash
php artisan rappelo:check
```

La commande liste ce qui manque encore : clés, numéros, sauvegarde, comptes de démo… La même liste est dans `/admin` → **Prêt à vendre ?**. Elle n'affiche aucune clé. Avec Docker, lance les commandes ainsi : `docker compose -f compose.prod.yaml exec app php artisan …`.

**À obtenir**, du plus long au plus court :

- [ ] **Numéros belges chez Twilio** : compte payant et dossier réglementaire (extrait BCE, adresse belge avec preuve). Il faut un numéro par artisan et un GSM commun dans `RAPPELO_SMS_FROM` : Twilio refuse un nom comme « Rappelo » en Belgique. Demande-leur s'ils acceptent que ces numéros servent à tes clients.
- [ ] **Relecture des textes légaux** par un juriste : `/conditions`, `/confidentialite`, `/mentions-legales` (fichiers dans `resources/views/legal`). Ce sont des projets. Ensuite : `RAPPELO_LEGAL_REVIEWED=true`.
- [ ] **Billit en production** pour Peppol. Vérifie d'abord en sandbox les noms d'en-têtes `BILLIT_API_KEY_HEADER` et `BILLIT_PARTY_ID_HEADER`.
- [ ] **Stripe en mode live** : clés, produit, taux de TVA 21 % (`STRIPE_TAX_RATE`) et webhook (`STRIPE_WEBHOOK_SECRET`). Sans ce dernier, l'app refuse les messages de Stripe.
- [ ] **Domaine, serveur et service d'e-mail** avec domaine vérifié (`APP_URL`, `MAIL_*`). Toute adresse autre que `APP_URL` est refusée.
- [ ] **Clés Turnstile** réelles : les clés de test laissent passer les robots.
- [ ] **Coordonnées de l'entreprise** : `RAPPELO_SELLER_*`, `RAPPELO_HOST`, `RAPPELO_MAIL_PROVIDER`. Elles remplissent les factures et les pages légales ; ce qui manque s'affiche « à compléter ».

**À faire sur le serveur** :

- [ ] Partir d'une base vide, puis `php artisan rappelo:admin toi@ton-domaine.be`, et activer la double authentification (*Mon compte → Sécurité*)
- [ ] `php artisan webpush:vapid --show`, puis copie les deux clés dans `.env.production`, avec `VAPID_SUBJECT` en `mailto:`
- [ ] Sans Docker : `upload_max_filesize = 12M` et `post_max_size = 64M` dans PHP
- [ ] Un essai réel : inscription, code reçu, renvoi d'appel, appel manqué, SMS, paiement

### Sauvegardes

Chaque nuit, `rappelo:backup` écrit une copie compressée de la base dans `storage/app/private/backups` et garde 14 jours. **Les photos n'y sont pas, et la copie est sur le même disque** : copie aussi le dossier `storage` ailleurs, par exemple avec la sauvegarde de ton hébergeur.

Pour revenir à une copie, arrête l'app, la file d'attente et les tâches planifiées, puis :

```bash
gunzip -c rappelo-AAAA-MM-JJ-HHMMSS.sqlite.gz > restauration.sqlite
sqlite3 restauration.sqlite "PRAGMA integrity_check"   # doit répondre : ok
rm -f database.sqlite-wal database.sqlite-shm          # restes de l'ancienne base
mv restauration.sqlite database.sqlite
```

La base est dans `storage/database` avec Docker en production, dans `database` sinon. Le fichier doit rester accessible en écriture à l'app.
