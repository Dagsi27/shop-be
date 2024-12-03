<?php

namespace App\Form\DataTransformer;

use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\DataTransformerInterface;

class CategoryIdToCategoryTransformer implements DataTransformerInterface
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function transform($value)
    {
        if ($value instanceof Category) {
            return $value->getId();
        }

        return $value;
    }

    public function reverseTransform($value)
    {
        if (!$value) {
            return null;
        }

        $category = $this->entityManager->getRepository(Category::class)->find($value);

        if (!$category) {
            throw new \Symfony\Component\Form\Exception\TransformationFailedException('Category not found');
        }

        return $category;
    }
}
