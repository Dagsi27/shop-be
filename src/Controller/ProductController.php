<?php
namespace App\Controller;

use App\Entity\Product;
use App\Form\Product\ProductType;
use App\Http\Resources\MapMultipartPayload;
use App\Http\Resources\Product\CreateProductDto;
use App\Repository\ProductRepository;
use App\Service\ImageHandlerService;
use Doctrine\ORM\EntityManagerInterface;
use FOS\RestBundle\Controller\AbstractFOSRestController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @OA\Tag(name="Product", description="Operations related to products")
 */
class ProductController extends AbstractFOSRestController
{
    public function __construct(
        protected readonly ImageHandlerService $imageHandler
    ) {}

    public function __invoke(Request $request, ValidatorInterface $validator): void
    {
        $dto = new CreateProductDto(...$request->request->all());

        $errors = $validator->validate($dto);
        if (count($errors) > 0) {
            dd($errors);
        }

        dd($dto);
    }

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

    #[Route('/api/products/{id}', name: 'product_show', methods: ['GET'])]
    public function show(int $id, ProductRepository $productRepository): Response
    {
        $product = $productRepository->findOneActiveById($id);

        if (!$product) {
            throw new NotFoundHttpException('Product not found');
        }

        return $this->handleView($this->view($product, Response::HTTP_OK));
    }

    #[Route('/api/products', name: 'product_create', methods: ['POST'])]
    public function create(
        CreateProductDto $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
        SerializerInterface $serializer,
    ): Response {
        dd($request);
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);

        $form->handleRequest($request);

        if ($form->isSubmitted() && !$form->isValid()) {
            return $this->handleView($this->view($form, Response::HTTP_BAD_REQUEST));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->beginTransaction();

            try {
                $product->validate($validator);

                $imageFiles = $form->get('image')->getData();

                $entityManager->persist($product);
                $entityManager->flush();
                if ($imageFiles) {
                    $this->imageHandler->handleImages($imageFiles, $product);
                }
                $entityManager->commit();

                return $this->handleView($this->view(
                    $serializer->normalize($product, null, ['groups' => ['product_default']]),
                    Response::HTTP_CREATED
                ));
            } catch (\Exception $e) {
                $entityManager->rollback();
                $this->imageHandler->unlinkImage($imageUrl ?? null);
                return $this->handleView($this->view(
                    ['error' => 'An error occurred while creating the product', 'details' => $e->getMessage()],
                    Response::HTTP_INTERNAL_SERVER_ERROR
                ));
            }
        }

        return $this->handleView($this->view(['errors' => 'Invalid form submission'], Response::HTTP_BAD_REQUEST));
    }

    #[Route('/api/products/{id}', name: 'product_update', methods: ['PUT'])]
    public function update(
        Product $product,
        Request $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ): Response {
        $data = $request->getContent();

        $serializer->deserialize($data, Product::class, 'json', ['object_to_populate' => $product]);

        $errors = $validator->validate($product);
        if (count($errors) > 0) {
            return $this->handleView($this->view($errors, Response::HTTP_BAD_REQUEST));
        }

        $entityManager->flush();

        return $this->handleView($this->view($product, Response::HTTP_OK));
    }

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