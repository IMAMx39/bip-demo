<?php

declare(strict_types=1);

namespace App\Controller;

use App\EventListener\LocaleListener;
use App\Form\ContactType;
use App\Model\Contact;
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Turbo\ToastStream;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\UX\Turbo\TurboBundle;

/**
 * Une action par fonctionnalité du README de Bip. Les données restent en session (pas de base).
 */
#[Route('/vitrine')]
final class DemoController extends AbstractController
{
    use ToastTrait;

    private const DEFAULT_LINES = ['Clavier mécanique', 'Souris sans fil'];
    private const RESTORE_TOKEN = 'restore-line';

    #[Route('/', name: 'showcase', methods: ['GET'])]
    public function home(Request $request): Response
    {
        return $this->render('demo/index.html.twig', [
            'lines' => $this->lines($request),
        ]);
    }

    /** 1. Flashes classiques, convertis en toasts sans modification. */
    #[Route('/flash/{type}', name: 'flash', methods: ['POST'], requirements: ['type' => 'success|danger|warning|notice'])]
    public function flash(string $type): Response
    {
        $messages = [
            'success' => 'Commande enregistrée',
            'danger' => 'Paiement refusé',
            'warning' => 'Stock bas sur ART-1188',
            'notice' => 'Nouvelle version disponible',
        ];
        $this->addFlash($type, $messages[$type]);

        return $this->redirectToRoute('showcase', [], Response::HTTP_SEE_OTHER);
    }

    /** 2. Objet Toast : description, deux actions, persistant. */
    #[Route('/toast', name: 'toast', methods: ['POST'])]
    public function toastObject(): Response
    {
        $this->toast(
            Toast::success('Facture FA-2026-118 validée')
                ->description('Envoyée à compta@client.fr')
                ->action('Ouvrir', $this->generateUrl('other'))
                ->action('Télécharger le PDF', '#pdf')
                ->persistent()
        );

        return $this->redirectToRoute('showcase', [], Response::HTTP_SEE_OTHER);
    }

    /** 3. Réponse Turbo Stream : toast sans rechargement. */
    #[Route('/stream', name: 'stream', methods: ['POST'])]
    public function streamToast(): Response
    {
        return ToastStream::response(
            Toast::info('Ajouté au panier')->description('Clavier mécanique'),
        );
    }

    /** 4. Template *.stream.html.twig : ajoute une ligne + bip_toast_stream(). */
    #[Route('/lignes', name: 'line_add', methods: ['POST'])]
    public function addLine(Request $request): Response
    {
        $label = trim($request->getPayload()->getString('label')) ?: 'Ligne sans nom';
        $lines = $this->lines($request);
        $lines[] = $label;
        $request->getSession()->set('lines', $lines);

        if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

            return $this->render('demo/line_added.stream.html.twig', [
                'index' => \count($lines) - 1,
                'label' => $label,
                'toast' => Toast::success('Ligne ajoutée')->description($label),
            ]);
        }

        $this->addFlash('success', 'Ligne ajoutée');

