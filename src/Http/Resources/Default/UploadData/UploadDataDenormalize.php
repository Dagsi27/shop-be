<?php

namespace App\Http\Resources\Default\UploadData;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

class UploadDataDenormalize implements DenormalizerInterface
{
    public function supportsDenormalization($data, string $type, string $format = null): bool
    {
        return $type === UploadData::class;
    }

    public function denormalize($data, string $type, string $format = null, array $context = []): UploadData
    {
        $uploadData = new UploadData();

        if ($data instanceof UploadedFile) {
            $uploadData->file = $data;
            $uploadData->originalName = $data->getClientOriginalName();
        } elseif (is_array($data)) {
            $uploadData->file = $data['file'] ?? null;
            $uploadData->originalName = $data['originalName'] ?? null;
        }

        return $uploadData;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [UploadData::class => true];
    }
}