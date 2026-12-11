<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Vérifie le jeton CSRF des boutons d'action (templates/_csrf.html.twig).
 * Jeton « submit », sans état (double-submit cookie), comme les formulaires Symfony du projet.
 */
trait CsrfGuardTrait
{
    private function denyUnlessCsrf(Request $request): void
    {
        if (!$this->isCsrfTokenValid('submit', $request->getPayload()->getString('_csrf_token'))) {
            throw new AccessDeniedHttpException('Jeton CSRF invalide.');
        }
    }
}
