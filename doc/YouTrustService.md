# YouTrustService - Documentation

## Description

`YouTrustService` est un service Symfony conçu pour interagir avec l'API YouTrust (ex-YouSign). Il permet de créer, gérer et activer des Signature Requests pour la signature électronique de documents, notamment des conventions de stage.

## Prérequis

- Symfony 5.4+ ou 6.x
- PHP 8.1+
- Composer avec `symfony/http-client` installé
- Un compte YouTrust avec une clé API valide

## Installation

### 1. Configuration des variables d'environnement

Ajoutez les variables d'environnement dans votre fichier `.env` ou `.env.local`:

```env
YOUTRUST_BASE_URL=https://api-sandbox.yousign.app
YOUTRUST_API_KEY=votre_clé_api_yroutrust
```

Pour l'environnement de production, utilisez:
```env
YOUTRUST_BASE_URL=https://api.yousign.app
```

### 2. Configuration du service

Le service est automatiquement configuré via `config/services.yaml`:

```yaml
services:
    _defaults:
        bind:
            string $youtrustBaseUrl: '%env(YOUTRUST_BASE_URL)%'
            string $youtrustApiKey: '%env(YOUTRUST_API_KEY)%'
```

### 3. Vérification de l'injection de dépendances

Le service `YouTrustService` est automatiquement disponible via l'autowiring de Symfony.

## Structure du Service

Le service comprend:

- **10 méthodes API individuelles** pour chaque endpoint YouTrust
- **Des DTOs** pour structurer les données
- **Des setters** pour personnaliser tous les paramètres
- **Une méthode principale** `createCompleteSignatureRequest()` pour le workflow complet

## Utilisation

### Injection du service

```php
use App\Service\YouTrustService;

class MonController extends AbstractController
{
    public function __construct(
        private YouTrustService $youTrustService
    ) {}
    
    public function maMethode()
    {
        // Utilisation du service...
    }
}
```

### Configuration des paramètres

Tous les paramètres sont configurables via des setters:

```php
// Configuration de base
$youTrustService
    ->setBaseUrl('https://api-sandbox.yousign.app')
    ->setApiToken('votre_token');

// Configuration des paramètres par défaut
$youTrustService
    ->setDefaultName('Convention de stage 2024')
    ->setDefaultCustomName('Mon Établissement')
    ->setDefaultRequestSubject('Convention de stage à signer')
    ->setDefaultRequestBody('Merci de signer cette convention.')
    ->setDefaultReminderSubject('[Rappel] Convention à signer')
    ->setDefaultReminderBody('Vous n\'avez pas eu le temps de signer?')
    ->setDefaultTimezone('Europe/Paris')
    ->setDefaultAuditTrailLocale('fr')
    ->setDefaultOrderedSigners(true)
    ->setDefaultSignersAllowedToDecline(false)
    ->setDefaultReminderIntervalInDays(1)
    ->setDefaultReminderMaxOccurrences(5);

// Configuration des signataires
$youTrustService
    ->setDefaultSignerLocale('fr')
    ->setDefaultSignatureLevel('electronic_signature')
    ->setDefaultDeliveryMode('email')
    ->setDefaultSignatureAuthenticationMode('otp_sms');

// Configuration des documents
$youTrustService
    ->setDefaultDocumentNature('signable_document')
    ->setDefaultParseAnchors(true);
```

### Méthodes API Individuelles

#### 1. Initier une Signature Request

```php
$signatureRequest = $youTrustService->initiateSignatureRequest([
    'name' => 'Ma Convention',
    'external_id' => 'CONV-2024-001',
    'custom_name' => 'Mon Organisation',
    'request_subject' => 'Convention à signer',
    'request_body' => 'Bonjour, merci de signer cette convention.',
]);

// Retourne: ['id' => '...', 'name' => '...', ...]
```

#### 2. Lister les Signature Requests

