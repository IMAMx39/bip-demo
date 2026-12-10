<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Client;
use App\Entity\Quote;
use App\Entity\QuoteLine;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class AppFixtures extends Fixture
{
    private int $sequence = 0;

    public function load(ObjectManager $manager): void
    {
        // Au-dessus de son encours : 17 420 € acceptés pour 15 000 € autorisés
        $moreau = $this->client($manager, 'Claire Moreau', 'Atelier Moreau', 'claire@atelier-moreau.fr', 15_000_00);
        $this->quote($manager, $moreau, 'accepted', [
            ['Agencement boutique', 1, 12_500_00],
            ['Éclairage LED sur mesure', 4, 1_230_00],
        ], '-40 days');
        $this->quote($manager, $moreau, 'sent', [['Vitrine réfrigérée', 1, 3_890_00]], '-6 days');

        $petit = $this->client($manager, 'Julien Petit', 'Boulangerie Petit', 'julien@boulangerie-petit.fr', 5_000_00);
        $this->quote($manager, $petit, 'sent', [
            ['Four à sole 4 étages', 1, 3_200_00],
            ['Installation et mise en service', 1, 450_00],
        ], '-3 days');
        $this->quote($manager, $petit, 'draft', [['Pétrin 60 L', 1, 1_890_00]], '-1 day');

        $lumen = $this->client($manager, 'Inès Haddad', 'Studio Lumen', 'ines@studio-lumen.fr', 20_000_00);
        $this->quote($manager, $lumen, 'accepted', [
            ['Clavier mécanique', 6, 149_90],
            ['Écran 27 pouces', 6, 549_00],
        ], '-20 days');
        $this->quote($manager, $lumen, 'refused', [['Baie de stockage', 1, 6_400_00]], '-12 days');

        // Sans devis : peut être supprimé
        $this->client($manager, 'Marc Lefèvre', 'Garage Lefèvre', 'contact@garage-lefevre.fr', 8_000_00);

        $manager->flush();
    }

    private function client(ObjectManager $manager, string $name, string $company, string $email, int $creditLimit): Client
    {
        $client = (new Client())->setName($name)->setCompany($company)->setEmail($email)->setCreditLimit($creditLimit);
        $manager->persist($client);

        return $client;
    }

    /** @param list<array{string, int, int}> $lines */
    private function quote(ObjectManager $manager, Client $client, string $status, array $lines, string $age): void
    {
        $quote = new Quote(sprintf('DV-%s-%04d', date('Y'), ++$this->sequence), $client);
        foreach ($lines as [$label, $quantity, $price]) {
            $quote->addLine(new QuoteLine($label, $quantity, $price));
        }

        $at = new \DateTimeImmutable($age);
        if ('draft' !== $status) {
            $quote->send($at);
        }
        if ('accepted' === $status) {
            $quote->accept($at->modify('+2 days'));
        }
        if ('refused' === $status) {
            $quote->refuse($at->modify('+2 days'));
        }

        $manager->persist($quote);
    }
}
