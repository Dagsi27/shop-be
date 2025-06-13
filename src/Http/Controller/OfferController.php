<?php
namespace App\Http\Controller;

use App\Entity\Category;
use App\Entity\Offer;
use App\Entity\Product;
use App\Entity\User;
use App\Http\Resources\Dto\Offer\CreateOfferDto;
use App\Http\Resources\Dto\Offer\UpdateOfferDto;
use App\Http\Resources\Dto\Product\CreateProductDto;
use App\Http\Resources\Dto\Product\UpdateProductDto;
use App\Repository\OfferRepository;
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
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @OA\Tag(name="Offer", description="Operations related to offers")
 */
class OfferController extends AbstractFOSRestController
{
    public function __construct(
        protected readonly ImageHandlerService $imageHandler
    ) {}

    #[OA\Get(
        path: "/api/offers",
        summary: "Get list of offers",
        tags: ["Offer"],
        parameters: [
            new OA\Parameter(name: "page", in: "query", required: false, schema: new OA\Schema(type: "integer"), description: "Page number"),
            new OA\Parameter(name: "limit", in: "query", required: false, schema: new OA\Schema(type: "integer"), description: "Number of items per page")
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "List of offers with pagination",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "array",
                            items: new OA\Items(ref: new Model(type: Offer::class, groups: ['offer_default']))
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
    #[Route('/api/offers', name: 'offers_list', methods: ['GET'])]
    public function list(OfferRepository $offerRepository, Request $request, SerializerInterface $serializer): Response
    {
        $page = (int) $request->query->get('page', 1);
        $limit = (int) $request->query->get('limit', 10);

        $result = $offerRepository->findPaginated($page, $limit);

        $data = $serializer->normalize($result['data'], null, ['groups' => ['offer_default']]);

        return $this->handleView($this->view([
            'data' => $data,
            'totalCount' => $result['totalCount'],
            'page' => $page,
            'limit' => $limit,
        ], Response::HTTP_OK));
    }

    #[OA\Get(
        path: "/api/offers/{id}",
        summary: "Get offer details by ID",
        tags: ["Offer"],
        parameters: [
            new OA\Parameter(
                name: "id",
                description: "Offer ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Offer details",
                content: new OA\JsonContent(
                    ref: new Model(type: Offer::class, groups: ['offer_default'])
                )
            ),
            new OA\Response(
                response: 404,
                description: "Offer not found"
            )
        ]
    )]
    #[Route('/api/offers/{id}', name: 'offer_show', methods: ['GET'])]
    public function show(int $id, OfferRepository $offerRepository): Response
    {
        $offer = $offerRepository->find($id);

        if (!$offer) {
            return $this->handleView($this->view(['message' => 'Offer not found'], Response::HTTP_NOT_FOUND));
        }

        return $this->handleView($this->view($offer, Response::HTTP_OK, [
            'groups' => ['offer_default']
        ]));
    }

    #[OA\Post(
        path: "/api/offers",
        summary: "Create a new offer",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'application/x-www-form-urlencoded',
                schema: new OA\Schema(ref: new Model(type: CreateOfferDto::class))
            )
        ),
        tags: ["Offer"],
        responses: [
            new OA\Response(
                response: 201,
                description: "Offer created successfully",
                content: new OA\JsonContent(ref: new Model(type: Offer::class, groups: ['offer_default']))
            ),
            new OA\Response(response: 400, description: "Invalid input"),
            new OA\Response(response: 500, description: "Internal server error")
        ]
    )]
    #[Route('/api/offers', name: 'offer_create', methods: ['POST'])]
    public function create(
        CreateOfferDto $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer,
    ): Response
    {
        $entityManager->beginTransaction();

        $product = $entityManager->getRepository(Product::class)->find($request->productId);
        if (!$product) {
            return $this->handleView($this->view(['error' => 'Invalid product ID'], Response::HTTP_BAD_REQUEST));
        }

        $user = $entityManager->getRepository(User::class)->find($request->userId);
        if (!$user) {
            return $this->handleView($this->view(['error' => 'Invalid user ID'], Response::HTTP_BAD_REQUEST));
        }

        $buyer = null;
        if ($request->buyerId !== null) {
            $buyer = $entityManager->getRepository(User::class)->find($request->buyerId);
            if (!$buyer) {
                return $this->handleView($this->view(['error' => 'Invalid buyer ID'], Response::HTTP_BAD_REQUEST));
            }
        }

        /** @var Offer $offer */
        $offer = $serializer->denormalize($request, Offer::class, null, [
            'groups' => ['offer_default'],
        ]);

        $offer->setProduct($product);
        $offer->setUser($user);
        $offer->setBuyer($buyer);

        try {
            $entityManager->persist($offer);
            $entityManager->flush();
            $entityManager->commit();

            return $this->handleView($this->view(
                $serializer->normalize($offer, null, ['groups' => ['offer_default']]),
                Response::HTTP_CREATED
            ));
        } catch (\Throwable $e) {
            $entityManager->rollback();
            return $this->handleView($this->view([
                'error' => 'An error occurred while creating the offer',
                'details' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR));
        }
    }

    #[OA\Put(
        path: "/api/offers/{id}",
        summary: "Update an existing offer",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: "application/x-www-form-urlencoded",
                schema: new OA\Schema(ref: new Model(type: UpdateOfferDto::class))
            )
        ),
        tags: ["Offer"],
        parameters: [
            new OA\Parameter(
                name: "id",
                description: "ID of the offer to update",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Offer updated successfully",
                content: new OA\JsonContent(ref: new Model(type: Offer::class, groups: ["offer_default"]))
            ),
            new OA\Response(response: 400, description: "Invalid input"),
            new OA\Response(response: 404, description: "Offer not found"),
            new OA\Response(response: 500, description: "Internal server error")
        ]
    )]
    #[Route('/api/offers/{id}', name: 'offer_update', methods: ['PUT'])]
    public function update(
        int $id,
        UpdateOfferDto $request,
        EntityManagerInterface $entityManager,
        SerializerInterface $serializer
    ): Response {
        $entityManager->beginTransaction();

        try {
            $offer = $entityManager->getRepository(Offer::class)->find($id);

            if (!$offer) {
                return $this->handleView($this->view(['error' => 'Offer not found'], Response::HTTP_NOT_FOUND));
            }

            $serializer->denormalize($request, Offer::class, null, [
                'object_to_populate' => $offer,
                'groups' => ['offer_default'],
            ]);

            $entityManager->flush();

            $entityManager->commit();

            return $this->handleView($this->view(
                $serializer->normalize($offer, null, ['groups' => ['offer_default']]),
                Response::HTTP_OK
            ));
        } catch (\Throwable $e) {
            $entityManager->rollback();
            return $this->handleView($this->view([
                'error' => 'An error occurred while updating the offer',
                'details' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR));
        }
    }

    #[OA\Delete(
        path: "/api/offers/{id}",
        summary: "Delete an offer",
        tags: ["Offer"],
        parameters: [
            new OA\Parameter(
                name: "id",
                description: "ID of the offer to delete",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(response: 204, description: "Offer deleted successfully"),
            new OA\Response(response: 404, description: "Offer not found"),
            new OA\Response(response: 500, description: "Internal server error")
        ]
    )]
    #[Route('/api/offers/{id}', name: 'offer_delete', methods: ['DELETE'])]
    public function delete(
        int $id,
        EntityManagerInterface $entityManager
    ): Response {
        $entityManager->beginTransaction();

        try {
            $offer = $entityManager->getRepository(Offer::class)->find($id);

            if (!$offer) {
                return $this->handleView($this->view(['error' => 'Offer not found'], Response::HTTP_NOT_FOUND));
            }

            $entityManager->remove($offer);
            $entityManager->flush();

            $entityManager->commit();

            return $this->handleView($this->view(null, Response::HTTP_NO_CONTENT));
        } catch (\Throwable $e) {
            $entityManager->rollback();

            return $this->handleView($this->view([
                'error' => 'An error occurred while deleting the offer',
                'details' => $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR));
        }
    }

}