```php
$signatureRequests = $youTrustService->listSignatureRequests([
    'page' => 1,
    'per_page' => 10,
]);
```

#### 3. Annuler une Signature Request

```php
$result = $youTrustService->cancelSignatureRequest('signature_request_id');
```

#### 4. Uploader un document

```php
// À partir d'un fichier
$document = $youTrustService->uploadDocument(
    'signature_request_id',
    '/chemin/vers/convention.pdf',
    ['nature' => 'signable_document', 'parse_anchors' => true]
);

// À partir de contenu binaire
$document = $youTrustService->uploadDocumentFromContent(
    'signature_request_id',
    $pdfContent,
    'convention.pdf',
    ['nature' => 'signable_document']
);
```

#### 5. Lister les documents

```php
$documents = $youTrustService->listDocuments('signature_request_id');
```

#### 6. Supprimer un document

```php
$result = $youTrustService->deleteDocument('signature_request_id', 'document_id');
```

#### 7. Ajouter un signataire

```php
$signer = $youTrustService->addSigner('signature_request_id', [
    'info' => [
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
        'email' => 'jean.dupont@email.com',
        'phone_number' => '+33612345678',
        'locale' => 'fr',
    ],
    'signature_level' => 'electronic_signature',
    'delivery_mode' => 'email',
    'signature_authentication_mode' => 'otp_sms',
]);
```

#### 8. Lister les signataires

```php
$signers = $youTrustService->listSigners('signature_request_id');
```

#### 9. Supprimer un signataire

```php
$result = $youTrustService->deleteSigner('signature_request_id', 'signer_id');
```

#### 10. Activer une Signature Request

```php
$result = $youTrustService->activateSignatureRequest('signature_request_id');
```

### Méthode Principale: Workflow Complet

La méthode `createCompleteSignatureRequest()` enchaîne toutes les étapes:

```php
$result = $youTrustService->createCompleteSignatureRequest(
    // Paramètres de la Signature Request
    [
        'name' => 'Convention de stage - Étudiant X',
        'external_id' => 'CONV-2024-001',
        'custom_name' => 'Lycée Gabriel Fauré',
        'request_subject' => 'Convention de stage de Jean Dupont à signer',
        'request_body' => 'Merci d\'accueillir Jean Dupont et de signer sa convention.',
    ],
    // Chemin vers le document
    '/chemin/vers/convention.pdf',
    // Paramètres du document (optionnel)
    [
        'nature' => 'signable_document',
        'parse_anchors' => true,
    ],
    // Liste des signataires (jusqu'à 3)
    [
        [
            'info' => [
                'first_name' => 'Jean',
                'last_name' => 'Dupont',
                'email' => 'jean@entreprise.com',
                'phone_number' => '+33612345678',
            ],
        ],
        [
            'info' => [
                'first_name' => 'Marie',
                'last_name' => 'Martin',
                'email' => 'marie@entreprise.com',
                'phone_number' => '+33687654321',
            ],
        ],
        [
            'info' => [
                'first_name' => 'Pierre',
                'last_name' => 'Bernard',
                'email' => 'pierre@ecole.fr',
                'phone_number' => '+33611223344',
            ],
        ],
    ]
);
```

### Utilisation avec les DTOs

Pour une approche plus typée:

