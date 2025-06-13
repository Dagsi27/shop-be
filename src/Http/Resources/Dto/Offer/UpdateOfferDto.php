<?php

namespace App\Http\Resources\Dto\Offer;

use App\Attribute;
use App\Entity\Product;
use App\Entity\User;
use App\Http\Resources\ValidatableDto;
use Exception;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UpdateOfferDto',
    properties: [
        new OA\Property(
            property: 'productId',
            description: 'ID of the related product',
            type: 'integer',
            nullable: true
        ),
        new OA\Property(
            property: 'userId',
            description: 'ID of the user who made the offer',
            type: 'integer',
            nullable: true
        ),
        new OA\Property(
            property: 'buyerId',
            description: 'ID of the buyer (optional)',
            type: 'integer',
            nullable: true
        ),
        new OA\Property(
            property: 'status',
            description: 'Status of the offer',
            type: 'string',
            maxLength: 20,
            nullable: true
        ),
        new OA\Property(
            property: 'location',
            description: 'Location of the offer',
            type: 'string',
            maxLength: 100,
            nullable: true
        ),
        new OA\Property(
            property: 'soldAt',
            description: 'Date when the offer was sold',
            type: 'string',
            format: 'date-time',
            nullable: true
        ),
    ]
)]
class UpdateOfferDto extends ValidatableDto
{
    public function __construct(
        #[Attribute\AccessCheck(entity: Product::class)]
        public readonly ?int $productId = null,

        #[Attribute\AccessCheck(entity: User::class)]
        public readonly ?int $userId = null,

        #[Attribute\AccessCheck(entity: User::class)]
        public readonly ?int $buyerId = null,

        #[Assert\Length(max: 20, maxMessage: 'Status cannot be longer than 20 characters.')]
        public readonly ?string $status = null,

        #[Assert\Length(max: 100, maxMessage: 'Location cannot be longer than 100 characters.')]
        public readonly ?string $location = null,

        #[Assert\Type(\DateTimeImmutable::class)]
        public readonly ?\DateTimeImmutable $soldAt = null,
    ) {}

    /**
     * @throws Exception
     */
    public static function fromRequest(Request $request): static
    {
        $soldAtRaw = $request->get('soldAt');
        $soldAt = $soldAtRaw ? new \DateTimeImmutable($soldAtRaw) : null;

        return new self(
            productId: $request->get('productId'),
            userId: $request->get('userId'),
            buyerId: $request->get('buyerId'),
            status: $request->get('status'),
            location: $request->get('location'),
            soldAt: $soldAt,
        );
    }
}
