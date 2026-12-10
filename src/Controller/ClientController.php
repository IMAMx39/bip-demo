<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Client;
use App\Entity\Quote;
use App\Form\ClientType;
use App\Repository\ClientRepository;
use App\Repository\QuoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/clients')]
final class ClientController extends AbstractController
{
    use CsrfGuardTrait;
    use ToastTrait;

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** Liste + création dans un <twig:Bip:Dialog>, rouvert si le formulaire est invalide. */
    #[Route('', name: 'client_index', methods: ['GET', 'POST'])]
    public function index(Request $request, ClientRepository $clients): Response
    {
        $client = new Client();
        $form = $this->createForm(ClientType::class, $client, ['action' => $this->generateUrl('client_index')]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($client);
            $this->em->flush();

            $this->toast(
                Toast::success('Client créé')
                    ->description($client->getDisplayName())
                    ->action('Ouvrir la fiche', $this->generateUrl('client_show', ['id' => $client->getId()]))
            );

            return $this->redirectToRoute('client_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('client/index.html.twig', [
            'clients' => $clients->findAllWithQuotes(),
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'client_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Client $client): Response
    {
        return $this->renderShow($client, $this->editForm($client));
    }

    /** Modification dans un dialogue sur la fiche. */
    #[Route('/{id}/modifier', name: 'client_edit', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Client $client): Response
    {
        $form = $this->editForm($client);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Fiche client mise à jour');

            return $this->redirectToRoute('client_show', ['id' => $client->getId()], Response::HTTP_SEE_OTHER);
        }

        // Annule les changements invalides en mémoire avant de réafficher la fiche
        $this->em->refresh($client);

        return $this->renderShow($client, $form);
    }

    #[Route('/{id}/devis', name: 'client_new_quote', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function newQuote(Request $request, Client $client, QuoteRepository $quotes): Response
    {
        $this->denyUnlessCsrf($request);

        $quote = new Quote($quotes->nextNumber(), $client);
        $this->em->persist($quote);
        $this->em->flush();

        $this->toast(Toast::success(sprintf('Devis %s créé', $quote->getNumber()))->description('Ajoutez vos lignes, puis envoyez-le.'));

        return $this->redirectToRoute('quote_show', ['id' => $quote->getId()], Response::HTTP_SEE_OTHER);
    }

    /** Suppression derrière data-turbo-confirm ; refusée s'il existe des devis acceptés. */
    #[Route('/{id}/supprimer', name: 'client_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Client $client): Response
    {
        $this->denyUnlessCsrf($request);

        if ($client->hasAcceptedQuotes()) {
            $this->toast(
                Toast::error('Suppression impossible')
                    ->description(sprintf('%s a des devis acceptés : ils doivent rester en comptabilité.', $client->getDisplayName()))
                    ->duration(10000)
            );

            return $this->redirectToRoute('client_show', ['id' => $client->getId()], Response::HTTP_SEE_OTHER);
        }

        $name = $client->getDisplayName();
        $this->em->remove($client);
        $this->em->flush();
        $this->addFlash('success', sprintf('Client « %s » supprimé', $name));

        return $this->redirectToRoute('client_index', [], Response::HTTP_SEE_OTHER);
    }

    private function editForm(Client $client): \Symfony\Component\Form\FormInterface
    {
        return $this->createForm(ClientType::class, $client, [
            'action' => $this->generateUrl('client_edit', ['id' => $client->getId()]),
        ]);
    }

    private function renderShow(Client $client, \Symfony\Component\Form\FormInterface $form): Response
    {
        return $this->render('client/show.html.twig', ['client' => $client, 'form' => $form]);
    }
}
