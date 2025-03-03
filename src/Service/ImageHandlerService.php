<?php

namespace App\Service;

use App\Entity\Product;
use App\Entity\ProductImage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ImageHandlerService
{
    public function __construct(
        private readonly string $projectDir,
        private readonly EntityManagerInterface $entityManager
    ) {}

    private const IMAGE_URL = '/uploads/products/';

    public function handleImages(array $imageFiles, Product $product): array
    {
        $uploadedImages = [];

        $repository = $this->entityManager->getRepository(ProductImage::class);
        $existingImages = $repository->findBy(['product' => $product], ['displayOrder' => 'ASC']);
        $maxOrder = count($existingImages) > 0 ? $existingImages[count($existingImages) - 1]->getDisplayOrder() : 0;

        foreach ($imageFiles as $imageFile) {
            if ($imageFile['file'] instanceof UploadedFile) {
                $newFilename = uniqid() . '.' . $imageFile['file']->guessExtension();
                $targetDirectory = $this->getPath($product->getId());
                try {

                    $productImage = new ProductImage();
                    $productImage->setName($newFilename)
                        ->setOriginalName($imageFile['originalName'] ?? $imageFile['file']->getClientOriginalName())
                        ->setExtension($imageFile['file']->guessExtension())
                        ->setUrl(self::IMAGE_URL . $newFilename)
                        ->setProduct($product)
                        ->setDisplayOrder(++$maxOrder);

                    $this->entityManager->persist($productImage);
                    $uploadedImages[] = $productImage;
                    $imageFile['file']->move($targetDirectory, $newFilename);
                } catch (\Exception $e) {
                    $this->unlinkImage(self::IMAGE_URL . $newFilename);
                    throw new HttpException(
                        Response::HTTP_INTERNAL_SERVER_ERROR,
                        'Failed to upload image: ' . $e->getMessage()
                    );
                }
            }
        }

        $this->entityManager->flush();

        return $uploadedImages;
    }

    public function getPath(int $productId, string $imageName = ''): string
    {
        return $this->projectDir.self::IMAGE_URL.$productId.'/'.$imageName;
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