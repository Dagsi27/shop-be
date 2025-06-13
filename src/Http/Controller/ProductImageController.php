<?php
namespace App\Http\Controller;

use App\Entity\Product;
use App\Entity\ProductImage;
use App\Http\Resources\Dto\Default\UploadData\UploadDataDto;
use App\Http\Resources\Dto\Product\Image\AddProductImageDto;
use App\Http\Resources\Dto\Product\Image\SwapOrderDto;
use App\Repository\ProductImageRepository;
use App\Service\ImageHandlerService;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use FOS\RestBundle\View\View;
use Nelmio\ApiDocBundle\Annotation\Model;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use OpenApi\Attributes as OA;

/**
 * @OA\Tag(name="ProductImage", description="Operations related to product images")
 */
class ProductImageController extends AbstractFOSRestController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ImageHandlerService $imageHandler
    ) {}

    #[OA\Get(
        path: '/api/products/{productId}/images',
        summary: 'Get list of images for a product',
        tags: ['ProductImage'],
        parameters: [
            new OA\Parameter(
                name: 'productId',
                description: 'Product ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'page',
                description: 'Page number',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1)
            ),
            new OA\Parameter(
                name: 'limit',
                description: 'Number of items per page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 10)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of product images',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: new Model(type: ProductImage::class, groups: ['product_image_list']))
                        ),
                        new OA\Property(property: 'totalCount', type: 'integer'),
                        new OA\Property(property: 'page', type: 'integer'),
                        new OA\Property(property: 'limit', type: 'integer'),
                    ],
                    type: 'object'
                )
            ),
            new OA\Response(response: 404, description: 'Product not found'),
        ]
    )]
    #[Route('/api/products/{productId}/images', name: 'get_product_images', methods: ['GET'])]
    public function getImages(int $productId, ProductImageRepository $productImageRepository, Request $request, SerializerInterface $serializer): Response
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $product = $this->entityManager->getRepository(Product::class)->find($productId);

        $images = $productImageRepository->findPaginated($productId, $page, $limit);

        if (!$product) {
            return $this->handleView(View::create(['error' => 'Product not found'], Response::HTTP_NOT_FOUND));
        }
        $data = $serializer->normalize($images['data'], null, ['groups' => ['product_image_list']]);

        return $this->handleView($this->view([
            'data' => $data,
            'totalCount' => $images['totalCount'],
            'page' => $page,
            'limit' => $limit
        ], Response::HTTP_OK));
    }


    #[OA\Post(
        path: '/api/products/{productId}/images',
        summary: 'Add an image to a product',
        tags: ['ProductImage'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(ref: new Model(type: AddProductImageDto::class))
            )
        ),
        parameters: [
            new OA\Parameter(
                name: 'productId',
                description: 'Product ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Image added successfully',
                content: new OA\JsonContent(ref: new Model(type: ProductImage::class, groups: ['product_image_list']))
            ),
            new OA\Response(response: 400, description: 'Invalid input'),
            new OA\Response(response: 500, description: 'Internal server error'),
        ]
    )]
    #[Route('/api/products/{productId}/images', name: 'product_add_images', methods: ['POST'])]
    public function create(
        int $productId,
        AddProductImageDto $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer
    ): Response {
        $product = $entityManager->getRepository(Product::class)->find($productId);

        if (!$product) {
            return $this->json(['error' => 'Product not found'], Response::HTTP_BAD_REQUEST);
        }

        $entityManager->beginTransaction();

        try {
            $productImages = $this->imageHandler->handleImages($request->images, $product);

            $entityManager->commit();

            return $this->handleView($this->view(
                $serializer->normalize($productImages),
                Response::HTTP_CREATED
            ));
        } catch (\Throwable $e) {
            $entityManager->rollback();
            $this->imageHandler->unlinkImage(null);

            return $this->json([
                'error' => 'An error occurred while adding the images',
                'details' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[OA\Delete(
        path: '/api/products/{productId}/images/{imageId}',
        summary: 'Delete an image from a product',
        tags: ['ProductImage'],
        parameters: [
            new OA\Parameter(
                name: 'productId',
                description: 'Product ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
            new OA\Parameter(
                name: 'imageId',
                description: 'Image ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Image deleted successfully'),
            new OA\Response(response: 404, description: 'Product or image not found'),
            new OA\Response(response: 500, description: 'Internal server error'),
        ]
    )]
    #[Route('/api/products/{productId}/images/{imageId}', name: 'delete_product_image', methods: ['DELETE'])]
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

    #[OA\Post(
        path: '/api/products/{productId}/images/swap-order',
        summary: 'Swap order of two images for a product',
        tags: ['ProductImage'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/x-www-form-urlencoded',
                schema: new OA\Schema(ref: new Model(type: SwapOrderDto::class))
            )
        ),
        parameters: [
            new OA\Parameter(
                name: 'productId',
                description: 'Product ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Image order swapped successfully'),
            new OA\Response(response: 400, description: 'Invalid input'),
            new OA\Response(response: 404, description: 'Product or image not found'),
            new OA\Response(response: 500, description: 'Internal server error'),
        ]
    )]
    #[Route('/api/products/{productId}/images/swap-order', name: 'swap_image_order', methods: ['POST'])]
    public function swapOrder(
        int $productId,
        SwapOrderDto $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $product = $entityManager->getRepository(Product::class)->find($productId);

        if (!$product) {
            return $this->handleView($this->view(['error' => 'Product not found'], Response::HTTP_NOT_FOUND));
        }

        $image1 = $entityManager->getRepository(ProductImage::class)->find($request->firstImageId);
        $image2 = $entityManager->getRepository(ProductImage::class)->find($request->secondImageId);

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
