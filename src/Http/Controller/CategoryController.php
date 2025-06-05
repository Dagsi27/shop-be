<?php

namespace App\Http\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Http\Resources\Dto\Category\AddProductsToCategoryDto;
use App\Http\Resources\Dto\Category\CreateCategoryDto;
use App\Http\Resources\Dto\Category\UpdateCategoryDto;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use FOS\RestBundle\View\View;
use Nelmio\ApiDocBundle\Annotation\Model;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use OpenApi\Attributes as OA;

class CategoryController extends AbstractFOSRestController
{
    #[OA\Get(
        path: '/api/categories',
        summary: 'Get list of categories',
        tags: ['Category'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of categories',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: new Model(type: Category::class, groups: ['category_default']))
                        ),
                        new OA\Property(property: 'totalCount', type: 'integer'),
                        new OA\Property(property: 'page', type: 'integer'),
                        new OA\Property(property: 'limit', type: 'integer'),
                    ],
                    type: 'object'
                )
            )
        ]
    )]
    #[Route('/api/categories', name: 'categories_list', methods: ['GET'])]
    public function list(CategoryRepository $categoryRepository, Request $request, SerializerInterface $serializer): Response
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $result = $categoryRepository->findPaginated($page, $limit);

        $data = $serializer->normalize($result['data'], null, ['groups' => ['category_default']]);

        return $this->handleView(View::create([
            'data' => $data,
            'totalCount' => $result['totalCount'],
            'page' => $page,
            'limit' => $limit,
        ], Response::HTTP_OK));
    }

    #[OA\Get(
        path: '/api/categories/{id}',
        summary: 'Get category details',
        tags: ['Category'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Category ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Category details',
                content: new OA\JsonContent(ref: new Model(type: Category::class, groups: ['category_default']))
            ),
            new OA\Response(response: 404, description: 'Category not found'),
        ]
    )]
    #[Route('/api/categories/{id}', name: 'category_show', methods: ['GET'])]
    public function show(int $id, CategoryRepository $categoryRepository, SerializerInterface $serializer): Response
    {
        $category = $categoryRepository->findOneActiveById($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $data = $serializer->serialize($category, null, ['groups' => ['category_default']]);

        return $this->handleView(View::create($data, Response::HTTP_OK));
    }

    #[OA\Get(
        path: '/api/categories/{id}/products',
        summary: 'Get products by category',
        tags: ['Category'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Category ID',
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
                description: 'List of products in category',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(ref: new Model(type: Product::class, groups: ['product_default']))
                        ),
                        new OA\Property(property: 'totalCount', type: 'integer'),
                        new OA\Property(property: 'page', type: 'integer'),
                        new OA\Property(property: 'limit', type: 'integer'),
                    ],
                    type: 'object'
                )
            ),
            new OA\Response(response: 404, description: 'Category not found'),
        ]
    )]
    #[Route('/api/categories/{id}/products', name: 'category_products', methods: ['GET'])]
    public function getProductsByCategory(
        int $id,
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
        SerializerInterface $serializer,
        Request $request
    ): Response {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $category = $categoryRepository->findOneActiveById($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $conditions = ['category' => $category->getId()];
        $result = $productRepository->findPaginated($page, $limit, 'p', $conditions);

        return $this->handleView(View::create([
            'data' => json_decode($serializer->serialize($result['data'], 'json', ['groups' => ['product_default']])),
            'totalCount' => $result['totalCount'],
            'page' => $page,
            'limit' => $limit,
        ], Response::HTTP_OK));
    }

    #[OA\Post(
        path: '/api/categories',
        summary: 'Create a new category',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(ref: new Model(type: CreateCategoryDto::class))
            )
        ),
        tags: ['Category'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Category created',
                content: new OA\JsonContent(ref: new Model(type: Category::class, groups: ['category_default']))
            ),
            new OA\Response(response: 400, description: 'Invalid input'),
            new OA\Response(response: 500, description: 'Internal server error'),
        ]
    )]
    #[Route('/api/categories', name: 'category_create', methods: ['POST'])]
    public function create(
        CreateCategoryDto $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
    ): Response {
        $category = $serializer->denormalize($request, Category::class, null, [
            'groups' => ['category_default'],
        ]);

        $entityManager->persist($category);
        $entityManager->flush();

        return new JsonResponse(
            $serializer->normalize($category, null, ['groups' => ['category_default']]),
            Response::HTTP_CREATED
        );
    }

    #[OA\Post(
        path: '/api/categories/{id}/add-products',
        summary: 'Add products to a category',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(ref: new Model(type: AddProductsToCategoryDto::class))
            )
        ),
        tags: ['Category'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Category ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Products added to category'),
            new OA\Response(response: 404, description: 'Category or products not found'),
        ]
    )]
    #[Route('/api/categories/{id}/add-products', name: 'category_add_products', methods: ['POST'])]
    public function addProductsToCategory(
        Category $category,
        AddProductsToCategoryDto $request,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $productIds = $request->products;

        $products = $productRepository->findBy(['id' => $productIds]);

        if (count($products) !== count($productIds)) {
            return new JsonResponse(['error' => 'Some products not found.'], 404);
        }

        foreach ($products as $product) {
            $product->setCategory($category);
        }

        $entityManager->flush();

        return $this->handleView(View::create([
            'message' => 'Products successfully associated with category.'
        ], Response::HTTP_OK));
    }

    #[OA\Put(
        path: '/api/categories/{id}',
        summary: 'Update an existing category',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(ref: new Model(type: UpdateCategoryDto::class))
            )
        ),
        tags: ['Category'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Category ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Category updated',
                content: new OA\JsonContent(ref: new Model(type: Category::class, groups: ['category_default']))
            ),
            new OA\Response(response: 400, description: 'Invalid input'),
            new OA\Response(response: 404, description: 'Category not found'),
            new OA\Response(response: 500, description: 'Internal server error'),
        ]
    )]
    #[Route('/api/categories/{id}', name: 'category_update', methods: ['PUT'])]
    public function update(
        UpdateCategoryDto $request,
        Category $category,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
    ): Response {

        $serializer->denormalize($request, Category::class, null, [
            'groups' => ['category_default'],
            'object_to_populate' => $category,
        ]);
        $entityManager->flush();

        return $this->handleView(View::create(
            $serializer->normalize($category, null, ['groups' => ['category_default']]),
            Response::HTTP_OK
        ));
    }

    #[OA\Delete(
        path: '/api/categories/{id}',
        summary: 'Delete a category',
        tags: ['Category'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Category ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Category deleted'),
            new OA\Response(response: 404, description: 'Category not found'),
        ]
    )]
    #[Route('/api/categories/{id}', name: 'category_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->find($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $category->setDeletedAt(new \DateTimeImmutable());

        $entityManager->flush();

        return $this->handleView(View::create(null, Response::HTTP_NO_CONTENT));
    }

    #[OA\Post(
        path: '/api/categories/{id}/restore',
        summary: 'Restore a deleted category',
        tags: ['Category'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'Category ID',
                in: 'path',
                required: true,
                schema: new OA\Schema(type: 'integer')
            ),
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Category restored successfully'
            ),
            new OA\Response(
                response: 404,
                description: 'Category not found'
            ),
        ]
    )]
    #[Route('/api/categories/{id}/restore', name: 'category_restore', methods: ['POST'])]
    public function restore(int $id, EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->find($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $category->setDeletedAt(null);

        $entityManager->flush();

        return $this->handleView(View::create(null, Response::HTTP_NO_CONTENT));
    }
}