```php
use App\Service\YouTrustSignatureRequestDto;
use App\Service\YouTrustDocumentDto;
use App\Service\YouTrustSignerDto;

$signatureRequestDto = new YouTrustSignatureRequestDto(
    name: 'Convention de stage',
    externalId: 'CONV-2024-001',
    customName: 'Lycée Gabriel Fauré',
    requestSubject: 'Convention à signer',
    requestBody: 'Merci de signer cette convention.',
    auditTrailLocale: 'fr'
);

$documentDto = new YouTrustDocumentDto(
    filePath: '/chemin/vers/convention.pdf',
    nature: 'signable_document',
    parseAnchors: true
);

$signerDtos = [
    new YouTrustSignerDto(
        firstName: 'Jean',
        lastName: 'Dupont',
        email: 'jean@entreprise.com',
        phoneNumber: '+33612345678',
        locale: 'fr',
        signatureLevel: 'electronic_signature'
    ),
    new YouTrustSignerDto(
        firstName: 'Marie',
        lastName: 'Martin',
        email: 'marie@entreprise.com',
        phoneNumber: '+33687654321'
    ),
    new YouTrustSignerDto(
        firstName: 'Pierre',
        lastName: 'Bernard',
        email: 'pierre@ecole.fr'
    ),
];

$result = $youTrustService->createCompleteSignatureRequestWithDtos(
    $signatureRequestDto,
    $documentDto,
    $signerDtos
);
```

## Commande CLI

Une commande est disponible pour créer des Signature Requests depuis la ligne de commande:

```bash
# Aide
php bin/console app:yroutrust:create-signature-request --help

# Création d'une Signature Request
php bin/console app:yroutrust:create-signature-request \
    /chemin/vers/convention.pdf \
    --signer1="Jean,Dupont,jean@entreprise.com,+33612345678" \
    --signer2="Marie,Martin,marie@entreprise.com,+33687654321" \
    --signer3="Pierre,Bernard,pierre@ecole.fr" \
    --name="Convention de stage" \
    --subject="Convention à signer" \
    --external-id="CONV-2024-001"

# Mode test (dry-run)
php bin/console app:yroutrust:create-signature-request \
    /chemin/vers/convention.pdf \
    --signer1="Jean,Dupont,jean@entreprise.com" \
    --dry-run

# Sans activation automatique
php bin/console app:yroutrust:create-signature-request \
    /chemin/vers/convention.pdf \
    --signer1="Jean,Dupont,jean@entreprise.com" \
    --no-activate
```

## Contrôleur REST

Un contrôleur REST est disponible pour une intégration web:

### Endpoints disponibles

- `POST /api/yroutrust/signature-requests` - Créer une Signature Request
- `GET /api/yroutrust/signature-requests` - Lister les Signature Requests
- `POST /api/yroutrust/signature-requests/{id}/cancel` - Annuler une Signature Request
- `POST /api/yroutrust/signature-requests/{id}/activate` - Activer une Signature Request
- `GET /api/yroutrust/signature-requests/{id}/documents` - Lister les documents
- `DELETE /api/yroutrust/signature-requests/{id}/documents/{documentId}` - Supprimer un document
- `GET /api/yroutrust/signature-requests/{id}/signers` - Lister les signataires
- `POST /api/yroutrust/signature-requests/{id}/signers` - Ajouter un signataire
- `DELETE /api/yroutrust/signature-requests/{id}/signers/{signerId}` - Supprimer un signataire
- `POST /api/yroutrust/complete-signature-request` - Créer une Signature Request complète
- `GET /api/yroutrust/config` - Obtenir la configuration
- `PUT /api/yroutrust/config` - Mettre à jour la configuration

### Exemple de requête POST pour un workflow complet

```json
{
  "signature_request": {
    "name": "Convention de stage",
    "external_id": "CONV-2024-001",
    "custom_name": "Lycée Gabriel Fauré",
    "request_subject": "Convention à signer",
    "request_body": "Merci de signer cette convention.",
    "reminder_subject": "[Rappel] Convention à signer",
    "reminder_body": "Vous n'avez pas eu le temps de signer?"
  },
  "document_path": "/chemin/vers/convention.pdf",
  "document": {
    "nature": "signable_document",
    "parse_anchors": true
  },
  "signers": [
    {
      "info": {
        "first_name": "Jean",
        "last_name": "Dupont",
        "email": "jean@entreprise.com",
        "phone_number": "+33612345678",
        "locale": "fr"
      }
    },
    {
      "info": {
        "first_name": "Marie",
        "last_name": "Martin",
        "email": "marie@entreprise.com",
        "phone_number": "+33687654321",
        "locale": "fr"
      }
    },
    {
      "info": {
        "first_name": "Pierre",
        "last_name": "Bernard",
        "email": "pierre@ecole.fr",
        "phone_number": "+33611223344",
        "locale": "fr"
      }
    }
  ]
}
```

