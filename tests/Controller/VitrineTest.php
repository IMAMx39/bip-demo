<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Imamx95\Bip\Test\BipAssertionsTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Toasts de la vitrine, vérifiés avec les assertions de Bip.
 */
final class VitrineTest extends WebTestCase
{
    use BipAssertionsTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testFlashBecomesToast(): void
    {
        $this->client->request('POST', '/vitrine/flash/success');
        $this->client->followRedirect();

        self::assertToastDisplayed('success', 'Commande enregistrée');
    }

    public function testRemovedLineCanBeRestoredFromTheToast(): void
    {
        $this->client->request('POST', '/vitrine/lignes/0/retirer');
        $this->client->followRedirect();

        self::assertToastDisplayed('success', '« Clavier mécanique » retirée');
        $action = self::getDisplayedToasts()[0]['actions'][0];
        self::assertSame('Annuler', $action['label']);
        self::assertSame('POST', $action['method']);
        self::assertSelectorTextNotContains('#quote-lines', 'Clavier mécanique');

        $this->client->request('POST', $action['url'], ['_token' => $action['token']]);
        $this->client->followRedirect();

        self::assertToastDisplayed('info', '« Clavier mécanique » restaurée');
        self::assertSelectorTextContains('#line-0', 'Clavier mécanique');
    }

    public function testRestoreRefusesAnInvalidCsrfToken(): void
    {
        $this->client->request('POST', '/vitrine/lignes/restaurer', ['_token' => 'invalide']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testTranslatedToastFollowsTheChosenLanguage(): void
    {
        $this->client->request('GET', '/vitrine/langue/en');
        $this->client->followRedirect();
        self::assertToastDisplayed('info', 'Language: English');
        self::assertSelectorTextContains('#current-locale', 'en');

        $this->client->request('POST', '/vitrine/traduit');
        $this->client->followRedirect();

        self::assertToastDisplayed('success', 'Invoice FA-2026-118 approved', 'Sent to compta@client.fr');
    }

    public function testScanAnswersWithAToastThatAsksForSoundAndVibration(): void
    {
        $this->client->request('POST', '/vitrine/scan', server: ['HTTP_ACCEPT' => 'text/vnd.turbo-stream.html']);

        self::assertToastDisplayed('error', 'Code-barres inconnu', 'EAN 3017620422003');
        $toast = self::getDisplayedToasts()[0];
        self::assertTrue($toast['sound']);
        self::assertTrue($toast['vibrate']);
    }

    public function testAutoErrorRoutesAnswerWithTheirStatus(): void
    {
        foreach ([500, 403, 401] as $status) {
            $this->client->request('POST', '/vitrine/erreur/'.$status);

            self::assertResponseStatusCodeSame($status);
            self::assertSelectorTextContains('turbo-frame#auto-errors', 'Le serveur a répondu '.$status);
        }
    }

    public function testProtectedPageAsksToLogIn(): void
    {
        $this->client->request('GET', '/vitrine/espace');
        self::assertResponseRedirects('/vitrine/connexion');
        $this->client->followRedirect();

        self::assertToastDisplayed('warning', 'Connectez-vous pour accéder à cette page.');
    }

    public function testLoginAndLogoutToasts(): void
    {
        $this->client->request('GET', '/vitrine/connexion');
        $this->client->submitForm('login-submit', ['_username' => 'paul', '_password' => 'demo']);
        $this->client->followRedirect();

        self::assertToastDisplayed('success', 'Bienvenue, paul');
        self::assertSelectorTextContains('#current-user', 'paul');

        $this->client->submitForm('logout');
        $this->client->followRedirect();

        self::assertToastDisplayed('info', 'Vous êtes déconnecté.');
    }

    public function testSwitchUserShowsAReminderWithAnExitButton(): void
    {
        $this->client->request('GET', '/vitrine/connexion');
        $this->client->submitForm('login-submit', ['_username' => 'admin', '_password' => 'demo']);
        $this->client->request('GET', '/vitrine/espace?_switch_user=paul');
        $this->client->followRedirect();

        self::assertToastDisplayed('warning', 'Vous agissez en tant que paul');
        $exit = self::getDisplayedToasts()[0]['actions'][0];
        self::assertSame('Quitter', $exit['label']);

        $this->client->request('GET', $exit['url']);
        $this->client->followRedirect();

        self::assertToastDisplayed('info', 'Vous êtes de retour sur votre compte.');
    }
}
