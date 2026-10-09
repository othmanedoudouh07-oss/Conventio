<?php

namespace App\Service;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Service Symfony pour interagir avec l'API YouTrust (ex-YouSign).
 *
 * Ce service permet de:
 * - Initier des Signature Requests
 * - Gérer les documents à signer
 * - Gérer les signataires
 * - Activer les Signature Requests
 *
 * @package App\Service
 */
class YouTrustService
{
    private HttpClientInterface $httpClient;
    private LoggerInterface $logger;

    // Configuration de base
    private string $baseUrl;
    private string $apiToken;
    
    // Stockage des logs pour affichage dans l'interface
    private array $logMessages = [];

    // Paramètres par défaut pour la création de Signature Request
    private string $defaultName = 'Convention de stage';
    private string $defaultExternalId = '';
    private string $defaultCustomName = 'Lycée Gabriel Fauré';
    private string $defaultSenderEmail = '';
    private string $defaultRequestSubject = 'Convention de stage à signer';
    private string $defaultRequestBody = 'Merci de signer cette convention de stage.';
    private string $defaultReminderSubject = '[Rappel]: Convention de stage à signer';
    private string $defaultReminderBody = 'Vous n\'avez pas eu le temps de signer?';
    private string $defaultTimezone = 'Europe/Paris';
    private string $defaultAuditTrailLocale = 'fr';
    private bool $defaultOrderedSigners = true;
    private bool $defaultSignersAllowedToDecline = false;
    private int $defaultReminderIntervalInDays = 1;
    private int $defaultReminderMaxOccurrences = 5;

    // Paramètres pour les signataires
    private string $defaultSignerLocale = 'fr';
    private string $defaultSignatureLevel = 'electronic_signature';
    private string $defaultDeliveryMode = 'email';
    private string $defaultSignatureAuthenticationMode = 'no_otp';

    // Paramètres pour les documents
    private string $defaultDocumentNature = 'signable_document';
    private bool $defaultParseAnchors = true;

    public function __construct(
        HttpClientInterface $httpClient,
        LoggerInterface $logger,
        string $baseUrl,
        string $apiToken
    ) {
        $this->httpClient = $httpClient;
        $this->logger = $logger;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->apiToken = $apiToken;
    }

    // ==================== SETTERS POUR LA CONFIGURATION ====================

