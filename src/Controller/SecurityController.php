<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Connexion de la vitrine : les toasts de bienvenue, de déconnexion, de page protégée
 * et de prise de contrôle d'un compte viennent de bip.security, sans code ici.
 */
#[Route('/vitrine')]
final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('demo/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/deconnexion', name: 'logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('Intercepté par le pare-feu (security.yaml, logout).');
    }

    #[Route('/espace', name: 'account', methods: ['GET'])]
    public function account(): Response
    {
        return $this->render('demo/account.html.twig');
    }
}
