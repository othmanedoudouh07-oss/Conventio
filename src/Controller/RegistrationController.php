<?php

namespace App\Controller;

use App\Enum\Audience;
use App\Entity\Professor;
use App\Entity\Student;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use App\Service\EmailDomainService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly EmailDomainService $emailDomainService,
        private readonly EmailVerifier $emailVerifier,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route(path: '/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        // User est abstraite : la classe concrète (Student ou Professor)
        // est déterminée après validation, à partir du domaine de l'email.
        $form = $this->createForm(RegistrationFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = (string) $form->get('email')->getData();
            $audience = $this->emailDomainService->resolveAudience($email);

            if (null === $audience) {
                $form->get('email')->addError(new FormError($this->emailDomainService->getRuleMessage()));
            } elseif (null !== $userRepository->findOneBy(['email' => $email])) {
                $form->get('email')->addError(new FormError('Un compte existe déjà avec cette adresse e-mail.'));
            } else {
                $user = Audience::Student === $audience ? new Student() : new Professor();
                $user
                    ->setEmail($email)
                    ->setNom($form->get('nom')->getData())
                    ->setPrenom($form->get('prenom')->getData())
                    ->setPassword($userPasswordHasher->hashPassword($user, (string) $form->get('plainPassword')->getData()))
                ;

                $entityManager->persist($user);
                $entityManager->flush();

                $this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
                    (new TemplatedEmail())
                        ->from($this->getParameter('app.mailer_from'))
                        ->to($user->getEmail())
                        ->subject('Conventio — Vérification de votre compte')
                        ->htmlTemplate('emails/registration.html.twig')
                        ->context(['user' => $user])
                );

                $this->addFlash('success', 'Votre compte a été créé. Vérifiez vos emails pour le valider.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
            'emailDomains' => $this->emailDomainService->getDomains(),
        ]);
    }

    #[Route(path: '/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, UserRepository $userRepository): Response
    {
        $id = $request->query->getInt('id');
        $user = null !== $id ? $userRepository->find($id) : null;

        if (null === $user) {
            $this->addFlash('error', 'Ce lien de vérification est invalide.');

            return $this->redirectToRoute('app_register');
        }

        try {
            $this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface) {
            $this->addFlash('error', 'Ce lien de vérification est invalide ou a expiré.');

            return $this->redirectToRoute('app_register');
        }

        $this->addFlash('success', 'Votre adresse e-mail a été vérifiée, vous pouvez vous connecter.');

        return $this->redirectToRoute('app_login');
    }
}
