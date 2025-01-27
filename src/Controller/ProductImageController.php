<?php
namespace App\Controller;

use App\Entity\Product;
use App\Entity\ProductImage;
use App\Service\ImageHandlerService;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use FOS\RestBundle\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProductImageController extends AbstractFOSRestController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ImageHandlerService $imageHandler
    ) {}

    #[Route('/products/{productId}/images', name: 'get_product_images', methods: ['GET'])]
    public function getImages(int $productId): Response
    {
        $product = $this->entityManager->getRepository(Product::class)->find($productId);

        if (!$product) {
            return $this->handleView(View::create(['error' => 'Product not found'], Response::HTTP_NOT_FOUND));
        }

        $images = $this->entityManager->getRepository(ProductImage::class)->findBy(['product' => $product]);

        return $this->handleView(View::create($images, Response::HTTP_OK));
    }

    #[Route('/products/{productId}/images/{imageId}', name: 'delete_product_image', methods: ['DELETE'])]
    public function deleteImage(Product $product, ProductImage $image): Response
    {
        if ($image->getProductId() !== $product->getId()) {
            return $this->handleView(View::create(['error' => 'Invalid product or image'], Response::HTTP_NOT_FOUND));
        }

        $this->entityManager->beginTransaction();

        try {
            $product->setProductImage(null);

            $filePath = $this->imageHandler->getPath();
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $this->entityManager->remove($image);
            $this->entityManager->flush();

            $this->entityManager->commit();

            return $this->handleView(View::create(['message' => 'Image deleted successfully'], Response::HTTP_OK));
        } catch (\Exception $e) {
            $this->entityManager->rollback();
            return $this->handleView(View::create(['error' => 'Failed to delete image', 'details' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR));
        }
    }

}
