<?php

namespace App\Controller;

use App\Service\YouTrustService;
use App\Service\YouTrustSignatureRequestDto;
use App\Service\YouTrustDocumentDto;
use App\Service\YouTrustSignerDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Contrôleur de test pour YouTrustService.
 *
 * Ce contrôleur permet de tester toutes les fonctionnalités du service YouTrust
 * via une interface web simple et interactive.
 *
 * ATTENTION: Ce contrôleur ne doit être utilisé qu'en environnement de développement!
 */
#[Route('/test/yroutrust')]
class TestYouTrustController extends AbstractController
{
    public function __construct(
        private YouTrustService $youTrustService
    ) {}

    /**
     * Méthode helper pour rendre une vue avec les logs YouTrust.
     */
    private function renderWithLogs(string $view, array $data = []): Response
    {
        $data['logs'] = $this->youTrustService->getLogMessages();
        $this->youTrustService->clearLogMessages();
        return $this->render($view, $data);
    }

    // ==================== PAGE D'ACCUEIL ====================

    /**
     * Page principale du testeur YouTrust
     */
    #[Route('/', name: 'test_yroutrust_index')]
    public function index(): Response
    {
        // Vérifier l'environnement
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Ce contrôleur est uniquement disponible en développement');
        }

        $baseUrl = $this->youTrustService->getBaseUrl();
        $apiToken = substr($this->youTrustService->getApiToken(), 0, 8) . '...';