        return $this->redirectToRoute('showcase', [], Response::HTTP_SEE_OTHER);
    }

    /** 5. Suppression derrière une confirmation (Stimulus confirm ou data-turbo-confirm). */
    #[Route('/lignes/{index}/supprimer', name: 'line_delete', methods: ['POST'], requirements: ['index' => '\d+'])]
    public function deleteLine(Request $request, int $index): Response
    {
        $lines = $this->lines($request);
        if (isset($lines[$index])) {
            $label = $lines[$index];
            array_splice($lines, $index, 1);
            $request->getSession()->set('lines', $lines);
            $this->addFlash('success', sprintf('« %s » supprimée', $label));
        }

        return $this->redirectToRoute('showcase', [], Response::HTTP_SEE_OTHER);
    }

    /** 6. Formulaire dans un dialogue, rouvert automatiquement en cas d'erreur. */
    #[Route('/contacts', name: 'contacts', methods: ['GET', 'POST'])]
    public function contacts(Request $request): Response
    {
        $contact = new Contact();
        $form = $this->createForm(ContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $contacts = $request->getSession()->get('contacts', []);
            $contacts[] = ['name' => $contact->name, 'email' => $contact->email];
            $request->getSession()->set('contacts', $contacts);

            $this->toast(Toast::success('Contact créé')->description((string) $contact->email));

            return $this->redirectToRoute('contacts', [], Response::HTTP_SEE_OTHER);
        }

        // Formulaire invalide : Symfony répond en 422 et le dialogue se rouvre
        return $this->render('demo/contacts.html.twig', [
            'form' => $form,
            'contacts' => $request->getSession()->get('contacts', []),
        ]);
    }

    /** 7. Autre page : un toast en cours survit à la navigation Turbo Drive. */
    #[Route('/autre-page', name: 'other', methods: ['GET'])]
    public function other(): Response
    {
        return $this->render('demo/other.html.twig');
    }

    /** 8. Retrait annulable : le toast porte un bouton « Annuler » envoyé en POST avec un jeton CSRF. */
    #[Route('/lignes/{index}/retirer', name: 'line_remove', methods: ['POST'], requirements: ['index' => '\d+'])]
    public function removeLine(Request $request, int $index): Response
    {
        $lines = $this->lines($request);
        if (isset($lines[$index])) {
            $label = $lines[$index];
            array_splice($lines, $index, 1);
            $request->getSession()->set('lines', $lines);
            $request->getSession()->set('removed_line', ['index' => $index, 'label' => $label]);

            $this->toast(
                Toast::success(sprintf('« %s » retirée', $label))
                    ->action('Annuler', $this->generateUrl('line_restore'), method: 'POST', csrfTokenId: self::RESTORE_TOKEN)
                    ->duration(8000)
            );
        }

        return $this->redirectToRoute('showcase', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/lignes/restaurer', name: 'line_restore', methods: ['POST'])]
    public function restoreLine(Request $request): Response
    {
        if (!$this->isCsrfTokenValid(self::RESTORE_TOKEN, $request->getPayload()->getString('_token'))) {
            throw new AccessDeniedHttpException('Jeton CSRF invalide.');
        }

        $removed = $request->getSession()->get('removed_line');
        if (\is_array($removed)) {
            $lines = $this->lines($request);
            array_splice($lines, min($removed['index'], \count($lines)), 0, [$removed['label']]);
            $request->getSession()->set('lines', $lines);
            $request->getSession()->remove('removed_line');
            $this->toast(Toast::info(sprintf('« %s » restaurée', $removed['label'])));
        }

        return $this->redirectToRoute('showcase', [], Response::HTTP_SEE_OTHER);
    }

    /** 9. Erreurs automatiques : réponses 500, 403 et 401 à un formulaire Turbo, dans une frame. */
    #[Route('/erreur/{status}', name: 'auto_error', methods: ['POST'], requirements: ['status' => '500|403|401'])]
    public function autoError(int $status): Response
    {
        // La frame est renvoyée avec le statut d'erreur : Turbo l'affiche, et Bip ajoute le toast.
        return $this->render('demo/_auto_errors.html.twig', ['status' => $status], new Response(status: $status));
    }

    /** 10. Message traduisible : traduit dans la langue de la requête au moment de l'ajout. */
    #[Route('/traduit', name: 'translated', methods: ['POST'])]
    public function translated(): Response
    {
        $this->toast(
            Toast::success(new TranslatableMessage('demo.invoice.validated', ['%number%' => 'FA-2026-118']))
                ->description(new TranslatableMessage('demo.invoice.sent_to', ['%email%' => 'compta@client.fr']))
        );

        return $this->redirectToRoute('showcase', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/langue/{locale}', name: 'locale', methods: ['GET'], requirements: ['locale' => 'fr|en'])]
    public function locale(Request $request, string $locale): Response
    {
        $request->getSession()->set(LocaleListener::SESSION_KEY, $locale);
        $this->addFlash('info', 'demo.locale.changed');

        return $this->redirectToRoute('showcase', [], Response::HTTP_SEE_OTHER);
    }

    /** 11. Son et vibration propres à un toast, même si bip.feedback est désactivé. */
    #[Route('/scan', name: 'scan', methods: ['POST'])]
    public function scan(): Response
    {
        return $this->toastStream(
            Toast::error('Code-barres inconnu')->description('EAN 3017620422003')->sound()->vibrate(),
        );
    }

    /** 12. Appelée en fetch() par toast.promise() : succès en JSON, ou échec en 500. */
    #[Route('/export/{result}', name: 'export', methods: ['POST'], requirements: ['result' => 'ok|echec'])]
    public function export(string $result): JsonResponse
    {
        usleep(900_000);

        return 'ok' === $result
            ? $this->json(['file' => 'clients-2026-12.csv', 'rows' => 1284])
            : $this->json(['error' => 'Le serveur de fichiers ne répond pas.'], Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    /** @return list<string> */
    private function lines(Request $request): array
    {
        return $request->getSession()->get('lines', self::DEFAULT_LINES);
    }
}