    /**
     * Définit l'URL de base de l'API YouTrust.
     */
    public function setBaseUrl(string $baseUrl): self
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        return $this;
    }

    /**
     * Définit le token d'authentification Bearer.
     */
    public function setApiToken(string $apiToken): self
    {
        $this->apiToken = $apiToken;
        return $this;
    }

    /**
     * Définit le nom par défaut de la Signature Request.
     */
    public function setDefaultName(string $name): self
    {
        $this->defaultName = $name;
        return $this;
    }

    /**
     * Définit l'external_id par défaut.
     */
    public function setDefaultExternalId(string $externalId): self
    {
        $this->defaultExternalId = $externalId;
        return $this;
    }

    /**
     * Définit le custom_name pour l'expéditeur.
     */
    public function setDefaultCustomName(string $customName): self
    {
        $this->defaultCustomName = $customName;
        return $this;
    }

    /**
     * Définit l'email de l'expéditeur.
     */
    public function setDefaultSenderEmail(string $senderEmail): self
    {
        $this->defaultSenderEmail = $senderEmail;
        return $this;
    }

    /**
     * Définit le sujet du mail de demande de signature.
     */
    public function setDefaultRequestSubject(string $subject): self
    {
        $this->defaultRequestSubject = $subject;
        return $this;
    }

    /**
     * Définit le corps du mail de demande de signature.
     */
    public function setDefaultRequestBody(string $body): self
    {
        $this->defaultRequestBody = $body;
        return $this;
    }

    /**
     * Définit le sujet du mail de rappel.
     */
    public function setDefaultReminderSubject(string $subject): self
    {
        $this->defaultReminderSubject = $subject;
        return $this;
    }

    /**
     * Définit le corps du mail de rappel.
     */
    public function setDefaultReminderBody(string $body): self
    {
        $this->defaultReminderBody = $body;
        return $this;
    }

    /**
     * Définit le timezone.
     */
    public function setDefaultTimezone(string $timezone): self
    {
        $this->defaultTimezone = $timezone;
        return $this;
    }

    /**
     * Définit la locale pour l'audit trail.
     */
    public function setDefaultAuditTrailLocale(string $locale): self
    {
        $this->defaultAuditTrailLocale = $locale;
        return $this;
    }

    /**
     * Définit si les signataires doivent signer dans l'ordre.
     */
    public function setDefaultOrderedSigners(bool $ordered): self
    {
        $this->defaultOrderedSigners = $ordered;
        return $this;
    }

    /**
     * Définit si les signataires peuvent refuser de signer.
     */
    public function setDefaultSignersAllowedToDecline(bool $allowed): self
    {
        $this->defaultSignersAllowedToDecline = $allowed;
        return $this;
    }

    /**
     * Définit l'intervalle entre les rappels (en jours).
     */
    public function setDefaultReminderIntervalInDays(int $days): self
    {
        $this->defaultReminderIntervalInDays = $days;
        return $this;
    }

    /**
     * Définit le nombre maximum de rappels.
     */
    public function setDefaultReminderMaxOccurrences(int $max): self
    {
        $this->defaultReminderMaxOccurrences = $max;
        return $this;
    }

    /**
     * Définit la locale par défaut pour les signataires.
     */
    public function setDefaultSignerLocale(string $locale): self
    {
        $this->defaultSignerLocale = $locale;
        return $this;
    }

    /**
     * Définit le niveau de signature par défaut.
     */
    public function setDefaultSignatureLevel(string $level): self
    {
        $this->defaultSignatureLevel = $level;
        return $this;
    }

    /**
     * Définit le mode de livraison par défaut.
     */
    public function setDefaultDeliveryMode(string $mode): self
    {
        $this->defaultDeliveryMode = $mode;
        return $this;
    }

    /**
     * Définit le mode d'authentification de signature par défaut.
     */
    public function setDefaultSignatureAuthenticationMode(string $mode): self
    {
        $this->defaultSignatureAuthenticationMode = $mode;
        return $this;
    }

    /**
     * Définit la nature du document par défaut.
     */
    public function setDefaultDocumentNature(string $nature): self
    {
        $this->defaultDocumentNature = $nature;
        return $this;
    }

    /**
     * Définit si on doit parser les anchors par défaut.
     */
    public function setDefaultParseAnchors(bool $parse): self
    {
        $this->defaultParseAnchors = $parse;
        return $this;
    }

    // ==================== METHODES API ====================

    /**
     * 1. Initie une nouvelle Signature Request.
     *
     * @param array $overrides Paramètres spécifiques à cette requête (override les défauts)
     * @return array
     * @throws TransportExceptionInterface
     * @throws ClientExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ServerExceptionInterface
     */
    public function initiateSignatureRequest(array $overrides = []): array
    {
        $requestData = [
            'delivery_mode' => $this->defaultDeliveryMode,
            'reminder_settings' => [
                'interval_in_days' => $overrides['reminder_interval_in_days'] ?? $this->defaultReminderIntervalInDays,
                'max_occurrences' => $overrides['reminder_max_occurrences'] ?? $this->defaultReminderMaxOccurrences,
            ],
            'email_notification' => [
                'sender' => [
                    'type' => 'custom',
                    'custom_name' => $overrides['custom_name'] ?? $this->defaultCustomName,
                    'email' => $overrides['sender_email'] ?? $this->defaultSenderEmail,
                ],
                'custom_text' => [
                    'request_subject' => $overrides['request_subject'] ?? $this->defaultRequestSubject,
                    'request_body' => $overrides['request_body'] ?? $this->defaultRequestBody,
                    'reminder_subject' => $overrides['reminder_subject'] ?? $this->defaultReminderSubject,
                    'reminder_body' => $overrides['reminder_body'] ?? $this->defaultReminderBody,
                ],
            ],
            'name' => $overrides['name'] ?? $this->defaultName,
            'ordered_signers' => $this->normalizeBool($overrides['ordered_signers'] ?? $this->defaultOrderedSigners),
            'smart_anchors_resolution' => 'on_activation',
            'timezone' => $overrides['timezone'] ?? $this->defaultTimezone,
            'external_id' => $overrides['external_id'] ?? $this->defaultExternalId,
            'audit_trail_locale' => $overrides['audit_trail_locale'] ?? $this->defaultAuditTrailLocale,
            'signers_allowed_to_decline' => $this->normalizeBool($overrides['signers_allowed_to_decline'] ?? $this->defaultSignersAllowedToDecline),
        ];

        // Filtrer les valeurs null
        $requestData = array_filter($requestData, function($value) {
            return $value !== null && $value !== '';
        });

        $response = $this->httpClient->request('POST', $this->baseUrl . '/v3/signature_requests', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'json' => $requestData,
        ]);

        $this->logRequest('POST', '/v3/signature_requests', $requestData, $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 2. Liste toutes les Signature Requests.
     *
     * @param array $queryParams Paramètres de requête optionnels
     * @return array
     */
    public function listSignatureRequests(array $queryParams = []): array
    {
        $response = $this->httpClient->request('GET', $this->baseUrl . '/v3/signature_requests', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Accept' => 'application/json',
            ],
            'query' => $queryParams,
        ]);

        $this->logRequest('GET', '/v3/signature_requests', $queryParams, $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 3. Annule une Signature Request.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @return array
     */
    public function cancelSignatureRequest(string $signatureRequestId): array
    {
        $response = $this->httpClient->request('POST', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/cancel', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Accept' => 'application/json',
            ],
        ]);

        $this->logRequest('POST', '/v3/signature_requests/' . $signatureRequestId . '/cancel', [], $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 4. Upload un document à une Signature Request.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @param string $filePath Chemin vers le fichier à uploader
     * @param array $overrides Paramètres spécifiques à ce document
     * @return array
     */
    public function uploadDocument(string $signatureRequestId, string $filePath, array $overrides = []): array
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("Le fichier {$filePath} n'existe pas.");
        }

        $fileContent = file_get_contents($filePath);
        $fileName = basename($filePath);

        $formData = new FormDataPart([
            'file' => DataPart::fromPath($filePath),
            'nature' => $overrides['nature'] ?? $this->defaultDocumentNature,
            'parse_anchors' => $this->normalizeBool($overrides['parse_anchors'] ?? $this->defaultParseAnchors),
        ]);

        $response = $this->httpClient->request('POST', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/documents', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
            ] + $formData->getPreparedHeaders()->toArray(),
            'body' => $formData->bodyToIterable(),
        ]);

        $this->logRequest('POST', '/v3/signature_requests/' . $signatureRequestId . '/documents', [
            'file' => $fileName,
            'nature' => $overrides['nature'] ?? $this->defaultDocumentNature,
            'parse_anchors' => $overrides['parse_anchors'] ?? $this->defaultParseAnchors,
        ], $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 4b. Upload un document à partir de contenu binaire.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @param string $fileContent Contenu binaire du fichier
     * @param string $fileName Nom du fichier
     * @param array $overrides Paramètres spécifiques à ce document
     * @return array
     */
    public function uploadDocumentFromContent(string $signatureRequestId, string $fileContent, string $fileName, array $overrides = []): array
    {
        $formData = new FormDataPart([
            'file' => new DataPart($fileContent, $fileName),
            'nature' => $overrides['nature'] ?? $this->defaultDocumentNature,
            'parse_anchors' => $this->normalizeBool($overrides['parse_anchors'] ?? $this->defaultParseAnchors),
        ]);

        $response = $this->httpClient->request('POST', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/documents', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
            ] + $formData->getPreparedHeaders()->toArray(),
            'body' => $formData->bodyToIterable(),
        ]);

        $this->logRequest('POST', '/v3/signature_requests/' . $signatureRequestId . '/documents', [
            'file' => $fileName,
            'nature' => $overrides['nature'] ?? $this->defaultDocumentNature,
            'parse_anchors' => $overrides['parse_anchors'] ?? $this->defaultParseAnchors,
        ], $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 5. Liste les documents d'une Signature Request.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @return array
     */
    public function listDocuments(string $signatureRequestId): array
    {
        $response = $this->httpClient->request('GET', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/documents', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Accept' => 'application/json',
            ],
        ]);

        $this->logRequest('GET', '/v3/signature_requests/' . $signatureRequestId . '/documents', [], $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 6. Supprime un document d'une Signature Request.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @param string $documentId ID du document
     * @return array
     */
    public function deleteDocument(string $signatureRequestId, string $documentId): array
    {
        $response = $this->httpClient->request('DELETE', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/documents/' . $documentId, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Accept' => 'application/json',
            ],
        ]);

        $this->logRequest('DELETE', '/v3/signature_requests/' . $signatureRequestId . '/documents/' . $documentId, [], $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 7. Ajoute un signataire à une Signature Request.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @param array $signerData Données du signataire
     * @return array
     */
    public function addSigner(string $signatureRequestId, array $signerData): array
    {
        $defaultSignerData = [
            'info' => [
                'locale' => $this->defaultSignerLocale,
                'first_name' => '',
                'last_name' => '',
                'email' => '',
                'phone_number' => null,
            ],
            'signature_level' => $this->defaultSignatureLevel,
            'delivery_mode' => $this->defaultDeliveryMode,
            'signature_authentication_mode' => $this->defaultSignatureAuthenticationMode,
        ];

        $requestData = array_replace_recursive($defaultSignerData, $signerData);

        // Filtrer les valeurs null
        $requestData = array_filter($requestData, function($value) {
            return $value !== null && $value !== '';
        });

        $response = $this->httpClient->request('POST', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/signers', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'json' => $requestData,
        ]);

        $this->logRequest('POST', '/v3/signature_requests/' . $signatureRequestId . '/signers', $requestData, $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 8. Liste les signataires d'une Signature Request.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @return array
     */
    public function listSigners(string $signatureRequestId): array
    {
        $response = $this->httpClient->request('GET', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/signers', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Accept' => 'application/json',
            ],
        ]);

        $this->logRequest('GET', '/v3/signature_requests/' . $signatureRequestId . '/signers', [], $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 9. Supprime un signataire d'une Signature Request.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @param string $signerId ID du signataire
     * @return array
     */
    public function deleteSigner(string $signatureRequestId, string $signerId): array
    {
        $response = $this->httpClient->request('DELETE', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/signers/' . $signerId, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Accept' => 'application/json',
            ],
        ]);

        $this->logRequest('DELETE', '/v3/signature_requests/' . $signatureRequestId . '/signers/' . $signerId, [], $response->getStatusCode());

        return $this->handleResponse($response);
    }

    /**
     * 10. Active une Signature Request.
     *
     * @param string $signatureRequestId ID de la Signature Request
     * @return array
     */
    public function activateSignatureRequest(string $signatureRequestId): array
    {
        $response = $this->httpClient->request('POST', $this->baseUrl . '/v3/signature_requests/' . $signatureRequestId . '/activate', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiToken,
                'Accept' => 'application/json',
            ],
        ]);

        $this->logRequest('POST', '/v3/signature_requests/' . $signatureRequestId . '/activate', [], $response->getStatusCode());

        return $this->handleResponse($response);
    }

    // ==================== METHODE PRINCIPALE ====================

    /**
     * Méthode principale qui enchaîne toutes les étapes pour créer une Signature Request complète.
     *
     * Étapes:
     * 1. Initier la Signature Request
     * 2. Uploader le document
     * 3. Ajouter les 3 signataires
     * 4. Activer la Signature Request
     *
     * @param array $signatureRequestOverrides Paramètres pour la Signature Request
     * @param string $documentPath Chemin vers le document à signer
     * @param array $documentOverrides Paramètres pour le document
     * @param array $signers Liste des 3 signataires à ajouter
     * @return array Résultat final avec tous les IDs
     *
     * @throws TransportExceptionInterface
     * @throws ClientExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ServerExceptionInterface
     */
    public function createCompleteSignatureRequest(
        array $signatureRequestOverrides = [],
        string $documentPath,
        array $documentOverrides = [],
        array $signers = []
    ): array {
        $result = [];

        // Étape 1: Initier la Signature Request
        $signatureRequest = $this->initiateSignatureRequest($signatureRequestOverrides);
        $signatureRequestId = $signatureRequest['id'] ?? null;

        if (!$signatureRequestId) {
            throw new \RuntimeException('Impossible de créer la Signature Request: ID non retourné');
        }

        $result['signature_request'] = $signatureRequest;
        $result['signature_request_id'] = $signatureRequestId;

        // Étape 2: Uploader le document
        $document = $this->uploadDocument($signatureRequestId, $documentPath, $documentOverrides);
        $documentId = $document['id'] ?? null;

        if (!$documentId) {
            throw new \RuntimeException('Impossible d\'uploader le document: ID non retourné');
        }

        $result['document'] = $document;
        $result['document_id'] = $documentId;

        // Étape 3: Ajouter les 3 signataires
        $result['signers'] = [];

        if (empty($signers)) {
            throw new \InvalidArgumentException('Vous devez fournir au moins un signataire');
        }

        if (count($signers) > 3) {
            $this->logger->warning('YouTrustService: Plus de 3 signataires fournis, seuls les 3 premiers seront ajoutés');
            $signers = array_slice($signers, 0, 3);
        }

        foreach ($signers as $signerData) {
            $signer = $this->addSigner($signatureRequestId, $signerData);
            $signerId = $signer['id'] ?? null;

            if (!$signerId) {
                throw new \RuntimeException('Impossible d\'ajouter un signataire: ID non retourné');
            }

            $result['signers'][] = [
                'signer_data' => $signerData,
                'response' => $signer,
                'signer_id' => $signerId,
            ];
        }

        // Étape 4: Activer la Signature Request (désactivé pour éviter le double appel)
        // $activation = $this->activateSignatureRequest($signatureRequestId);
        // $result['activation'] = $activation;

        $this->logger->info('YouTrustService: Signature Request complète créée avec succès', [
            'signature_request_id' => $signatureRequestId,
            'document_id' => $documentId,
            'signers_count' => count($result['signers']),
        ]);

        return $result;
    }

    /**
     * Méthode pour créer une Signature Request complète avec 3 signataires en utilisant des DTOs.
     *
     * @param YouTrustSignatureRequestDto $signatureRequestDto
     * @param YouTrustDocumentDto $documentDto
     * @param YouTrustSignerDto[] $signerDtos
     * @return array
     */
    public function createCompleteSignatureRequestWithDtos(
        YouTrustSignatureRequestDto $signatureRequestDto,
        YouTrustDocumentDto $documentDto,
        array $signerDtos
    ): array {
        return $this->createCompleteSignatureRequest(
            $signatureRequestDto->toArray(),
            $documentDto->filePath,
            $documentDto->toArray(),
            array_map(function($dto) { return $dto->toArray(); }, $signerDtos)
        );
    }

    // ==================== UTILITAIRES ====================

    /**
     * Gère la réponse HTTP et retourne le contenu décodé.
     *
     * @param mixed $response
     * @return array
     */
    private function handleResponse($response): array
    {
        try {
            $statusCode = $response->getStatusCode();
            $content = $response->getContent(false);

            if ($statusCode >= 200 && $statusCode < 300) {
                $data = json_decode($content, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->logger->error('YouTrustService: Erreur de décodage JSON', [
                        'content' => $content,
                        'error' => json_last_error_msg(),
                    ]);
                    throw new \RuntimeException('Réponse invalide de l\'API: ' . json_last_error_msg());
                }
                return $data ?? [];
            }

            // Gestion des erreurs
            $this->logger->error('YouTrustService: Erreur API', [
                'status_code' => $statusCode,
                'content' => $content,
            ]);

            throw new \RuntimeException("Erreur API YouTrust: HTTP {$statusCode} - " . $content);

        } catch (TransportExceptionInterface $e) {
            $this->logger->error('YouTrustService: Erreur de transport', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Log une requête API.
     *
     * @param string $method
     * @param string $path
     * @param mixed $data
     * @param int $statusCode
     */
    private function logRequest(string $method, string $path, $data, int $statusCode): void
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'method' => $method,
            'path' => $path,
            'status_code' => $statusCode,
            'data' => is_array($data) ? $data : [],
        ];
        
        $this->logger->debug('YouTrustService: Requête API', $logEntry);
        
        // Stockage dans la propriété pour affichage dans l'interface
        $this->logMessages[] = $logEntry;
    }

    /**
     * Récupère tous les messages de log stockés.
     */
    public function getLogMessages(): array
    {
        return $this->logMessages;
    }

    /**
     * Vide les messages de log stockés.
     */
    public function clearLogMessages(): void
    {
        $this->logMessages = [];
    }

    /**
     * Normalise une valeur en booléen.
     * Convertit les chaînes comme "on", "1", "true", "yes" en true,
     * et les autres en false.
     */
    private function normalizeBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return in_array(strtolower($value), ['on', '1', 'true', 'yes']);
        }
        return (bool)$value;
    }

    // ==================== GETTERS ====================

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getApiToken(): string
    {
        return $this->apiToken;
    }
}

