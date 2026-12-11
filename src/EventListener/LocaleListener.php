<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Langue choisie dans la vitrine (route « locale »), gardée en session.
 *
 * Priorité 20 : après l'ouverture de la session (128), avant le LocaleListener de Symfony (16)
 * et le LocaleAwareListener (15) qui transmet la langue au traducteur.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
final class LocaleListener
{
    public const SESSION_KEY = '_locale';

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->hasPreviousSession()) {
            return;
        }

        $locale = $request->getSession()->get(self::SESSION_KEY);
        if (\is_string($locale)) {
            $request->setLocale($locale);
        }
    }
}
