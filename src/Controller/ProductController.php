<?php
namespace App\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ProductController extends AbstractFOSRestController
{
    #[Route('/products', name: 'products_list', methods: ['GET'])]
    public function list(ProductRepository $productRepository, Request $request): Response
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $result = $productRepository->findPaginated($page, $limit);

        return $this->handleView($this->view([
            'data' => $result['data'],
            'totalCount' => $result['totalCount'],
            'page' => $page,
            'limit' => $limit
        ], Response::HTTP_OK));
    }

    #[Route('/products/{id}', name: 'product_show', methods: ['GET'])]
    public function show(int $id, ProductRepository $productRepository): Response
    {
        $product = $productRepository->findOneActiveById($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        return $this->handleView($this->view($product, Response::HTTP_OK));
    }

    #[Route('/products', name: 'product_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        SerializerInterface $serializer
    ): Response {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();
            if ($imageFile) {
                $newFilename = uniqid() . '.' . $imageFile->guessExtension();
                $targetDirectory = $this->getParameter('kernel.project_dir') . '/public/uploads/images';

                try {
                    $imageFile->move($targetDirectory, $newFilename);

                    $product->setImageUrl('/uploads/images/' . $newFilename);
                    $product->setImageName($imageFile->getClientOriginalName());
                } catch (\Exception $e) {
                    return $this->json(['error' => 'Failed to upload image: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
                }
            }

            $errors = $validator->validate($product);
            if (count($errors) > 0) {
                return $this->json(['errors' => (string) $errors], Response::HTTP_BAD_REQUEST);
            }

            $entityManager->persist($product);
            $entityManager->flush();

            return $this->json(
                ['status' => 'Product created', 'product' => $serializer->normalize($product, null, ['groups' => ['product_default']])],
                Response::HTTP_CREATED
            );
        }

        $errors = ['something went wrong.'];
        foreach ($form->getErrors(true) as $error) {
            $errors[] = $error->getMessage();
        }

        return $this->json(['errors' => $errors], Response::HTTP_BAD_REQUEST);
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
            return $this->handleView($this->view($errors, Response::HTTP_BAD_REQUEST));
        }

        $entityManager->flush();

        return $this->handleView($this->view($product, Response::HTTP_OK));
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

        return $this->handleView($this->view(null, Response::HTTP_NO_CONTENT)); // No content, as the product is marked as deleted
    }

    #[Route('/products/{id}/image', name: 'product_image', methods: ['GET'])]
    public function getImage(int $id, ProductRepository $productRepository): Response
    {
        $product = $productRepository->find($id);

        if (!$product || !$product->getImageUrl()) {
            return $this->handleView($this->view(['error' => 'Image not found for this product'], Response::HTTP_NOT_FOUND));
        }

        $imagePath = $this->getParameter('kernel.project_dir') . '/public' . $product->getImageUrl();

        if (!file_exists($imagePath)) {
            return $this->handleView($this->view(['error' => 'Image file does not exist'], Response::HTTP_NOT_FOUND));
        }

        $file = new File($imagePath);

        return new Response(
            file_get_contents($file->getRealPath()),
            Response::HTTP_OK,
            [
                'Content-Type' => mime_content_type($file->getRealPath()),
                'Content-Length' => $file->getSize(),
                'Cache-Control' => 'public, max-age=3600',
            ]
        );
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

        return $this->handleView($this->view(null, Response::HTTP_NO_CONTENT));
    }
}