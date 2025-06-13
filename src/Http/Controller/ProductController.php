<?php
namespace App\Http\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Http\Resources\Dto\Product\CreateProductDto;
use App\Http\Resources\Dto\Product\UpdateProductDto;
use App\Repository\ProductRepository;
use App\Service\ImageHandlerService;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use Nelmio\ApiDocBundle\Annotation\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;

/**
 * @OA\Tag(name="Product", description="Operations related to products")
 */
class ProductController extends AbstractFOSRestController
{
    public function __construct(
        protected readonly ImageHandlerService $imageHandler
    ) {}

    #[OA\Get(
        path: "/api/products",
        summary: "Get list of products",
        tags: ["Product"],
        parameters: [
            new OA\Parameter(name: "page", in: "query", required: false, schema: new OA\Schema(type: "integer"), description: "Page number"),
            new OA\Parameter(name: "limit", description: "Number of items per page", in: "query", required: false,
                schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "List of products with pagination",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "array",
                            items: new OA\Items(ref: new Model(type: Product::class, groups: ['product_default']))
                        ),
                        new OA\Property(property: "totalCount", type: "integer"),
                        new OA\Property(property: "page", type: "integer"),
                        new OA\Property(property: "limit", type: "integer"),
                    ],
                    type: "object"
                )
            )
        ]
    )]
    #[Route('/api/products', name: 'products_list', methods: ['GET'])]
    public function list(ProductRepository $productRepository, Request $request, SerializerInterface $serializer): Response
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $result = $productRepository->findPaginated($page, $limit);

        $data = $serializer->normalize($result['data'], null, ['groups' => ['product_default']]);

        return $this->handleView($this->view([
            'data' => $data,
            'totalCount' => $result['totalCount'],
            'page' => $page,
            'limit' => $limit
        ], Response::HTTP_OK));
    }

    #[OA\Get(
        path: "/api/products/{id}",
        summary: "Get a single product by ID",
        tags: ["Product"],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"), description: "Product ID")
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Product details",
                content: new OA\JsonContent(ref: new Model(type: Product::class, groups: ['product_default']))
            ),
            new OA\Response(response: 404, description: "Product not found")
        ]
    )]

    #[OA\Post(
        path: "/api/products",
        summary: "Create a new product",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/x-www-form-urlencoded',
                schema: new OA\Schema(ref: new Model(type: CreateProductDto::class))
            )
        ),
        tags: ["Product"],
        responses: [
            new OA\Response(
                response: 201,
                description: "Product created successfully",
                content: new OA\JsonContent(ref: new Model(type: Product::class, groups: ['product_default']))
            ),
            new OA\Response(response: 400, description: "Invalid input"),
            new OA\Response(response: 500, description: "Internal server error")
        ]
    )]
    #[Route('/api/products/{id}', name: 'product_show', methods: ['GET'])]
    public function show(int $id, ProductRepository $productRepository): Response
    {
        $product = $productRepository->findOneActiveById($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        return $this->handleView($this->view($product, Response::HTTP_OK));
    }

    #[OA\Post(
        path: "/api/products",
        summary: "Create a new product",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/x-www-form-urlencoded',
                schema: new OA\Schema(ref: new Model(type: CreateProductDto::class))
            )
        ),
        tags: ["Product"],
        responses: [
            new OA\Response(
                response: 201,
                description: "Product created successfully",
                content: new OA\JsonContent(ref: new Model(type: Product::class, groups: ['product_default']))
            ),
            new OA\Response(response: 400, description: "Invalid input"),
            new OA\Response(response: 500, description: "Internal server error")
        ]
    )]
    #[Route('/api/products', name: 'product_create', methods: ['POST'])]
    public function create(
        CreateProductDto $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
    ): Response {
        $entityManager->beginTransaction();
        $category = $entityManager->getRepository(Category::class)->find($request->categoryId);

        if (!$category) {
            return $this->handleView($this->view(['error' => 'Invalid category ID'], Response::HTTP_BAD_REQUEST));
        }

        $product = $serializer->denormalize($request, Product::class, null, [
            'groups' => ['product_default'],
        ]);

        try {
            $entityManager->persist($product);
            $entityManager->flush();

            if (!empty($request->images)) {
                $this->imageHandler->handleImages($request->images, $product);
            }

            $entityManager->commit();

            return $this->handleView($this->view(
                $serializer->normalize($product, null, ['groups' => ['product_default']]),
                Response::HTTP_CREATED
            ));
        } catch (\Throwable $e) {
            $entityManager->rollback();
            $this->imageHandler->unlinkImage(null);
            return $this->handleView($this->view([
                'error' => 'An error occurred while creating the product',
                'details' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR));
        }
    }

    #[OA\Put(
        path: "/api/products/{id}",
        summary: "Update an existing product",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/x-www-form-urlencoded',
                schema: new OA\Schema(ref: new Model(type: UpdateProductDto::class))
            )
        ),
        tags: ["Product"],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, schema: new OA\Schema(type: "integer"), description: "Product ID")
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Product updated successfully",
                content: new OA\JsonContent(ref: new Model(type: Product::class, groups: ['product_default']))
            ),
            new OA\Response(response: 400, description: "Invalid input"),
            new OA\Response(response: 404, description: "Product not found")
        ]
    )]
    #[Route('/api/products/{id}', name: 'product_update', methods: ['PUT'])]
    public function update(
        UpdateProductDto $request,
        Product $product,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
    ): Response {
        $category = $entityManager->getRepository(Category::class)->find($request->categoryId ?? $product->getCategory()->getId());

        if (!$category) {
            return $this->handleView($this->view(['error' => 'Invalid category ID'], Response::HTTP_BAD_REQUEST));
        }

        $serializer->denormalize($request, Product::class, null, [
            'groups' => ['product_default'],
            'object_to_populate' => $product,
        ]);

        $product->setCategory($category);

        $entityManager->flush();

        return $this->handleView($this->view(
            $serializer->normalize($product, null, ['groups' => ['product_default']]),
            Response::HTTP_OK
        ));
    }

    #[OA\Delete(
        path: "/api/products/{id}",
        summary: "Soft delete a product",
        tags: ["Product"],
        parameters: [
            new OA\Parameter(name: "id", description: "Product ID", in: "path", required: true,
                schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(response: 204, description: "Product deleted successfully"),
            new OA\Response(response: 404, description: "Product not found"),
            new OA\Response(response: 500, description: "Internal server error")
        ]
    )]
    #[Route('/api/products/{id}', name: 'product_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $entityManager): Response
    {
        $entityManager->beginTransaction();

        try {
            $product = $entityManager->getRepository(Product::class)->find($id);

            if (!$product) {
                throw new NotFoundHttpException('Product not found');
            }

            $product->setDeletedAt(new \DateTimeImmutable());
            $entityManager->flush();
            $entityManager->commit();

            return $this->handleView($this->view(null, Response::HTTP_NO_CONTENT));
        } catch (\Exception $e) {
            $entityManager->rollback();

            return $this->handleView($this->view(
                ['error' => 'An error occurred while deleting the product', 'details' => $e->getMessage()],
                Response::HTTP_INTERNAL_SERVER_ERROR
            ));
        }
    }

    #[OA\Post(
        path: "/api/products/{id}/restore",
        summary: "Restore a soft-deleted product",
        tags: ["Product"],
        parameters: [
            new OA\Parameter(name: "id", description: "Product ID", in: "path", required: true,
                schema: new OA\Schema(type: "integer"))
        ],
        responses: [
            new OA\Response(response: 204, description: "Product restored successfully"),
            new OA\Response(response: 404, description: "Product not found")
        ]
    )]
    #[Route('/api/products/{id}/restore', name: 'product_restore', methods: ['POST'])]
    public function restore(int $id, EntityManagerInterface $entityManager): Response
    {
        $product = $entityManager->getRepository(Product::class)->find($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        $product->setDeletedAt(null);

        $entityManager->flush();

        return $this->handleView($this->view(null, Response::HTTP_NO_CONTENT));
    }
}