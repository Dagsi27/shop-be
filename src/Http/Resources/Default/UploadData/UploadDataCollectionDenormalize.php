<?php

namespace App\Http\Resources\Default\UploadData;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;

class UploadDataCollectionDenormalize implements DenormalizerInterface, NormalizerAwareInterface
{
    use NormalizerAwareTrait;

    public function supportsDenormalization($data, string $type, string $format = null): bool
    {
        return $type === UploadDataCollection::class;
    }

    public function denormalize($data, string $type, string $format = null, array $context = []): UploadDataCollection
    {
        $items = [];

        foreach ($data as $item) {
            $items[] = $this->normalizer->denormalize($item, UploadData::class, $format, $context);
        }

        return new UploadDataCollection($items);
    }

    public function getSupportedTypes(?string $format): array
    {
        return [UploadDataCollection::class => true];
    }
}