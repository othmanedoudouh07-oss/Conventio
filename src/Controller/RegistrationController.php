<?php

namespace App\Controller;

use App\Enum\Audience;
use App\Entity\Professor;
use App\Entity\Student;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Service\EmailDomainService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    public function __construct(private readonly EmailDomainService $emailDomainService)
    {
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

                $this->addFlash('success', 'Votre compte a été créé, vous pouvez vous connecter.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
            'emailDomains' => $this->emailDomainService->getDomains(),
        ]);
    }
}
