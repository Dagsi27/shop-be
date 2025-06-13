<?php

namespace App\Repository;

use App\Entity\Offer;
use App\Entity\Product;
use Doctrine\Persistence\ManagerRegistry;

class OfferRepository extends Repository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offer::class);
    }
}
