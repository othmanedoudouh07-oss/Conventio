<?php

namespace App\Controller\Security;

use App\Service\YouTrustClient;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ServiceController extends AbstractController
{
    #[Route('/signature/test', methods: ['GET'])]
    public function test(YouTrustClient $youtrust): JsonResponse
    {
        return $this->json($youtrust->createSignatureRequest('test'));
    }

    #[Route('/signature/full', methods: ['GET'])]
    public function full(YouTrustClient $youtrust): JsonResponse
    {
        $sr = $youtrust->createSignatureRequest('Mon contrat');
        $doc = $youtrust->addDocument($sr['id'], $this->getParameter('kernel.project_dir').'/var/test.pdf');
        $youtrust->addSigner($sr['id'], $doc['id'], 'Isaac', 'Bastoini', 'conventio-test-01@lycee-faure.fr');

        return $this->json($youtrust->activate($sr['id']));
    }
}
