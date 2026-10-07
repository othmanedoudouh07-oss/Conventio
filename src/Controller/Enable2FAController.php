<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class Enable2FAController extends AbstractController
{
    #[Route('/enable2fa', name: 'app_enable2fa')]
    public function index(GoogleAuthenticatorInterface $googleAuthenticator, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $secret = $googleAuthenticator->generateSecret();
        $user->setGoogleAuthenticatorSecret($secret);

        $entityManager->persist($user);
        $entityManager->flush();

        $qrCodeContent = $googleAuthenticator->getQRContent($user);
        
        $builder = new Builder();
        $result = $builder->build(
            data: $qrCodeContent,
            size: 250,
            margin: 0,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(0, 0, 0),
            backgroundColor: new Color(255, 255, 255),
        );
        $qrCodeImage = $result->getDataUri();

        return $this->render('enable2fa/index.html.twig', [
            'controller_name' => 'Enable2FAController',
            'secret' => $secret,
            'qrCodeImage' => $qrCodeImage,
        ]);
    }
}
