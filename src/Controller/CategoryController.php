<?php

namespace App\Controller;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CategoryController extends AbstractController
{
    #[Route('/categories', name: 'categories_list', methods: ['GET'])]
    public function list(CategoryRepository $categoryRepository, SerializerInterface $serializer, Request $request): Response
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $result = $categoryRepository->findPaginated($page, $limit);

        return new JsonResponse([
            'data' => json_decode($serializer->serialize($result['data'], 'json', ['groups' => ['category_default']])),
            'totalCount' => $result['totalCount'],
            'page' => $page,
            'limit' => $limit,
        ], 200);

    }
    #[Route('/categories/{id}', name: 'category_show', methods: ['GET'])]
    public function show(int $id, CategoryRepository $categoryRepository, SerializerInterface $serializer): Response
    {
        $category = $categoryRepository->findOneActiveById($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $data = $serializer->serialize($category, 'json', ['groups' => ['category_default']]);

        return new JsonResponse($data, 200, [], true);
    }

    #[Route('/categories', name: 'category_create', methods: ['POST'])]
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
            return new JsonResponse($serializer->serialize($errors, 'json'), 400, [], true);
        }

        $entityManager->persist($category);
        $entityManager->flush();

        return new JsonResponse(
            $serializer->serialize($category, 'json', ['groups' => ['category_default']]),
            201,
            [],
            true
        );
    }

    #[Route('/categories/{id}', name: 'category_update', methods: ['PUT'])]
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
            return new JsonResponse($serializer->serialize($errors, 'json'), 400, [], true);
        }

        $entityManager->flush();

        return new JsonResponse(
            $serializer->serialize($category, 'json', ['groups' => ['category_default']]),
            200,
            [],
            true
        );
    }

    #[Route('/categories/{id}', name: 'category_delete', methods: ['DELETE'])]
    public function delete(int $id, EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->find($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $category->setDeletedAt(new \DateTimeImmutable());

        $entityManager->flush();

        return new JsonResponse(null, 204); // No content, as the category is marked as deleted
    }

    #[Route('/categories/{id}/restore', name: 'category_restore', methods: ['POST'])]
    public function restore(int $id, EntityManagerInterface $entityManager): Response
    {
        $category = $entityManager->getRepository(Category::class)->find($id);

        if (!$category) {
            throw new NotFoundHttpException('Category not found');
        }

        $category->setDeletedAt(null);

        $entityManager->flush();

        return new JsonResponse(null, 204);
    }
}