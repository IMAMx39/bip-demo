<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Client> */
class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    /** @return list<Client> */
    public function findAllWithQuotes(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.quotes', 'q')->addSelect('q')
            ->leftJoin('q.lines', 'l')->addSelect('l')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
