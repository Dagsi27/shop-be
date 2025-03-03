<?php

namespace App\EventSubscriber;

use App\Entity\ProductImage;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\ORM\EntityManagerInterface;

#[AsEntityListener(event: Events::postRemove, method: 'postRemove', entity: ProductImage::class)]
class ProductImageSubscriber
{
    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    public function postRemove(ProductImage $image, LifecycleEventArgs $event): void
    {
        $eventListeners = $this->entityManager->getEventManager()->getListeners();
        foreach ($eventListeners as $eventName => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof self) {
                    $this->entityManager->getEventManager()->removeEventListener([Events::postRemove], $this);
                }
            }
        }

        $this->reorderImages($image);

        $this->entityManager->getEventManager()->addEventListener([Events::postRemove], $this);
    }

    private function reorderImages(ProductImage $image): void
    {
        $product = $image->getProduct();

        if (!$product) {
            return;
        }

        $repository = $this->entityManager->getRepository(ProductImage::class);
        $images = $repository->findBy(['product' => $product], ['displayOrder' => 'ASC']);
        $order = 1;
        foreach ($images as $img) {
            $img->setDisplayOrder($order++);
            $this->entityManager->persist($img);
        }

        $this->entityManager->flush();
    }
}