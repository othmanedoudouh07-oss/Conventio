# A2F — Gestion de contrats avec signature électronique

Application PHP/Symfony de gestion de contrats avec signature électronique, articulée autour de deux axes :

- **Gestion de contrats** : entités `User`, `Contrat` et `ContratDates` stockées en base MariaDB.
- **Signature électronique** : interaction avec l'API YouTrust (ex-YouSign, sandbox `https://api-sandbox.yousign.app`) pour créer des Signature Requests (documents, signataires, activation), via une interface web de test dédiée.
- **Authentification locale** : inscription, connexion par formulaire, vérification d'email, réinitialisation de mot de passe et double authentification (2FA) par Google Authenticator.

---

## Stack technique

| Composant | Version / détail |
|---|---|
| PHP | >= 8.2 |
| Symfony | 7.4 (framework-bundle, security-bundle, form, validator, mailer, http-client, etc.) |
| Doctrine ORM | ^3.7 avec doctrine/dbal ^3.10 et migrations (`doctrine/doctrine-migrations-bundle`) |
| Base de données | MariaDB (DSN `mysql://...serverVersion=10.11.2-MariaDB`) |
| 2FA | `scheb/2fa-bundle` + `scheb/2fa-google-authenticator` ^8.6 |
| QR code | `endroid/qr-code-bundle` ^7.0 (affichage du QR Google Authenticator) |
| Réinitialisation / vérification email | `symfonycasts/reset-password-bundle`, `symfonycasts/verify-email-bundle` |
| CSS | Tailwind v4 via `symfonycasts/tailwind-bundle` (binaire v4.3.4) |
| Assets | Symfony Asset Mapper (`symfony/asset-mapper`) — **pas de Node.js ni de bundler JS** |
| JavaScript | Stimulus (`symfony/stimulus-bundle`) + Turbo (`symfony/ux-turbo`) |
| Email en dev | Mailpit, configuré via `MAILER_DSN=smtp://localhost:1025` dans `.env.local` |
| Tests | PHPUnit ^12.5 avec `symfony/test-pack` (browser-kit, css-selector) |

---

## Installation

