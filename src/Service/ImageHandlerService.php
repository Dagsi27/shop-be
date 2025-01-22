<?php

namespace App\Service;

use App\Entity\Product;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ImageHandlerService
{
    public function __construct(private readonly string $projectDir) {}

    private const IMAGE_URL = '/uploads/images/';

    public function handleImage(?UploadedFile $imageFile, Product &$product): ?string
    {
        if ($imageFile) {
            $newFilename = uniqid() . '.' . $imageFile->guessExtension();
            $targetDirectory = $this->projectDir . self::IMAGE_URL;

            try {
                $imageFile->move($targetDirectory, $newFilename);

                $product->setImageUrl(self::IMAGE_URL . $newFilename);
                $product->setImageName($imageFile->getClientOriginalName());

                return $product->getImageUrl();
            } catch (\Exception $e) {
                throw new HttpException(Response::HTTP_INTERNAL_SERVER_ERROR, 'Failed to upload image: ' . $e->getMessage());
            }
        }
        return null;
    }

    public function getImage(string $imageUrl): ?string
    {
        return file_get_contents($this->projectDir.$imageUrl);
    }

    public function getHeader(string $imageUrl): array
    {
        $mimeType = mime_content_type($this->projectDir.$imageUrl);

        return [
            'Cache-Control' => 'public, max-age=3600',
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . basename($this->projectDir.$imageUrl) . '"',
        ];
    }

    public function checkFileExists(string $imageUrl): void
    {
        if (!$imageUrl || !file_exists($this->projectDir.$imageUrl)) {
            throw new NotFoundHttpException('Image not found');
        }
    }

    public function unlinkImage(?string $imageUrl): void
    {
        if ($imageUrl && file_exists($this->projectDir.$imageUrl)) {
            unlink($this->projectDir.$imageUrl);
        }
    }
}