        return $this->renderWithLogs('test_youtrust/index.html.twig', [
            'base_url' => $baseUrl,
            'api_token' => $apiToken,
            'service_class' => YouTrustService::class,
        ]);
    }

    // ==================== CONFIGURATION ====================

    /**
     * Affiche et permet de tester la configuration
     */
    #[Route('/config', name: 'test_yroutrust_config')]
    public function testConfig(): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        return $this->renderWithLogs('test_youtrust/config.html.twig', [
            'base_url' => $this->youTrustService->getBaseUrl(),
            'api_token' => substr($this->youTrustService->getApiToken(), 0, 8) . '...',
        ]);
    }

    /**
     * Met à jour la configuration temporairement (pour la session)
     */
    #[Route('/config/update', name: 'test_yroutrust_config_update', methods: ['POST'])]
    public function updateConfig(Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        $data = $request->request->all();

        if (isset($data['base_url']) && !empty($data['base_url'])) {
            $this->youTrustService->setBaseUrl($data['base_url']);
            $this->addFlash('success', 'URL de base mise à jour');
        }

        if (isset($data['api_token']) && !empty($data['api_token'])) {
            $this->youTrustService->setApiToken($data['api_token']);
            $this->addFlash('success', 'Token API mis à jour');
        }

        // Mettre à jour les paramètres par défaut
        $defaults = [
            'name', 'external_id', 'custom_name', 'request_subject', 'request_body',
            'reminder_subject', 'reminder_body', 'timezone', 'audit_trail_locale',
            'ordered_signers', 'signers_allowed_to_decline', 'reminder_interval_in_days',
            'reminder_max_occurrences', 'signer_locale', 'signature_level',
            'delivery_mode', 'signature_authentication_mode', 'document_nature',
            'parse_anchors'
        ];

        foreach ($defaults as $param) {
            if (isset($data[$param]) && !empty($data[$param])) {
                $method = 'setDefault' . str_replace('_', '', ucwords($param, '_'));
                if (method_exists($this->youTrustService, $method)) {
                    $value = $data[$param];
                    if (in_array($param, ['ordered_signers', 'signers_allowed_to_decline', 'parse_anchors'])) {
                        $value = $value === 'on' || $value === '1' || $value === 'true';
                    } elseif (in_array($param, ['reminder_interval_in_days', 'reminder_max_occurrences'])) {
                        $value = (int)$value;
                    }
                    $this->youTrustService->$method($value);
                    $this->addFlash('success', "Paramètre '{$param}' mis à jour");
                }
            }
        }

        return $this->redirectToRoute('test_yroutrust_config');
    }

    // ==================== TESTS SIGNATURE REQUESTS ====================

    /**
     * Teste la création d'une Signature Request
     */
    #[Route('/signature-request/create', name: 'test_yroutrust_sr_create')]
    public function testCreateSignatureRequest(Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        // Debug: vérifions la méthode HTTP
        if (!$request->isMethod('POST') && !$request->isMethod('GET')) {
            $this->addFlash('error', 'Méthode HTTP invalide: ' . $request->getMethod());
        }

        if ($request->isMethod('POST')) {
            // Message de debug : le formulaire a été soumis
            $this->addFlash('info', 'Formulaire soumis avec succès. Traitement en cours...');

            try {
                $data = $request->request->all();

                $result = $this->youTrustService->initiateSignatureRequest($data);

                return $this->renderWithLogs('test_youtrust/result.html.twig', [
                    'title' => 'Création de Signature Request',
                    'result' => $result,
                    'raw' => json_encode($result, JSON_PRETTY_PRINT),
                    'signature_request_id' => $result['id'] ?? null,
                ]);
            } catch (\Exception $e) {
                return $this->renderWithLogs('test_youtrust/error.html.twig', [
                    'title' => 'Erreur - Création de Signature Request',
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return $this->renderWithLogs('test_youtrust/signature_request_create.html.twig');
    }

    /**
     * Teste la liste des Signature Requests
     */
    #[Route('/signature-requests/list', name: 'test_yroutrust_sr_list')]
    public function testListSignatureRequests(Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        try {
            $page = $request->query->getInt('page', 1);
            $perPage = $request->query->getInt('per_page', 10);

            $result = $this->youTrustService->listSignatureRequests([
                'page' => $page,
                'per_page' => $perPage,
            ]);

            // YouTrust API returns: { meta: {...}, data: [...] }
            // So we extract the data array for the template
            $signatureRequests = $result['data'] ?? [];
            $nextCursor = $result['meta']['next_cursor'] ?? null;

            return $this->renderWithLogs('test_youtrust/signature_requests_list.html.twig', [
                'signature_requests' => $signatureRequests,
                'page' => $page,
                'per_page' => $perPage,
                'next_cursor' => $nextCursor,
                'raw' => json_encode($result, JSON_PRETTY_PRINT),
            ]);
        } catch (\Exception $e) {
            return $this->renderWithLogs('test_youtrust/error.html.twig', [
                'title' => 'Erreur - Liste des Signature Requests',
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Teste l'annulation d'une Signature Request
     */
    #[Route('/signature-request/{id}/cancel', name: 'test_yroutrust_sr_cancel')]
    public function testCancelSignatureRequest(string $id, Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        try {
            $result = $this->youTrustService->cancelSignatureRequest($id);

            return $this->renderWithLogs('test_youtrust/result.html.twig', [
                'title' => 'Annulation de Signature Request',
                'result' => $result,
                'raw' => json_encode($result, JSON_PRETTY_PRINT),
                'signature_request_id' => $id,
            ]);
        } catch (\Exception $e) {
            return $this->renderWithLogs('test_youtrust/error.html.twig', [
                'title' => 'Erreur - Annulation de Signature Request',
                'error' => $e->getMessage(),
            ]);
        }
    }

    // ==================== TESTS DOCUMENTS ====================

    /**
     * Teste l'upload d'un document
     */
    #[Route('/signature-request/{id}/document/upload', name: 'test_yroutrust_doc_upload')]
    public function testUploadDocument(string $id, Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        if ($request->isMethod('POST')) {
            try {
                $file = $request->files->get('document');

                if (!$file instanceof UploadedFile) {
                    $this->addFlash('error', 'Veuillez sélectionner un fichier');
                    return $this->redirect($request->headers->get('referer'));
                }

                // Sauvegarder temporairement le fichier
                $tempPath = sys_get_temp_dir() . '/' . uniqid() . '.pdf';
                $file->move(sys_get_temp_dir(), basename($tempPath));

                $data = $request->request->all();
                $overrides = [];
                if (isset($data['nature'])) {
                    $overrides['nature'] = $data['nature'];
                }
                if (isset($data['parse_anchors'])) {
                    $overrides['parse_anchors'] = $data['parse_anchors'] === 'on';
                }

                $result = $this->youTrustService->uploadDocument($id, $tempPath, $overrides);

                // Nettoyer le fichier temporaire
                if (file_exists($tempPath)) {
                    unlink($tempPath);
                }

                return $this->renderWithLogs('test_youtrust/result.html.twig', [
                    'title' => 'Upload de Document',
                    'result' => $result,
                    'raw' => json_encode($result, JSON_PRETTY_PRINT),
                    'signature_request_id' => $id,
                    'document_id' => $result['id'] ?? null,
                ]);
            } catch (\Exception $e) {
                return $this->renderWithLogs('test_youtrust/error.html.twig', [
                    'title' => 'Erreur - Upload de Document',
                    'error' => $e->getMessage(),
                    'signature_request_id' => $id,
                ]);
            }
        }

        return $this->renderWithLogs('test_youtrust/document_upload.html.twig', [
            'signature_request_id' => $id,
        ]);
    }

    /**
     * Teste la liste des documents
     */
    #[Route('/signature-request/{id}/documents', name: 'test_yroutrust_docs_list')]
    public function testListDocuments(string $id): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        try {
            $result = $this->youTrustService->listDocuments($id);

            return $this->renderWithLogs('test_youtrust/documents_list.html.twig', [
                'signature_request_id' => $id,
                'documents' => $result,
                'raw' => json_encode($result, JSON_PRETTY_PRINT),
            ]);
        } catch (\Exception $e) {
            return $this->renderWithLogs('test_youtrust/error.html.twig', [
                'title' => 'Erreur - Liste des Documents',
                'error' => $e->getMessage(),
                'signature_request_id' => $id,
            ]);
        }
    }

    /**
     * Teste la suppression d'un document
     */
    #[Route('/signature-request/{srId}/document/{docId}/delete', name: 'test_yroutrust_doc_delete')]
    public function testDeleteDocument(string $srId, string $docId, Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        if ($request->isMethod('POST')) {
            try {
                $result = $this->youTrustService->deleteDocument($srId, $docId);

                return $this->renderWithLogs('test_youtrust/result.html.twig', [
                    'title' => 'Suppression de Document',
                    'result' => $result,
                    'raw' => json_encode($result, JSON_PRETTY_PRINT),
                    'signature_request_id' => $srId,
                    'document_id' => $docId,
                ]);
            } catch (\Exception $e) {
                return $this->renderWithLogs('test_youtrust/error.html.twig', [
                    'title' => 'Erreur - Suppression de Document',
                    'error' => $e->getMessage(),
                    'signature_request_id' => $srId,
                    'document_id' => $docId,
                ]);
            }
        }

        return $this->renderWithLogs('test_youtrust/document_delete_confirm.html.twig', [
            'signature_request_id' => $srId,
            'document_id' => $docId,
        ]);
    }

    // ==================== TESTS SIGNERS ====================

    /**
     * Teste l'ajout d'un signataire
     */
    #[Route('/signature-request/{id}/signer/add', name: 'test_yroutrust_signer_add')]
    public function testAddSigner(string $id, Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        if ($request->isMethod('POST')) {
            try {
                $data = $request->request->all();

                $signerData = [
                    'info' => [
                        'first_name' => $data['first_name'],
                        'last_name' => $data['last_name'],
                        'email' => $data['email'],
                        'locale' => $data['locale'] ?? 'fr',
                    ],
                ];

                if (!empty($data['phone_number'])) {
                    $signerData['info']['phone_number'] = $data['phone_number'];
                }

                if (!empty($data['signature_level'])) {
                    $signerData['signature_level'] = $data['signature_level'];
                }

                if (!empty($data['delivery_mode'])) {
                    $signerData['delivery_mode'] = $data['delivery_mode'];
                }

                if (!empty($data['signature_authentication_mode'])) {
                    $signerData['signature_authentication_mode'] = $data['signature_authentication_mode'];
                }

                $result = $this->youTrustService->addSigner($id, $signerData);

                return $this->renderWithLogs('test_youtrust/result.html.twig', [
                    'title' => 'Ajout de Signataire',
                    'result' => $result,
                    'raw' => json_encode($result, JSON_PRETTY_PRINT),
                    'signature_request_id' => $id,
                    'signer_id' => $result['id'] ?? null,
                ]);
            } catch (\Exception $e) {
                return $this->renderWithLogs('test_youtrust/error.html.twig', [
                    'title' => 'Erreur - Ajout de Signataire',
                    'error' => $e->getMessage(),
                    'signature_request_id' => $id,
                ]);
            }
        }

        return $this->renderWithLogs('test_youtrust/signer_add.html.twig', [
            'signature_request_id' => $id,
        ]);
    }

    /**
     * Teste la liste des signataires
     */
    #[Route('/signature-request/{id}/signers', name: 'test_yroutrust_signers_list')]
    public function testListSigners(string $id): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        try {
            $result = $this->youTrustService->listSigners($id);

            return $this->renderWithLogs('test_youtrust/signers_list.html.twig', [
                'signature_request_id' => $id,
                'signers' => $result,
                'raw' => json_encode($result, JSON_PRETTY_PRINT),
            ]);
        } catch (\Exception $e) {
            return $this->renderWithLogs('test_youtrust/error.html.twig', [
                'title' => 'Erreur - Liste des Signataires',
                'error' => $e->getMessage(),
                'signature_request_id' => $id,
            ]);
        }
    }

    /**
     * Teste la suppression d'un signataire
     */
    #[Route('/signature-request/{srId}/signer/{signerId}/delete', name: 'test_yroutrust_signer_delete')]
    public function testDeleteSigner(string $srId, string $signerId, Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        if ($request->isMethod('POST')) {
            try {
                $result = $this->youTrustService->deleteSigner($srId, $signerId);

                return $this->renderWithLogs('test_youtrust/result.html.twig', [
                    'title' => 'Suppression de Signataire',
                    'result' => $result,
                    'raw' => json_encode($result, JSON_PRETTY_PRINT),
                    'signature_request_id' => $srId,
                    'signer_id' => $signerId,
                ]);
            } catch (\Exception $e) {
                return $this->renderWithLogs('test_youtrust/error.html.twig', [
                    'title' => 'Erreur - Suppression de Signataire',
                    'error' => $e->getMessage(),
                    'signature_request_id' => $srId,
                    'signer_id' => $signerId,
                ]);
            }
        }

        return $this->renderWithLogs('test_youtrust/signer_delete_confirm.html.twig', [
            'signature_request_id' => $srId,
            'signer_id' => $signerId,
        ]);
    }

    // ==================== TESTS ACTIVATION ====================

    /**
     * Teste l'activation d'une Signature Request
     */
    #[Route('/signature-request/{id}/activate', name: 'test_yroutrust_sr_activate')]
    public function testActivateSignatureRequest(string $id, Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        if ($request->isMethod('POST')) {
            try {
                $result = $this->youTrustService->activateSignatureRequest($id);

                $this->addFlash('success', 'Signature Request activée avec succès! Les emails vont être envoyés.');

                return $this->renderWithLogs('test_youtrust/result.html.twig', [
                    'title' => 'Activation de Signature Request',
                    'result' => $result,
                    'raw' => json_encode($result, JSON_PRETTY_PRINT),
                    'signature_request_id' => $id,
                ]);
            } catch (\Exception $e) {
                return $this->renderWithLogs('test_youtrust/error.html.twig', [
                    'title' => 'Erreur - Activation de Signature Request',
                    'error' => $e->getMessage(),
                    'signature_request_id' => $id,
                ]);
            }
        }

        return $this->renderWithLogs('test_youtrust/activate_confirm.html.twig', [
            'signature_request_id' => $id,
        ]);
    }

    // ==================== TEST WORKFLOW COMPLET ====================

    /**
     * Teste le workflow complet (création + document + signataires + activation)
     */
    #[Route('/workflow', name: 'test_yroutrust_workflow')]
    public function testCompleteWorkflow(Request $request): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        if ($request->isMethod('POST')) {
            try {
                $data = $request->request->all();
                $file = $request->files->get('document');

                if (!$file instanceof UploadedFile) {
                    $this->addFlash('error', 'Veuillez sélectionner un fichier PDF');
                    return $this->redirectToRoute('test_yroutrust_workflow');
                }

                // Sauvegarder temporairement le fichier
                $tempPath = sys_get_temp_dir() . '/' . uniqid() . '.pdf';
                $file->move(sys_get_temp_dir(), basename($tempPath));

                // Préparer les données de la Signature Request
                $srData = [
                    'name' => $data['name'] ?? 'Convention de stage - ' . date('Y-m-d'),
                    'external_id' => $data['external_id'] ?? 'WORKFLOW-' . uniqid(),
                    'custom_name' => $data['custom_name'] ?? 'Mon Organisation',
                    'sender_email' => $data['sender_email'] ?? '',
                    'request_subject' => $data['request_subject'] ?? 'Convention à signer',
                    'request_body' => $data['request_body'] ?? 'Merci de signer cette convention.',
                    'reminder_subject' => $data['reminder_subject'] ?? '[Rappel] Convention à signer',
                    'reminder_body' => $data['reminder_body'] ?? 'Vous n\'avez pas eu le temps de signer?',
                ];

                // Préparer les signataires
                $signers = [];
                $signerCount = min(3, (int)($data['signer_count'] ?? 1));

                for ($i = 1; $i <= $signerCount; $i++) {
                    if (!empty($data["signer_{$i}_email"])) {
                        $signers[] = [
                            'info' => [
                                'first_name' => $data["signer_{$i}_first_name"] ?? 'Signataire ' . $i,
                                'last_name' => $data["signer_{$i}_last_name"] ?? 'Test',
                                'email' => $data["signer_{$i}_email"],
                                'phone_number' => $data["signer_{$i}_phone"] ?? null,
                                'locale' => $data["signer_{$i}_locale"] ?? 'fr',
                            ],
                            'signature_level' => $data["signer_{$i}_signature_level"] ?? 'electronic_signature',
                            'delivery_mode' => $data["signer_{$i}_delivery_mode"] ?? 'email',
                            'signature_authentication_mode' => $data["signer_{$i}_auth_mode"] ?? 'no_otp',
                        ];
                    }
                }

                if (empty($signers)) {
                    $this->addFlash('error', 'Vous devez ajouter au moins un signataire');
                    if (file_exists($tempPath)) {
                        unlink($tempPath);
                    }
                    return $this->redirectToRoute('test_yroutrust_workflow');
                }

                // Exécuter le workflow
                $result = $this->youTrustService->createCompleteSignatureRequest(
                    $srData,
                    $tempPath,
                    [
                        'nature' => $data['document_nature'] ?? 'signable_document',
                        'parse_anchors' => ($data['parse_anchors'] ?? 'on') === 'on',
                    ],
                    $signers
                );

                // Nettoyer le fichier temporaire
                if (file_exists($tempPath)) {
                    unlink($tempPath);
                }

                // Activer si demandé
                if (isset($data['activate']) && $data['activate'] === 'on') {
                    $activation = $this->youTrustService->activateSignatureRequest(
                        $result['signature_request_id']
                    );
                    $result['activation'] = $activation;
                    $this->addFlash('success', 'Signature Request créée et activée!');
                } else {
                    $this->addFlash('warning', 'Signature Request créée mais non activée. Vous devez l\'activer manuellement.');
                }

                return $this->renderWithLogs('test_youtrust/workflow_result.html.twig', [
                    'result' => $result,
                    'raw' => json_encode($result, JSON_PRETTY_PRINT),
                    'signature_request_id' => $result['signature_request_id'],
                    'document_id' => $result['document_id'] ?? null,
                    'signers' => $result['signers'] ?? [],
                    'logs' => $logs,
                ]);
            } catch (\Exception $e) {
                if (isset($tempPath) && file_exists($tempPath)) {
                    unlink($tempPath);
                }
                return $this->renderWithLogs('test_youtrust/error.html.twig', [
                    'title' => 'Erreur - Workflow Complet',
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        return $this->renderWithLogs('test_youtrust/workflow.html.twig', [
            'logs' => $this->youTrustService->getLogMessages(),
        ]);
    }

    // ==================== UTILITAIRES ====================

    /**
     * Affiche les informations d'une Signature Request
     */
    #[Route('/signature-request/{id}/info', name: 'test_yroutrust_sr_info')]
    public function showSignatureRequestInfo(string $id): Response
    {
        if ($this->getParameter('kernel.environment') !== 'dev') {
            throw $this->createAccessDeniedException('Accès refusé');
        }

        try {
            $sr = null;
            $documents = [];
            $signers = [];

            // Essayer de récupérer les infos (malheureusement l'API YouTrust ne permet pas de get par ID)
            // Donc on affiche juste l'ID
            return $this->renderWithLogs('test_youtrust/signature_request_info.html.twig', [
                'signature_request_id' => $id,
                'documents' => $documents,
                'signers' => $signers,
            ]);
        } catch (\Exception $e) {
            return $this->renderWithLogs('test_youtrust/error.html.twig', [
                'title' => 'Erreur - Informations Signature Request',
                'error' => $e->getMessage(),
                'signature_request_id' => $id,
            ]);
        }
    }
}