## Gestion des Erreurs

Le service gère les erreurs de manière transparente:

```php
try {
    $result = $youTrustService->createCompleteSignatureRequest(...);
} catch (\RuntimeException $e) {
    // Erreur métier ou API
    echo 'Erreur: ' . $e->getMessage();
} catch (TransportExceptionInterface $e) {
    // Problème de connexion
    echo 'Erreur de transport: ' . $e->getMessage();
}
```

## Personnalisation Avancée

### Utilisation avec des paramètres personnalisés par requête

```php
// Pour chaque méthode, vous pouvez override les paramètres par défaut
$signatureRequest = $youTrustService
    ->setDefaultName('Nom par défaut')  // Appliqué à toutes les requêtes
    ->initiateSignatureRequest([
        'name' => 'Nom spécifique',  // Override pour cette requête seulement
    ]);
```

### Journalisation

Le service utilise le LoggerInterface de Symfony pour journaliser toutes les requêtes API:

- Niveau `debug` pour les détails des requêtes
- Niveau `error` pour les erreurs API
- Niveau `info` pour les opérations réussies

## Bonnes Pratiques

1. **Sécurité**: Ne stockez jamais la clé API dans le code source. Utilisez toujours les variables d'environnement.

2. **Configuration**: Utilisez les setters dans un service dédié ou dans un contrôleur parent pour centraliser la configuration.

3. **Validation**: Validez toujours les données des signataires avant de les envoyer à l'API.

4. **Files**: Assurez-vous que les fichiers PDF existent et sont lisibles avant l'upload.

5. **Tests**: Testez toujours avec l'API sandbox (`https://api-sandbox.yousign.app`) avant de passer en production.

## Exemple Complet: Service Symfony Personnalisé

```php
namespace App\Service;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class MyYouTrustService
{
    private YouTrustService $youTrustService;
    private ParameterBagInterface $params;

    public function __construct(
        YouTrustService $youTrustService,
        ParameterBagInterface $params
    ) {
        $this->youTrustService = $youTrustService;
        $this->params = $params;
        
        // Configuration initiale
        $this->configure();
    }

    private function configure(): void
    {
        $this->youTrustService
            ->setDefaultCustomName(
                $this->params->get('yroutrust.default_custom_name', 'Mon Établissement')
            )
            ->setDefaultRequestSubject(
                $this->params->get('yroutrust.default_subject', 'Document à signer')
            )
            ->setDefaultRequestBody(
                $this->params->get('yroutrust.default_body', 'Merci de signer ce document.')
            );
    }

    public function createStageConvention(string $studentName, string $pdfPath, array $signersData): array
    {
        return $this->youTrustService->createCompleteSignatureRequest(
            [
                'name' => "Convention de stage - {$studentName}",
                'external_id' => 'STAGE-' . date('Y') . '-' . uniqid(),
                'request_subject' => "Convention de stage de {$studentName} à signer",
                'request_body' => "Merci d'accueillir {$studentName} et de signer sa convention de stage",
            ],
            $pdfPath,
            [],
            $signersData
        );
    }
}
```

## Migration depuis YouSign

Si vous migrez depuis l'API YouSign, notez que:

- Les endpoints sont similaires mais l'URL de base change
- Le nom du service change mais les fonctionnalités restent les mêmes
- La structure des données est compatible

## Support

Pour toute question ou problème:

1. Vérifiez les logs Symfony (`var/log/dev.log`)
2. Consultez la documentation officielle de YouTrust
3. Testez avec l'API sandbox
4. Vérifiez vos variables d'environnement

## Licence

Ce code fait partie de votre projet Symfony et suit sa licence.
