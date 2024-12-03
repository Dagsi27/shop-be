<?php

namespace App\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

abstract class Repository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, string $entityClass)
    {
        parent::__construct($registry, $entityClass);
    }

    public function findAllActive(): mixed
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.deletedAt IS NULL')
            ->getQuery()
            ->getResult();
    }

    public function findOneActiveById(int $id): mixed
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.id = :id')
            ->andWhere('d.deletedAt IS NULL') // Only get non-deleted product
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findPaginated(int $page = 1, int $limit = 10, string $alias = 'e', array $conditions = []): array
    {
        $queryBuilder = $this->createQueryBuilder($alias);

        $queryBuilder->andWhere("$alias.deletedAt IS NULL");

        // Apply conditions dynamically (e.g., for soft-deletes)
        foreach ($conditions as $field => $value) {
            $queryBuilder->andWhere("$alias.$field = :$field")
                ->setParameter($field, $value);
        }

        // Query to get the total count of records (before pagination)
        $totalCountQueryBuilder = clone $queryBuilder;
        $totalCountQueryBuilder->select('COUNT(' . $alias . ')');
        $totalCount = (int) $totalCountQueryBuilder->getQuery()->getSingleScalarResult();

        $queryBuilder->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);

        $results = $queryBuilder->getQuery()->getResult();

        return [
            'data' => $results,
            'totalCount' => $totalCount,
        ];
    }
}