# GotenbergBundle — Génération de PDF avec Symfony

## Description

**GotenbergBundle** (`sensiolabs/gotenberg-bundle`, maintenu par SensioLabs) est le pont entre Symfony et **Gotenberg**, une API conteneurisée (Docker) qui convertit des documents en PDF :

- **Chromium** : HTML / URL / Markdown → PDF (rendu identique à un navigateur moderne)
- **LibreOffice** : documents Office (Word, Excel, PowerPoint, ODT…) → PDF

```
Navigateur          Symfony                    Gotenberg (Docker)
   │                    │                              │
   │  GET /pdf/xxx      │                              │
   ├───────────────────>│  requête HTTP multipart      │
   │                    ├─────────────────────────────>│  Chromium / LibreOffice
   │                    │<───── flux PDF ──────────────┤  (rendu / conversion)
   │<── PDF streamé ────┤                              │
```

Points forts : rendu CSS complet (Flexbox, Grid, `@media print`), intégration native Twig + Profiler, streaming mémoire, kit de test PHPUnit, webhooks pour la génération asynchrone.

## Installation dans ce projet (récapitulatif)

| Élément | Emplacement |
|---|---|
| Package | `composer.json` → `sensiolabs/gotenberg-bundle` v1.4.0 |
| Enregistrement du bundle | `config/bundles.php` → `Sensiolabs\GotenbergBundle\SensiolabsGotenbergBundle::class => ['all' => true]` |
| Config du bundle | `config/packages/sensiolabs_gotenberg.yaml` |
| Client HTTP | `gotenberg.client` défini dans `config/services.yaml` (base_uri = `GOTENBERG_DSN`) |
| Variable d'environnement | `.env` → `GOTENBERG_DSN=http://localhost:3000` |
| Serveur | `compose.yaml` → service `gotenberg` (image `gotenberg/gotenberg:8`, port 3000) |
| Assets PDF (CSS, images) | dossier `gotenberg/` à la racine du projet |

> **Pourquoi un dossier `gotenberg/` séparé ?** Voir la section « Pièges à connaître ».

## Démarrage et vérification

```bash
docker compose up -d          # démarre gotenberg + mailer
curl http://localhost:3000/health
# {"status":"up","details":{"chromium":{"status":"up",...},"libreoffice":{"status":"up",...}}}
```

Si Gotenberg ne tourne pas, toute génération de PDF échoue (erreur de connexion du client HTTP).

## Fonctionnement général

Le bundle fournit des **builders** injectables par autowiring. Chaque builder construit la requête `multipart/form-data` envoyée à Gotenberg :

```php
use Sensiolabs\GotenbergBundle\GotenbergPdfInterface;

public function invoice(GotenbergPdfInterface $gotenberg): Response
{
    return $gotenberg->html()                       // 1. type de builder (Chromium)
        ->content('pdf/invoice.html.twig', [        // 2. template Twig + variables
            'invoice_number' => 'FACT-2026-001',
            'customer' => ['name' => 'Acme Corp', /* ... */],
            'items' => [ /* ... */ ],
        ])
        ->generate()                                // 3. envoi à Gotenberg, réception du PDF
        ->stream();                                 // 4. StreamedResponse vers le navigateur
}
```

Le pattern est toujours le même : **`->html()` / `->office()` / `->url()` → options → `->generate()` → `->stream()`**.

## Usage 1 : PDF depuis un template Twig (HTML)

**Dans ce projet** : `src/Controller/PdfController.php` → `http://127.0.0.1:8000/pdf/invoice`
**Template** : `templates/pdf/invoice.html.twig` (HTML autonome, sans héritage de `base.html.twig` — c'est Chromium qui le rend, pas le navigateur de l'utilisateur).

Le template référence les fichiers statiques avec la fonction Twig du bundle :

```twig
<link rel="stylesheet" href="{{ gotenberg_asset('css/invoice.css') }}" />
<img src="{{ gotenberg_asset('img/logo.png') }}" alt="Logo" />
```

`gotenberg_asset()` lit le fichier **sur le disque** et l'envoie à Gotenberg avec la requête. Les chemins sont résolus depuis `assets_directory` (ici `gotenberg/`).

Options utiles du builder HTML :

```php
->paperStandardSize(PaperSize::A4)                  // format papier
->margins(10, 10, 10, 10, Unit::Millimeters)        // marges
->landscape()                                       // paysage
->printBackground()                                 // couleurs de fond
->header('pdf/header.html.twig', ['company' => '…']) // en-tête/pied de page
->metadata(['Author' => '…', 'Title' => '…'])       // métadonnées PDF
->fileName('facture-2026-001')                      // nom au téléchargement
```

## Usage 2 : conversion Office → PDF (LibreOffice)

**Dans ce projet** : `http://127.0.0.1:8000/pdf/office` — page d'upload (`templates/pdf/office.html.twig`, formulaire `App\Form\ConvertDocumentType`).

```php
return $gotenberg->office()
    ->files($cheminDuFichier)     // chemin absolu OU relatif à assets_directory
    ->fileName('mon-document')    // nom du PDF téléchargé
    ->generate()
    ->stream();
```

Formats supportés par LibreOffice : ~150 extensions (`docx`, `doc`, `odt`, `rtf`, `xlsx`, `pptx`, `csv`, `html`… — liste complète dans `LibreOfficePdfBuilder::AVAILABLE_EXTENSIONS`). Le contrôleur du projet en restreint volontairement la liste.

Le flux d'upload dans le contrôleur :

