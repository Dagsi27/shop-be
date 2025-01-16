<?php

namespace App\Normalizer\Products;

use App\Entity\Product;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

class ProductNormalizer implements ContextAwareNormalizerInterface
{
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Product;
    }

    public function normalize($object, string $format = null, array $context = [])
    {
        /** @var Product $object */
        return [
            'id' => $object->getId(),
            'name' => $object->getName(),
            'price' => $object->getPrice(),
            'discount' => $object->getDiscount(),
            'quantity' => $object->getQuantity(),
            'soldQuantity' => $object->getSoldQuantity(),
            'description' => $object->getDescription(),
            'category' => $object->getCategory() ? $object->getCategory()->getName() : null,
            'about' => $object->getAbout(),
            'image' => $object->getImage() ? base64_encode($object->getImage()) : null,
            'createdAt' => $object->getCreatedAt() ? $object->getCreatedAt()->format('Y-m-d H:i:s') : null,
            'updatedAt' => $object->getUpdatedAt() ? $object->getUpdatedAt()->format('Y-m-d H:i:s') : null,
        ];
    }
}