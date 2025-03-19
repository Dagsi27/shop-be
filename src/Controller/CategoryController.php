<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use FOS\RestBundle\View\View;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CategoryController extends AbstractFOSRestController
{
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

    #[Route('/api/categories', name: 'category_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ): Response {
        $data = $request->getContent();

        $category = $serializer->deserialize($data, Category::class, 'json');

        $errors = $validator->validate($category);

        if (count($errors) > 0) {
            return new JsonResponse($serializer->serialize($errors, null), 400, [], true);
        }

        $entityManager->persist($category);
        $entityManager->flush();

        return new JsonResponse(
            $serializer->normalize($category, null, ['groups' => ['category_default']]),
            Response::HTTP_CREATED
        );
    }

    #[Route('/api/categories/{id}/add-products', name: 'category_add_products', methods: ['POST'])]
    public function addProductsToCategory(
        int $id,
        Request $request,
        CategoryRepository $categoryRepository,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $category = $categoryRepository->find($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['products']) || !is_array($data['products'])) {
            return new JsonResponse(['error' => 'Invalid input. Expected an array of product IDs.'], 400);
        }

        $productIds = $data['products'];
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

    #[Route('/api/categories/{id}', name: 'category_update', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ): Response {
        $category = $entityManager->getRepository(Category::class)->find($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $data = $request->getContent();
        $serializer->deserialize($data, Category::class, 'json', ['object_to_populate' => $category]);

        $errors = $validator->validate($category);
        if (count($errors) > 0) {
            return new JsonResponse($serializer->serialize($errors, null), 400, [], true);
        }

        $entityManager->flush();

        return $this->handleView(View::create(
            $serializer->normalize($category, null, ['groups' => ['category_default']]),
            Response::HTTP_OK
        ));
    }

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