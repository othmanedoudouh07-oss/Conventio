<?php

namespace App\Controller;

use App\Service\YouTrustService;
use App\Service\YouTrustSignatureRequestDto;
use App\Service\YouTrustDocumentDto;
use App\Service\YouTrustSignerDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contrôleur pour gérer les interactions avec l'API YouTrust.
 * 
 * Ce contrôleur fournit des endpoints REST pour:
 * - Créer des Signature Requests complètes
 * - Gérer les Signature Requests
 * - Gérer les documents
 * - Gérer les signataires
 */
class YouTrustController extends AbstractController
{
    public function __construct(
        private YouTrustService $youTrustService
    ) {}

    // ==================== SIGNATURE REQUESTS ====================

    /**
     * @Route("/api/yroutrust/signature-requests", name="yroutrust_create_signature_request", methods={"POST"})
     */
    public function createSignatureRequest(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            $signatureRequest = $this->youTrustService->initiateSignatureRequest(
                $data ?? []
            );

            return new JsonResponse($signatureRequest, Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/api/yroutrust/signature-requests", name="yroutrust_list_signature_requests", methods={"GET"})
     */
    public function listSignatureRequests(Request $request): JsonResponse
    {
        try {
            $queryParams = $request->query->all();
            
            $signatureRequests = $this->youTrustService->listSignatureRequests(
                $queryParams
            );

            return new JsonResponse($signatureRequests);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/api/yroutrust/signature-requests/{id}/cancel", name="yroutrust_cancel_signature_request", methods={"POST"})
     */
    public function cancelSignatureRequest(string $id): JsonResponse
    {
        try {
            $result = $this->youTrustService->cancelSignatureRequest($id);

            return new JsonResponse($result);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/api/yroutrust/signature-requests/{id}/activate", name="yroutrust_activate_signature_request", methods={"POST"})
     */
    public function activateSignatureRequest(string $id): JsonResponse
    {
        try {
            $result = $this->youTrustService->activateSignatureRequest($id);

            return new JsonResponse($result);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    // ==================== DOCUMENTS ====================

    /**
     * @Route("/api/yroutrust/signature-requests/{id}/documents", name="yroutrust_list_documents", methods={"GET"})
     */
    public function listDocuments(string $id): JsonResponse
    {
        try {
            $documents = $this->youTrustService->listDocuments($id);

            return new JsonResponse($documents);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/api/yroutrust/signature-requests/{id}/documents/{documentId}", name="yroutrust_delete_document", methods={"DELETE"})
     */
    public function deleteDocument(string $id, string $documentId): JsonResponse
    {
        try {
            $result = $this->youTrustService->deleteDocument($id, $documentId);

            return new JsonResponse($result);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    // ==================== SIGNERS ====================

    /**
     * @Route("/api/yroutrust/signature-requests/{id}/signers", name="yroutrust_list_signers", methods={"GET"})
     */
    public function listSigners(string $id): JsonResponse
    {
        try {
            $signers = $this->youTrustService->listSigners($id);

            return new JsonResponse($signers);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/api/yroutrust/signature-requests/{id}/signers", name="yroutrust_create_signer", methods={"POST"})
     */
    public function createSigner(string $id, Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            $signer = $this->youTrustService->addSigner($id, $data ?? []);

            return new JsonResponse($signer, Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/api/yroutrust/signature-requests/{id}/signers/{signerId}", name="yroutrust_delete_signer", methods={"DELETE"})
     */
    public function deleteSigner(string $id, string $signerId): JsonResponse
    {
        try {
            $result = $this->youTrustService->deleteSigner($id, $signerId);

            return new JsonResponse($result);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    // ==================== WORKFLOW COMPLET ====================

    /**
     * @Route("/api/yroutrust/complete-signature-request", name="yroutrust_create_complete_signature_request", methods={"POST"})
     */
    public function createCompleteSignatureRequest(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!isset($data['document_path'])) {
                return new JsonResponse([
                    'error' => 'Le champ document_path est requis',
                ], Response::HTTP_BAD_REQUEST);
            }

            if (!isset($data['signers']) || count($data['signers']) === 0) {
                return new JsonResponse([
                    'error' => 'Au moins un signataire est requis',
                ], Response::HTTP_BAD_REQUEST);
            }

            $result = $this->youTrustService->createCompleteSignatureRequest(
                $data['signature_request'] ?? [],
                $data['document_path'],
                $data['document'] ?? [],
                $data['signers']
            );

            return new JsonResponse($result, Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/api/yroutrust/complete-signature-request-dto", name="yroutrust_create_complete_signature_request_dto", methods={"POST"})
     */
    public function createCompleteSignatureRequestWithDtos(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (!isset($data['document']['file_path'])) {
                return new JsonResponse([
                    'error' => 'Le champ document.file_path est requis',
                ], Response::HTTP_BAD_REQUEST);
            }

            if (!isset($data['signers']) || count($data['signers']) === 0) {
                return new JsonResponse([
                    'error' => 'Au moins un signataire est requis',
                ], Response::HTTP_BAD_REQUEST);
            }

            // Création des DTOs
            $signatureRequestDto = new YouTrustSignatureRequestDto(
                $data['signature_request']['name'] ?? null,
                $data['signature_request']['external_id'] ?? null,
                $data['signature_request']['custom_name'] ?? null,
                $data['signature_request']['request_subject'] ?? null,
                $data['signature_request']['request_body'] ?? null,
                $data['signature_request']['reminder_subject'] ?? null,
                $data['signature_request']['reminder_body'] ?? null,
                $data['signature_request']['timezone'] ?? null,
                $data['signature_request']['audit_trail_locale'] ?? null,
                $data['signature_request']['ordered_signers'] ?? null,
                $data['signature_request']['signers_allowed_to_decline'] ?? null,
                $data['signature_request']['reminder_interval_in_days'] ?? null,
                $data['signature_request']['reminder_max_occurrences'] ?? null
            );

            $documentDto = new YouTrustDocumentDto(
                $data['document']['file_path'],
                $data['document']['nature'] ?? null,
                $data['document']['parse_anchors'] ?? null
            );

            $signerDtos = [];
            foreach ($data['signers'] as $signerData) {
                $signerDtos[] = new YouTrustSignerDto(
                    $signerData['first_name'],
                    $signerData['last_name'],
                    $signerData['email'],
                    $signerData['phone_number'] ?? null,
                    $signerData['locale'] ?? null,
                    $signerData['signature_level'] ?? null,
                    $signerData['delivery_mode'] ?? null,
                    $signerData['signature_authentication_mode'] ?? null
                );
            }

            $result = $this->youTrustService->createCompleteSignatureRequestWithDtos(
                $signatureRequestDto,
                $documentDto,
                $signerDtos
            );

            return new JsonResponse($result, Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    // ==================== CONFIGURATION ====================

    /**
     * @Route("/api/yroutrust/config", name="yroutrust_get_config", methods={"GET"})
     */
    public function getConfig(): JsonResponse
    {
        try {
            return new JsonResponse([
                'base_url' => $this->youTrustService->getBaseUrl(),
                'api_token' => substr($this->youTrustService->getApiToken(), 0, 5) . '...', // Masqué pour la sécurité
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * @Route("/api/yroutrust/config", name="yroutrust_update_config", methods={"PUT"})
     */
    public function updateConfig(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            if (isset($data['base_url'])) {
                $this->youTrustService->setBaseUrl($data['base_url']);
            }
            
            if (isset($data['api_token'])) {
                $this->youTrustService->setApiToken($data['api_token']);
            }
            
            if (isset($data['defaults'])) {
                foreach ($data['defaults'] as $key => $value) {
                    $method = 'setDefault' . str_replace('_', '', ucwords($key, '_'));
                    if (method_exists($this->youTrustService, $method)) {
                        $this->youTrustService->$method($value);
                    }
                }
            }

            return new JsonResponse([
                'message' => 'Configuration mise à jour avec succès',
                'base_url' => $this->youTrustService->getBaseUrl(),
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }
}
