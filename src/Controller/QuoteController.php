<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Quote;
use App\Entity\QuoteLine;
use App\Entity\QuoteStatus;
use App\Form\QuoteLineType;
use App\Repository\QuoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Turbo\ToastStream;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/devis')]
final class QuoteController extends AbstractController
{
    use CsrfGuardTrait;
    use ToastTrait;

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'quote_index', methods: ['GET'])]
    public function index(Request $request, QuoteRepository $quotes): Response
    {
        $status = QuoteStatus::tryFrom($request->query->getString('statut'));

        return $this->render('quote/index.html.twig', [
            'quotes' => $quotes->findLatest($status),
            'status' => $status,
            'counts' => $quotes->countByStatus(),
        ]);
    }

    #[Route('/{id}', name: 'quote_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Quote $quote): Response
    {
        return $this->render('quote/show.html.twig', [
            'quote' => $quote,
            'form' => $quote->isEditable() ? $this->lineForm($quote) : null,
        ]);
    }

    /** Ajout de ligne : Turbo Stream (ligne + total + formulaire vidé) + bip_toast_stream(). */
    #[Route('/{id}/lignes', name: 'quote_line_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addLine(Request $request, Quote $quote): Response
    {
        if (!$quote->isEditable()) {
            return $this->refuse('Devis verrouillé', 'Un devis envoyé ne peut plus être modifié.');
        }

        $line = new QuoteLine();
        $form = $this->lineForm($quote, $line);
        $form->handleRequest($request);
        $isStream = TurboBundle::STREAM_FORMAT === $request->getPreferredFormat();

        if ($form->isSubmitted() && $form->isValid()) {
            $quote->addLine($line);
            $this->em->flush();

            if ($isStream) {
                return $this->turboStream('quote/line_added.stream.html.twig', [
                    'quote' => $quote,
                    'line' => $line,
                    'form' => $this->lineForm($quote),
                    'toast' => Toast::success('Ligne ajoutée')->description(sprintf('%s × %d', $line->getLabel(), $line->getQuantity())),
                ]);
            }

            $this->addFlash('success', 'Ligne ajoutée');

            return $this->redirectToRoute('quote_show', ['id' => $quote->getId()], Response::HTTP_SEE_OTHER);
        }

        if ($isStream) {
            return $this->turboStream('quote/line_invalid.stream.html.twig', [
                'form' => $form,
                'toast' => Toast::error('Ligne incomplète')->description('Corrigez les champs en rouge.'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->render('quote/show.html.twig', ['quote' => $quote, 'form' => $form]);
    }

    /** Suppression de ligne derrière le contrôleur Stimulus confirm, réponse en Turbo Stream. */
    #[Route('/lignes/{id}/supprimer', name: 'quote_line_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function deleteLine(Request $request, QuoteLine $line): Response
    {
        $this->denyUnlessCsrf($request);
        $quote = $line->getQuote() ?? throw $this->createNotFoundException();

        if (!$quote->isEditable()) {
            return $this->refuse('Devis verrouillé', 'Un devis envoyé ne peut plus être modifié.');
        }

        $lineId = $line->getId();
        $label = (string) $line->getLabel();
        $quote->removeLine($line);
        $this->em->flush();

        return $this->turboStream('quote/line_deleted.stream.html.twig', [
            'quote' => $quote,
            'lineId' => $lineId,
            'toast' => Toast::info('Ligne supprimée')->description($label),
        ]);
    }

    /** Envoi appelé en fetch() par le contrôleur Stimulus quote-send : toast.loading puis succès / erreur. */
    #[Route('/{id}/envoyer', name: 'quote_send', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function send(Request $request, Quote $quote): JsonResponse
    {
        $this->denyUnlessCsrf($request);
        usleep(900_000); // génération du PDF et envoi du courriel simulés

        try {
            $quote->send();
        } catch (\DomainException $e) {
            return $this->json(['title' => 'Envoi impossible', 'description' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->flush();

        return $this->json([
            'title' => sprintf('Devis %s envoyé', $quote->getNumber()),
            'description' => sprintf('Envoyé à %s', $quote->getClient()?->getEmail()),
        ]);
    }

    /** Acceptation derrière le contrôleur Stimulus confirm ; avertit si l'encours est dépassé. */
    #[Route('/{id}/accepter', name: 'quote_accept', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function accept(Request $request, Quote $quote): Response
    {
        $this->denyUnlessCsrf($request);

        try {
            $quote->accept();
        } catch (\DomainException $e) {
            return $this->backWithError($quote, $e->getMessage());
        }
        $this->em->flush();

        $this->toast(Toast::success(sprintf('Devis %s accepté', $quote->getNumber()))->description($this->money($quote->getTotal()).' ajoutés à l\'encours'));

        $client = $quote->getClient();
        if (null !== $client && $client->isOverCreditLimit()) {
            $this->toast(
                Toast::warning('Encours dépassé')
                    ->description(sprintf('%s : %s pour %s autorisés.', $client->getDisplayName(), $this->money($client->getOutstanding()), $this->money($client->getCreditLimit())))
                    ->action('Voir la fiche client', $this->generateUrl('client_show', ['id' => $client->getId()]))
                    ->persistent()
            );
        }

        return $this->redirectToRoute('quote_show', ['id' => $quote->getId()], Response::HTTP_SEE_OTHER);
    }

    /** Refus derrière data-turbo-confirm. */
    #[Route('/{id}/refuser', name: 'quote_refuse', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function refuseQuote(Request $request, Quote $quote): Response
    {
        $this->denyUnlessCsrf($request);

        try {
            $quote->refuse();
        } catch (\DomainException $e) {
            return $this->backWithError($quote, $e->getMessage());
        }
        $this->em->flush();
        $this->addFlash('warning', sprintf('Devis %s marqué comme refusé', $quote->getNumber()));

        return $this->redirectToRoute('quote_show', ['id' => $quote->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/dupliquer', name: 'quote_duplicate', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function duplicate(Request $request, Quote $quote, QuoteRepository $quotes): Response
    {
        $this->denyUnlessCsrf($request);

        $copy = $quote->duplicate($quotes->nextNumber());
        $this->em->persist($copy);
        $this->em->flush();

        $this->toast(
            Toast::success(sprintf('Devis %s créé', $copy->getNumber()))
                ->description(sprintf('Copie de %s (%d lignes)', $quote->getNumber(), $copy->getLines()->count()))
                ->action('Revenir à l\'original', $this->generateUrl('quote_show', ['id' => $quote->getId()]))
        );

        return $this->redirectToRoute('quote_show', ['id' => $copy->getId()], Response::HTTP_SEE_OTHER);
    }

    /** Suppression d'un brouillon derrière data-turbo-confirm. */
    #[Route('/{id}/supprimer', name: 'quote_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Quote $quote): Response
    {
        $this->denyUnlessCsrf($request);
        $client = $quote->getClient();

        if (!$quote->isEditable()) {
            return $this->backWithError($quote, 'Seul un brouillon peut être supprimé.');
        }

        $this->em->remove($quote);
        $this->em->flush();
        $this->addFlash('success', sprintf('Brouillon %s supprimé', $quote->getNumber()));

        return $this->redirectToRoute('client_show', ['id' => $client?->getId()], Response::HTTP_SEE_OTHER);
    }

    private function lineForm(Quote $quote, ?QuoteLine $line = null): FormInterface
    {
        return $this->createForm(QuoteLineType::class, $line ?? new QuoteLine(), [
            'action' => $this->generateUrl('quote_line_add', ['id' => $quote->getId()]),
            'attr' => ['id' => 'line-form'],
        ]);
    }

    /** @param array<string, mixed> $parameters */
    private function turboStream(string $template, array $parameters, int $status = Response::HTTP_OK): Response
    {
        $response = $this->render($template, $parameters, new Response(status: $status));
        $response->headers->set('Content-Type', TurboBundle::STREAM_MEDIA_TYPE);

        return $response;
    }

    private function refuse(string $title, string $description): Response
    {
        return ToastStream::response(Toast::error($title)->description($description));
    }

    private function backWithError(Quote $quote, string $message): Response
    {
        $this->toast(Toast::error('Action impossible')->description($message));

        return $this->redirectToRoute('quote_show', ['id' => $quote->getId()], Response::HTTP_SEE_OTHER);
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, ',', "\u{202F}")."\u{00A0}€";
    }
}
