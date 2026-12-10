<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Quote;
use App\Entity\QuoteStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Quote> */
class QuoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Quote::class);
    }

    public function nextNumber(): string
    {
        $last = (int) $this->createQueryBuilder('q')->select('MAX(q.id)')->getQuery()->getSingleScalarResult();

        return sprintf('DV-%s-%04d', date('Y'), $last + 1);
    }

    /** @return list<Quote> */
    public function findLatest(?QuoteStatus $status = null, int $limit = 50): array
    {
        $qb = $this->createQueryBuilder('q')
            ->join('q.client', 'c')->addSelect('c')
            ->leftJoin('q.lines', 'l')->addSelect('l')
            ->orderBy('q.id', 'DESC')
            ->setMaxResults($limit);

        if (null !== $status) {
            $qb->andWhere('q.status = :status')->setParameter('status', $status);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return array<string, int> nombre de devis par statut */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('q')
            ->select('q.status AS status, COUNT(q.id) AS total')
            ->groupBy('q.status')
            ->getQuery()
            ->getArrayResult();

        $counts = array_fill_keys(array_map(static fn (QuoteStatus $s): string => $s->value, QuoteStatus::cases()), 0);
        foreach ($rows as $row) {
            $status = $row['status'] instanceof QuoteStatus ? $row['status']->value : (string) $row['status'];
            $counts[$status] = (int) $row['total'];
        }

        return $counts;
    }
}
