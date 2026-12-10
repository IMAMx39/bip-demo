<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Client;
use App\Entity\QuoteStatus;
use App\Repository\ClientRepository;
use App\Repository\QuoteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    public function index(ClientRepository $clients, QuoteRepository $quotes): Response
    {
        $allClients = $clients->findAllWithQuotes();
        $accepted = 0;
        foreach ($allClients as $client) {
            $accepted += $client->getOutstanding();
        }

        return $this->render('dashboard/index.html.twig', [
            'clientCount' => \count($allClients),
            'counts' => $quotes->countByStatus(),
            'accepted' => $accepted,
            'overLimit' => array_values(array_filter($allClients, static fn (Client $c): bool => $c->isOverCreditLimit())),
            'pending' => $quotes->findLatest(QuoteStatus::Sent, 5),
        ]);
    }
}
