<?php
namespace App\Controller;

use App\Entity\Product;
use App\Entity\ProductImage;
use App\Form\Product\Image\ImageType;
use App\Form\Product\ProductType;
use App\Repository\ProductImageRepository;
use App\Service\ImageHandlerService;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use FOS\RestBundle\View\View;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ProductImageController extends AbstractFOSRestController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ImageHandlerService $imageHandler
    ) {}

    #[Route('/products/{productId}/images', name: 'get_product_images', methods: ['GET'])]
    public function getImages(int $productId, ProductImageRepository $productImageRepository, Request $request): Response
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $product = $this->entityManager->getRepository(Product::class)->find($productId);

        $images = $productImageRepository->findPaginated($productId, $page, $limit);

        if (!$product) {
            return $this->handleView(View::create(['error' => 'Product not found'], Response::HTTP_NOT_FOUND));
        }

        return $this->handleView(View::create($images, Response::HTTP_OK));
    }

    #[Route('/products/{productId}/images', name: 'add_image', methods: ['POST'])]
    public function create(
        int $productId,
        Request $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
    ): Response {
        $product = $entityManager->getRepository(Product::class)->find($productId);
        $form = $this->createForm(ImageType::class, $product);

        $form->handleRequest($request);

        if ($form->isSubmitted() && !$form->isValid()) {
            return $this->handleView($this->view($form, Response::HTTP_BAD_REQUEST));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->beginTransaction();

            try {
                $imageFiles = $form->get('image')->getData();


                $productImages = $this->imageHandler->handleImages($imageFiles, $product);

                $entityManager->commit();

                return $this->handleView($this->view(
                    $serializer->normalize($productImages),
                    Response::HTTP_CREATED
                ));
            } catch (\Exception $e) {
                $entityManager->rollback();
                $this->imageHandler->unlinkImage($imageUrl ?? null);
                return $this->handleView($this->view(
                    ['error' => 'An error occurred while adding image', 'details' => $e->getMessage()],
                    Response::HTTP_INTERNAL_SERVER_ERROR
                ));
            }
        }

        return $this->handleView($this->view(['errors' => 'Invalid form submission'], Response::HTTP_BAD_REQUEST));
    }

    #[Route('/products/{productId}/images/{imageId}', name: 'delete_product_image', methods: ['DELETE'])]
    public function deleteImage(int $productId, int $imageId, EntityManagerInterface $entityManager): Response
    {
        $product = $entityManager->getRepository(Product::class)->find($productId);
        $image = $entityManager->getRepository(ProductImage::class)->find($imageId);

        if (!$product || !$image) {
            return $this->handleView($this->view(['error' => 'Product or Image not found'], Response::HTTP_NOT_FOUND));
        }

        if ($image->getProduct()->getId() !== $product->getId()) {
            return $this->handleView($this->view(['error' => 'Invalid product or image'], Response::HTTP_NOT_FOUND));
        }

        $entityManager->beginTransaction();

        try {
            $filePath = $this->imageHandler->getPath($productId, $image->getName());

            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $entityManager->remove($image);
            $entityManager->flush();

            $entityManager->commit();

            return $this->handleView($this->view(['message' => 'Image deleted successfully'], Response::HTTP_OK));
        } catch (\Exception $e) {
            $entityManager->rollback();

            return $this->handleView($this->view(
                ['error' => 'Failed to delete image', 'details' => $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            ));
        }
    }

    #[Route('/products/{productId}/images/swap-order', name: 'swap_image_order', methods: ['POST'])]
    public function swapOrder(
        int $productId,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $product = $entityManager->getRepository(Product::class)->find($productId);

        if (!$product) {
            return $this->handleView($this->view(['error' => 'Product not found'], Response::HTTP_NOT_FOUND));
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['firstImage']) || !isset($data['secondImage'])) {
            return $this->handleView($this->view(['error' => 'Missing image IDs'], Response::HTTP_BAD_REQUEST));
        }

        $image1 = $entityManager->getRepository(ProductImage::class)->find($data['firstImage']);
        $image2 = $entityManager->getRepository(ProductImage::class)->find($data['secondImage']);

        if (!$image1 || !$image2) {
            return $this->handleView($this->view(['error' => 'One or both images not found'], Response::HTTP_NOT_FOUND));
        }

        if ($image1->getProduct()->getId() !== $productId || $image2->getProduct()->getId() !== $productId) {
            return $this->handleView($this->view(['error' => 'Images do not belong to the product'], Response::HTTP_BAD_REQUEST));
        }

        $entityManager->beginTransaction();

        try {
            $tempOrder = $image1->getDisplayOrder();
            $image1->setDisplayOrder($image2->getDisplayOrder());
            $image2->setDisplayOrder($tempOrder);

            $entityManager->persist($image1);
            $entityManager->persist($image2);
            $entityManager->flush();

            $entityManager->commit();

            return $this->handleView($this->view(
                ['message' => 'Image order swapped successfully'],
                Response::HTTP_OK
            ));
        } catch (\Exception $e) {
            $entityManager->rollback();

            return $this->handleView($this->view(
                ['error' => 'Failed to swap image order', 'details' => $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            ));
        }
    }
}
