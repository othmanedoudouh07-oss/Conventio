<?php

namespace App\Service;

use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\Multipart\FormDataPart;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class YouTrustClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $youtrustBaseUrl,
        private string $youtrustApiKey,
    ) {
    }

    public function createSignatureRequest(string $name): array
    {
        $response = $this->httpClient->request('POST', $this->youtrustBaseUrl.'/signature_requests', [
            'headers' => ['Authorization' => 'Bearer '.$this->youtrustApiKey],
            'json' => [
                'name' => $name,
                'delivery_mode' => 'email',
            ],
        ]);

        return $response->toArray();
    }
    // 2. Ajouter un document (PDF)
    public function addDocument(string $signatureRequestId, string $filePath): array
    {
        $formData = new FormDataPart([
            'file' => DataPart::fromPath($filePath),
            'nature' => 'signable_document',
        ]);

        $response = $this->httpClient->request('POST',
            $this->youtrustBaseUrl.'/signature_requests/'.$signatureRequestId.'/documents', [
                'auth_bearer' => $this->youtrustApiKey,
                'headers' => $formData->getPreparedHeaders()->toArray(),
                'body' => $formData->bodyToIterable(),
            ]);

        return $response->toArray();
    }

// 3. Ajouter un signataire
    public function addSigner(string $signatureRequestId, string $documentId, string $firstName, string $lastName, string $email): array
    {
        $response = $this->httpClient->request('POST',
            $this->youtrustBaseUrl.'/signature_requests/'.$signatureRequestId.'/signers', [
                'auth_bearer' => $this->youtrustApiKey,
                'json' => [
                    'info' => [
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'email' => $email,
                        'locale' => 'fr',
                    ],
                    'signature_level' => 'electronic_signature',
                    'signature_authentication_mode' => 'no_otp',
                    'fields' => [[
                        'type' => 'signature',
                        'document_id' => $documentId,
                        'page' => 1,
                        'x' => 77,
                        'y' => 581,
                    ]],
                ],
            ]);

        return $response->toArray();
    }

// 4. Activer la signature request (envoie l'email au signataire)
    public function activate(string $signatureRequestId): array
    {
        $response = $this->httpClient->request('POST',
            $this->youtrustBaseUrl.'/signature_requests/'.$signatureRequestId.'/activate', [
                'auth_bearer' => $this->youtrustApiKey,
            ]);

        return $response->toArray();
    }
}