Prérequis : PHP 8.2+, Composer, [CLI Symfony](https://symfony.com/download), MariaDB local et Mailpit (lancé par exemple avec `mailpit` ou `docker run -p 1025:1025 -p 8025:8025 axllent/mailpit`).

```bash
# 1. Installer les dépendances PHP
composer install

# 2. Créer la configuration locale
cp .env .env.local
# Éditer .env.local :
#   DATABASE_URL="mysql://utilisateur:motdepasse@127.0.0.1:3306/nom_base?serverVersion=10.11.2-MariaDB&charset=utf8mb4"
#   MAILER_DSN=smtp://localhost:1025
#   YOUTRUST_BASE_URL=https://api-sandbox.yousign.app
#   YOUTRUST_API_KEY=<clé API YouTrust>

# 3. Créer la base et appliquer les migrations
symfony console doctrine:database:create
symfony console doctrine:migrations:migrate

# 4. Construire le CSS Tailwind
symfony console tailwind:build

# 5. Démarrer le serveur de développement
symfony serve -d
```

Les tables `contrat`, `contrat_dates`, `user`, `reset_password_request` et `doctrine_migration_versions` sont créées par les migrations du répertoire `migrations/`.

Un premier compte peut être créé par l'inscription web (`/register`) ou en ligne de commande :

```bash
symfony console app:add-user prenom.nom@exemple.fr monmotdepasse
# Seul ROLE_USER est attribué par défaut ; --role Admin existe dans la commande
```

---

## Comptes et authentification

- **Entité `src/Entity/User.php`** : `email` (identifiant), `roles`, mot de passe hashé, `googleAuthenticatorSecret` (2FA), indicateur `isVerified`. Relations one-to-many vers `Contrat` et `ContratDates`. Implémente `Scheb\TwoFactorBundle\Model\Google\TwoFactorInterface`.
- **Inscription** (`/register`, `src/Controller/RegistrationController.php`) : formulaire `src/Form/RegistrationFormType.php`, hashage du mot de passe, envoi d'un email de confirmation via `src/Security/EmailVerifier.php` (route `/verify/email`), connexion automatique après inscription.
- **Connexion** (`/login`, `src/Controller/SecurityController.php`) : authentificateur `form_login` du firewall `main` avec CSRF activé ; le jeton `csrf_token('authenticate')` est posé dans le champ `input[name="_csrf_token"]` et consommé par le contrôleur Stimulus `assets/controllers/csrf_protection_controller.js` (mécanisme double-submit cookie/token du bundle CSRF de Symfony).
- **2FA Google Authenticator** :
  - `/enable2fa` (`src/Controller/Enable2FAController.php`) : génère un secret, le stocke sur l'utilisateur et affiche le QR code (généré par `endroid/qr-code-bundle`) à scanner dans Google Authenticator.
  - `/2fa` (`src/Controller/Security/TwoFactorAuthController.php`) : page de saisie du code à 6 chiffres après le login (formulaire `templates/2fa/form.html.twig`), accessible uniquement lorsque l'authentification à deux facteurs est en cours (`IS_AUTHENTICATED_2FA_IN_PROGRESS`). La vérification passe par `/2fa_check`, configuré dans `config/packages/security.yaml` (`two_factor:` avec `auth_form_path: 2fa_login`, `check_path: 2fa_login_check`).
- **Réinitialisation de mot de passe** (`/reset-password`, `/reset-password/check-email`, `/reset-password/reset/{token}`, `src/Controller/ResetPasswordController.php`) : bundle `symfonycasts/reset-password-bundle`, emails envoyés par le Mailer — en dev, ils sont à consulter dans l'interface web de Mailpit (port 8025).
- **Déconnexion** : `/logout`, interceptée par le firewall.

Contrôle d'accès (`config/packages/security.yaml`) : tout sous l'accueil exige `ROLE_USER`, sauf `^/login`, `^/logout`, `^/reset-password` et `^/test` (publics au niveau du firewall ; les pages de test YouTrust vérifient en plus l'environnement `dev` dans le contrôleur).

---

## Fonctionnalités, page par page

Routes vérifiées avec `symfony console debug:router` (routes `_profiler`, `_wdt`, `_preview_error`, `/2fa_check` et `/qr-code/{builder}/{data}` du bundle QR code omises ici).

### Générales

| Route | Contrôleur | Rôle |
|---|---|---|
| `/` (`app_home`) | `src/Controller/HomeController.php` | Page d'accueil (`templates/home/index.html.twig`). |
| `/demo` (`app_demo`) | `src/Controller/DemoController.php` | Page de démonstration (`templates/demo/index.html.twig`). |

### Signature YouTrust (appels API directs)

| Route | Contrôleur | Rôle |
|---|---|---|
| `/signature/test` (`app_security_service_test`, GET) | `src/Controller/Security/ServiceController.php` | Crée une Signature Request minimale nommée `test` via `YouTrustClient` et retourne la réponse API en JSON. |
| `/signature/full` (`app_security_service_full`, GET) | idem | Crée une Signature Request complète : document `var/test.pdf`, un signataire, puis activation ; réponse JSON. Nécessite que le fichier `var/test.pdf` existe. |

### Testeur web du service YouTrust (réservé à l'environnement `dev`)

Préfixe `/test/yroutrust/`, `src/Controller/TestYouTrustController.php` :

| Route | Rôle |
|---|---|
| `/test/yroutrust/` | Accueil du testeur : URL de base, token tronqué, logs. |
| `/test/yroutrust/config` + `/config/update` (POST) | Affichage et modification provisoire de `base_url` et `api_token` dans le service. |
| `/test/yroutrust/signature-request/create` | Création d'une Signature Request saisie à la main. |
| `/test/yroutrust/signature-requests/list` | Liste des Signature Requests. |
| `/test/yroutrust/signature-request/{id}/info` | Informations sur une Signature Request. |
| `/test/yroutrust/signature-request/{id}/cancel` | Annulation d'une Signature Request. |
| `/test/yroutrust/signature-request/{id}/document/upload` | Dépôt d'un document PDF. |
| `/test/yroutrust/signature-request/{id}/documents` | Liste des documents. |
| `/test/yroutrust/signature-request/{srId}/document/{docId}/delete` | Suppression d'un document. |
| `/test/yroutrust/signature-request/{id}/signer/add` | Ajout d'un signataire. |
| `/test/yroutrust/signature-request/{id}/signers` | Liste des signataires. |
| `/test/yroutrust/signature-request/{srId}/signer/{signerId}/delete` | Suppression d'un signataire. |
| `/test/yroutrust/signature-request/{id}/activate` | Activation de la Signature Request (email envoyé aux signataires). |
| `/test/yroutrust/workflow` | Workflow complet en un formulaire : création + document + signataires + activation éventuelle (résultat dans `templates/test_youtrust/workflow_result.html.twig`). |

### Authentification

Routes décrites dans la section précédente : `/register`, `/verify/email`, `/login`, `/logout`, `/enable2fa`, `/2fa`, `/2fa_check`, `/reset-password` et ses variantes.

---

## Architecture

```
src/
├── Command/
│   ├── AddUserCommand.php                        app:add-user
│   └── YouTrustCreateSignatureRequestCommand.php app:yroutrust:create-signature-request
├── Controller/
│   ├── HomeController.php, DemoController.php, RegistrationController.php,
│   │   SecurityController.php, Enable2FAController.php, ResetPasswordController.php,
│   │   TestYouTrustController.php
│   └── Security/
│       ├── ServiceController.php       (routes /signature/test, /signature/full)
│       └── TwoFactorAuthController.php (route /2fa)
├── Entity/       User, Contrat, ContratDates, IsaacB, ResetPasswordRequest
├── Form/         RegistrationFormType, ChangePasswordFormType, ResetPasswordRequestFormType
├── Repository/   un repository par entité Doctrine
├── Security/     EmailVerifier (vérification d'email à l'inscription)
├── Service/
│   ├── YouTrustClient.php      client HTTP bas niveau (HttpClientInterface)
│   └── YouTrustService.php     service haut niveau + DTO (voir doc/YouTrustService.md)
└── Kernel.php
```

- **`src/Service/YouTrustClient.php`** : appels directs à l'API (création d'une Signature Request, ajout de document en multipart, ajout de signataire, activation), authentification `Bearer` sur la clé API.
- **`src/Service/YouTrustService.php`** : couche au-dessus du client, avec journalisation (`LoggerInterface`, messages de log exposés au testeur web), configuration modifiable à chaud (setters `base_url` / `api_token`), workflow complet `createCompleteSignatureRequest` (création + document + jusqu'à 3 signataires + activation) et DTOs définis dans le même fichier (`YouTrustSignatureRequestDto`, `YouTrustDocumentDto`, `YouTrustSignerDto`). Documentation dédiée : `doc/YouTrustService.md`.
- **Injection de configuration** : `config/services.yaml` lie les arguments `string $baseUrl` et `string $apiToken` aux variables d'environnement `YOUTRUST_BASE_URL` et `YOUTRUST_API_KEY`.
- **Entités** : `Contrat` (`reference`, `status`, `amount` en `DECIMAL(12,2)`, dates de début/fin, lié à un `User`) et `ContratDates` (`eventDate` + `type`, lié à un `User`). L'entité `IsaacB` existe dans `src/Entity/IsaacB.php` (variante d'utilisateur sans 2FA) mais n'a pas de table dans la base actuelle.
- **Conventions** :
  - routes et métadonnées en attributs PHP natifs (`#[Route]`, `#[AsCommand]`), pas de YAML de routage ;
  - Twig + classes utilitaires Tailwind (feuille `assets/styles/app.css` avec `@import "tailwindcss"`, construite par `symfonycasts/tailwind-bundle`) — pas de Node ni de bundler ;
  - comportements JS en contrôleurs Stimulus dans `assets/controllers/` (dont `csrf_protection_controller.js`), compatibles Turbo ;
  - tout changement de schéma passe par les migrations (`bin/console make:migration`, puis `doctrine:migrations:migrate`).

---

## Dépannage

- **CSS Tailwind** : toute modification des classes utilitaires dans les templates ou dans `assets/styles/app.css` nécessite de relancer `symfony console tailwind:build` (ou `tailwind:build --watch` en développement) — sinon les styles restent ceux du dernier build.
- **Serveur de dev (500 sporadiques)** : quand `symfony serve -d` tourne depuis longtemps, le serveur finit par renvoyer des erreurs 500. Le redémarrer avec `symfony server:restart` résout le problème.
- **Emails jamais reçus** (reset de mot de passe, confirmation d'inscription) : le Mailer utilise `MAILER_DSN=smtp://localhost:1025` (Mailpit). Sans Mailpit lancé, l'envoi échoue ; les messages sont consultables sur l'interface web de Mailpit (port 8025).
- **Pages de test inaccessibles** : le préfixe `/test` est public dans le firewall, mais `TestYouTrustController` vérifie que `kernel.environment` vaut `dev` et lève une exception d'accès refusé sinon.
- **Problèmes applicatifs** : consulter `var/log/dev.log` et le Profiler (`/_profiler`) avant de modifier le code.
