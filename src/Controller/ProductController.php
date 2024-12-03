<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProductController extends AbstractController
{
    #[Route('/products', name: 'products_list', methods: ['GET'])]
    public function list(ProductRepository $productRepository, SerializerInterface $serializer, Request $request): Response
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $result = $productRepository->findPaginated($page, $limit);

        return new JsonResponse([
            'data' => json_decode($serializer->serialize($result['data'], 'json', ['groups' => ['product_default']])),
            'totalCount' => $result['totalCount'],
            'page' => $page,
            'limit' => $limit,
        ], 200);

    }

    #[Route('/products/{id}', name: 'product_show', methods: ['GET'])]
    public function show(int $id, ProductRepository $productRepository, SerializerInterface $serializer): Response
    {
        $product = $productRepository->findOneActiveById($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        $data = $serializer->serialize($product, 'json', ['groups' => ['product_default']]);

        return new JsonResponse($data, 200, [], true);
    }

    #[Route('/products', name: 'product_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ): Response {
        $data = $request->getContent();

        $product = $serializer->deserialize($data, Product::class, 'json', ['groups' => ['product_default']]);

        $categoryId = json_decode($data, true)['category'];

        if ($categoryId) {
            $category = $entityManager->getRepository(Category::class)->find($categoryId);
            if ($category) {
                $product->setCategory($category);
            } else {
                return new JsonResponse(['error' => 'Category not found'], 400);
            }
        }

        $errors = $validator->validate($product);
        if (count($errors) > 0) {
            return new JsonResponse($serializer->serialize($errors, 'json'), 400, [], true);
        }

        $entityManager->persist($product);
        $entityManager->flush();

        return new JsonResponse(
            $serializer->serialize($product, 'json', ['groups' => ['product_default']]),
            201,
            [],
            true
        );
    }

    #[Route('/products/{id}', name: 'product_update', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ): Response {
        $product = $entityManager->getRepository(Product::class)->find($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        $data = $request->getContent();
        $serializer->deserialize($data, Product::class, 'json', ['object_to_populate' => $product]);

        $errors = $validator->validate($product);
        if (count($errors) > 0) {
            return new JsonResponse($serializer->serialize($errors, 'json'), 400, [], true);
        }

        $entityManager->flush();

        return new JsonResponse(
            $serializer->serialize($product, 'json', ['groups' => ['product_default']]),
            200,
            [],
            true
        );
    }

    #[Route('/products/{id}', name: 'product_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $entityManager): Response
    {
        $product = $entityManager->getRepository(Product::class)->find($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        $product->setDeletedAt(new \DateTimeImmutable());

        $entityManager->flush();

        return new JsonResponse(null, 204); // No content, as the product is marked as deleted
    }

    #[Route('/products/{id}/restore', name: 'product_restore', methods: ['POST'])]
    public function restore(int $id, EntityManagerInterface $entityManager): Response
    {
        $product = $entityManager->getRepository(Product::class)->find($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        $product->setDeletedAt(null);

        $entityManager->flush();

        return new JsonResponse(null, 204);
    }

    /**
     * HARD DELETE
    #[Route('/products/{id}', name: 'product_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $entityManager): Response
    {
        $product = $entityManager->getRepository(Product::class)->find($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        $entityManager->remove($product);
        $entityManager->flush();

        return new JsonResponse(null, 204);
    }*/
}