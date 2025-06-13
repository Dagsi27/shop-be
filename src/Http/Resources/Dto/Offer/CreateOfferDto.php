<?php

namespace App\Http\Resources\Dto\Offer;

use App\Attribute;
use App\Entity\Product;
use App\Entity\User;
use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CreateOfferDto',
    required: ['productId', 'status', 'userId'],
    properties: [
        new OA\Property(
            property: 'productId',
            description: 'ID of the related product',
            type: 'integer'
        ),
        new OA\Property(
            property: 'userId',
            type: 'integer',
            description: 'ID of the user who made the offer'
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
            default: 'active',
            maxLength: 20
        ),
        new OA\Property(
            property: 'location',
            description: 'Location of the offer',
            type: 'string',
            maxLength: 100,
            nullable: true
        ),
    ]
)]
class CreateOfferDto extends ValidatableDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Product ID is required.', groups: ['create'])]
        #[Attribute\AccessCheck(entity: Product::class)]
        public readonly ?int $productId,

        #[Assert\NotBlank(message: 'User ID is required.', groups: ['create'])]
        #[Attribute\AccessCheck(entity: User::class)]
        public readonly ?int $userId,

        #[Attribute\AccessCheck(entity: User::class)]
        public readonly ?int $buyerId = null,

        #[Assert\NotBlank(message: 'Status is required.', groups: ['create'])]
        #[Assert\Length(max: 20, maxMessage: 'Status cannot be longer than 20 characters.')]
        public readonly string $status = 'active',

        #[Assert\Length(max: 100, maxMessage: 'Location cannot be longer than 100 characters.')]
        public readonly ?string $location = null,
    ) {}

    public static function fromRequest(Request $request): static
    {
        return new self(
            productId: $request->get('productId'),
            userId: $request->get('userId'),
            buyerId: $request->get('buyerId'),
            status: $request->get('status', 'active'),
            location: $request->get('location'),
        );
    }
}