1. Le formulaire fournit un `UploadedFile`
2. Le fichier est déplacé dans un dossier temporaire unique (`/tmp/conventio_pdf_<uniqid>/`)
3. `->files()` l'envoie à Gotenberg (le bundle valide l'extension)
4. Le PDF est streamé au navigateur
5. Un `finally` supprime le fichier temporaire, même en cas d'erreur

## Les builders disponibles (v1.4.0)

| Builder | Méthode | Usage |
|---|---|---|
| HTML | `->html()` | HTML/Twig → PDF (Chromium) |
| URL | `->url()` | page web → PDF (Chromium) |
| Markdown | `->markdown()` | Markdown (+ wrapper HTML) → PDF |
| Office | `->office()` | Word/Excel/PPT/ODT… → PDF (LibreOffice) |
| Merge | `->merge()` | fusionner plusieurs PDF |
| Convert | `->convert()` | conversion de PDF (PDF/A…) |
| Split / Rotate / Stamp / Watermark / Encrypt / Embed | … | manipulation de PDF existants |

Il existe aussi des builders **Screenshot** (`GotenbergScreenshotInterface`) pour générer des images (PNG/JPEG) depuis du HTML.

## Pièges à connaître (retours d'expérience de ce projet)

### 1. AssetMapper vs `gotenberg_asset()`

Avec AssetMapper (défaut depuis Symfony 6.4), les fichiers servis sont **versionnés** avec un hash (`invoice-VT_oO7v.css`). Mais `gotenberg_asset()` a besoin du fichier **physique sur le disque**. D'où le dossier dédié `gotenberg/` en dehors du scope d'AssetMapper, déclaré dans `assets_directory`. **Ne pas importer ces fichiers via `importmap`/AssetMapper.**

### 2. Turbo Drive et les réponses PDF

Turbo intercepte les navigations et soumissions de formulaires en AJAX et ne sait afficher que du HTML. Pour toute route qui **renvoie directement un PDF** :

- formulaire → ajouter `data-turbo="false"` sur le formulaire (`templates/pdf/office.html.twig`)
- lien → ajouter `data-turbo="false"` sur le lien
- ou renvoyer une redirection au lieu du binaire

### 3. Le bundle n'a pas de recipe Flex

`composer require` ne crée ni le fichier de config ni l'entrée dans `bundles.php` : il faut les faire à la main (c'est fait — ne pas recréer un fichier `services.yaml` dans `config/packages/*/` avec la config du bundle, voir historique).

### 4. Docker et variables d'environnement

La CLI Symfony détecte les services Docker et **écrase les `.env`** avec les variables des conteneurs (`DATABASE_URL`, `MAILER_DSN`…). Le compose ne doit donc contenir que les services réellement utilisés par l'application (c'est pour ça que le Postgres du squelette a été retiré).

## Factur-X (facture électronique européenne)

**Factur-X** = PDF hybride contenant un XML structuré (norme EN 16931) embarqué, lisible par les logiciels comptables. En voie d'obligation pour le B2B dans l'UE.

Le principe avec le bundle :

1. Générer le XML Factur-X dynamiquement avec Twig (`templates/pdf/facturx.xml.twig`)
2. L'écrire dans un fichier temporaire nommé **obligatoirement `factur-x.xml`** (exigence du standard)
3. L'embarquer dans le PDF avec `->embeds($chemin)` + `->pdfFormat(PdfFormat::Pdf3b)` (PDF/A-3b)

⚠️ **Non disponible en v1.4.0** : la méthode `->embeds()` requiert la branche de développement :

```bash
composer require sensiolabs/gotenberg-bundle:1.x-dev
```

Limite connue : le XML généré est valide (validé par le [validateur FNFE-MPE](https://services.fnfe-mpe.org/)), mais la **conformité PDF/A-3 stricte** (métadonnées XMP `fx:DocumentType`, `AFRelationship`…) n'est pas encore gérée par Gotenberg. Pour une production 2026 stricte, prévoir un post-traitement avec [`atgp/factur-x`](https://github.com/atgp/factur-x).

## Debug et Profiler

Chaque requête vers Gotenberg apparaît dans le **Symfony Profiler** (panneau dédié) :

- le template et les variables envoyées
- les fichiers transmis (CSS, images, documents)
- le temps de génération
- les erreurs

Les requêtes sont aussi journalisées dans `var/log/dev.log`.

## Tests PHPUnit

Le bundle fournit un trait pour tester sans serveur Gotenberg :

```php
use Sensiolabs\GotenbergBundle\Test\GotenbergTestTrait;

public function testInvoiceGeneration(): void
{
    $client = static::createClient();
    $client->request('GET', '/pdf/invoice');

    $this->assertGotenbergPdfGenerated();
}
```

## Génération asynchrone (webhooks)

Pour les documents lourds, Gotenberg peut appeler une URL de callback quand le PDF est prêt :

```php
$gotenberg->html()
    ->content('pdf/report.html.twig', $data)
    ->webhookConfiguration('my_webhook_config')
    ->generate();
```

La configuration des webhooks se fait dans `config/packages/sensiolabs_gotenberg.yaml` (clé `webhook`).

## Références

- Documentation Gotenberg : https://gotenberg.dev/docs/getting-started/introduction
- GitHub du bundle : https://github.com/sensiolabs/GotenbergBundle
- Validateur Factur-X : https://services.fnfe-mpe.org
- Routes du projet : `/pdf/invoice` (facture Twig), `/pdf/office` (conversion Office)