/**
 * DTO pour la création d'une Signature Request.
 */
class YouTrustSignatureRequestDto
{
    public function __construct(
        public ?string $name = null,
        public ?string $externalId = null,
        public ?string $customName = null,
        public ?string $requestSubject = null,
        public ?string $requestBody = null,
        public ?string $reminderSubject = null,
        public ?string $reminderBody = null,
        public ?string $timezone = null,
        public ?string $auditTrailLocale = null,
        public ?bool $orderedSigners = null,
        public ?bool $signersAllowedToDecline = null,
        public ?int $reminderIntervalInDays = null,
        public ?int $reminderMaxOccurrences = null
    ) {}

    public function toArray(): array
    {
        $data = [];

        if ($this->name !== null) $data['name'] = $this->name;
        if ($this->externalId !== null) $data['external_id'] = $this->externalId;
        if ($this->customName !== null) $data['custom_name'] = $this->customName;
        if ($this->requestSubject !== null) $data['request_subject'] = $this->requestSubject;
        if ($this->requestBody !== null) $data['request_body'] = $this->requestBody;
        if ($this->reminderSubject !== null) $data['reminder_subject'] = $this->reminderSubject;
        if ($this->reminderBody !== null) $data['reminder_body'] = $this->reminderBody;
        if ($this->timezone !== null) $data['timezone'] = $this->timezone;
        if ($this->auditTrailLocale !== null) $data['audit_trail_locale'] = $this->auditTrailLocale;
        if ($this->orderedSigners !== null) $data['ordered_signers'] = $this->orderedSigners;
        if ($this->signersAllowedToDecline !== null) $data['signers_allowed_to_decline'] = $this->signersAllowedToDecline;
        if ($this->reminderIntervalInDays !== null) $data['reminder_interval_in_days'] = $this->reminderIntervalInDays;
        if ($this->reminderMaxOccurrences !== null) $data['reminder_max_occurrences'] = $this->reminderMaxOccurrences;

        return $data;
    }
}

