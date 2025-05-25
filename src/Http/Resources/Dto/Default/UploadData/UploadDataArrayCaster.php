<?php

namespace App\Http\Resources\Dto\Default\UploadData;

use Symfony\Component\HttpFoundation\File\UploadedFile;

class UploadDataArrayCaster
{
    /**
     * @param UploadedFile[] $files
     * @return UploadDataDto[]
     */
    public static function cast(array $textData, array $fileData): array
    {
        $result = [];

        foreach ($textData as $index => $textItem) {
            $file = $fileData[$index]['file'] ?? $textItem['file'] ?? null;

            $result[] = new UploadDataDto(
                originalName: $textItem['originalName'] ?? $file->getClientOriginalName(),
                file: $file
            );
        }

        return $result;
    }
}