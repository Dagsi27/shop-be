<?php

namespace App\Repository;

use App\Entity\ProductImage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProductImage>
 *
 * @method ProductImage|null find($id, $lockMode = null, $lockVersion = null)
 * @method ProductImage|null findOneBy(array $criteria, array $orderBy = null)
 * @method ProductImage[]    findAll()
 * @method ProductImage[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProductImageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProductImage::class);
    }

    public function findImagesByProduct(int $productId, string $orderDirection = 'ASC'): array
    {
        return $this->createQueryBuilder('pi')
            ->andWhere('pi.product = :productId')
            ->setParameter('productId', $productId)
            ->orderBy('pi.displayOrder', $orderDirection)
            ->getQuery()
            ->getResult();
    }

    public function findPaginated(string $productId, int $page = 1, int $limit = 10, string $orderDirection = 'ASC'): array
    {
        $queryBuilder = $this->createQueryBuilder('pi');

        $totalCountQueryBuilder = clone $queryBuilder;
        $totalCountQueryBuilder->select('COUNT(pi)')->andWhere('pi.product = :productId')->setParameter('productId', $productId);
        $totalCount = (int) $totalCountQueryBuilder->getQuery()->getSingleScalarResult();

        $queryBuilder->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);

        $results = $queryBuilder->andWhere('pi.product = :productId')
            ->setParameter('productId', $productId)
            ->orderBy('pi.displayOrder', $orderDirection)->getQuery()->getResult();

        return [
            'data' => $results,
            'totalCount' => $totalCount,
        ];
    }
}
