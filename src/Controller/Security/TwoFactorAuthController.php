<?php

namespace App\Controller\Security;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Scheb\TwoFactorBundle\Security\Authentication\Token\TwoFactorTokenInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
use Scheb\TwoFactorBundle\Security\TwoFactor\TwoFactorFirewallContext;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Logout\LogoutUrlGenerator;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

final class TwoFactorAuthController extends AbstractController
{
    #[Route('/2fa', name: '2fa_login')]
    public function showAuthForm(
        Request $request,
        TokenStorageInterface $tokenStorage,
        TwoFactorFirewallContext $twoFactorFirewallContext,
        LogoutUrlGenerator $logoutUrlGenerator,
        GoogleAuthenticatorInterface $googleAuthenticator
    ): Response {
        $token = $tokenStorage->getToken();

        if (!$token instanceof TwoFactorTokenInterface) {
            throw new AccessDeniedException('User is not in a two-factor authentication process.');
        }

        $firewallName = $token->getFirewallName();
        $config = $twoFactorFirewallContext->getFirewallConfig($firewallName);
        $pendingTwoFactorProviders = $token->getTwoFactorProviders();
        
        $providerName = $token->getCurrentTwoFactorProvider();
        if (null === $providerName) {
            throw new AccessDeniedException('User is not in a two-factor authentication process.');
        }

        $user = $token->getUser();

        $checkPath = $config->getCheckPath();
        $isRoute = strpos($checkPath, '/') === false;
        
        $templateVars = [
            'twoFactorProvider' => $providerName,
            'availableTwoFactorProviders' => $pendingTwoFactorProviders,
            'authenticationError' => null,
            'authenticationErrorData' => [],
            'displayTrustedOption' => false,
            'authCodeParameterName' => $config->getAuthCodeParameterName(),
            'trustedParameterName' => $config->getTrustedParameterName(),
            'isCsrfProtectionEnabled' => $config->isCsrfProtectionEnabled(),
            'csrfParameterName' => $config->getCsrfParameterName(),
            'csrfTokenId' => $config->getCsrfTokenId(),
            'checkPathRoute' => $isRoute ? $checkPath : null,
            'checkPathUrl' => $isRoute ? null : $checkPath,
            'logoutPath' => $logoutUrlGenerator->getLogoutPath(),
        ];

        $qrCodeContent = null;
        $secret = null;
        $qrCodeImage = null;
        
        if ($providerName === 'google' && method_exists($user, 'isGoogleAuthenticatorEnabled') && $user->isGoogleAuthenticatorEnabled()) {
            $secret = $user->getGoogleAuthenticatorSecret();
            $qrCodeContent = $googleAuthenticator->getQRContent($user);
            
            $builder = new Builder();
            $result = $builder->build(
                data: $qrCodeContent,
                size: 200,
                margin: 0,
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
                foregroundColor: new Color(0, 0, 0),
                backgroundColor: new Color(255, 255, 255),
            );
            $qrCodeImage = $result->getDataUri();
        }

        $templateVars['qrCodeContent'] = $qrCodeContent;
        $templateVars['qrCodeImage'] = $qrCodeImage;
        $templateVars['secret'] = $secret;
        $templateVars['user'] = $user;

        return $this->render('2fa/form.html.twig', $templateVars);
    }
}