/**
 * DTO pour un document à signer.
 */
class YouTrustDocumentDto
{
    public function __construct(
        public string $filePath,
        public ?string $nature = null,
        public ?bool $parseAnchors = null
    ) {}

    public function toArray(): array
    {
        $data = [];
        if ($this->nature !== null) $data['nature'] = $this->nature;
        if ($this->parseAnchors !== null) $data['parse_anchors'] = $this->parseAnchors;
        return $data;
    }
}

/**
 * DTO pour un signataire.
 */
class YouTrustSignerDto
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $email,
        public ?string $phoneNumber = null,
        public ?string $locale = null,
        public ?string $signatureLevel = null,
        public ?string $deliveryMode = null,
        public ?string $signatureAuthenticationMode = null
    ) {}

    public function toArray(): array
    {
        $data = [
            'info' => [
                'first_name' => $this->firstName,
                'last_name' => $this->lastName,
                'email' => $this->email,
            ],
        ];

        if ($this->phoneNumber !== null) {
            $data['info']['phone_number'] = $this->phoneNumber;
        }
        if ($this->locale !== null) {
            $data['info']['locale'] = $this->locale;
        }
        if ($this->signatureLevel !== null) {
            $data['signature_level'] = $this->signatureLevel;
        }
        if ($this->deliveryMode !== null) {
            $data['delivery_mode'] = $this->deliveryMode;
        }
        if ($this->signatureAuthenticationMode !== null) {
            $data['signature_authentication_mode'] = $this->signatureAuthenticationMode;
        }

        return $data;
    }
}
