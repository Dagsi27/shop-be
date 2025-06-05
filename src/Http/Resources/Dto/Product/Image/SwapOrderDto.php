<?php

namespace App\Http\Resources\Dto\Product\Image;

use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SwapOrderDto',
    required: ['firstImageId', 'secondImageId'],
    properties: [
        new OA\Property(
            property: 'firstImageId',
            type: 'integer',
            description: 'ID of the first image'
        ),
        new OA\Property(
            property: 'secondImageId',
            type: 'integer',
            description: 'ID of the second image'
        ),
    ]
)]
class SwapOrderDto extends ValidatableDto
{
    public function __construct(
        #[Assert\NotNull]
        #[Assert\Type('integer')]
        public readonly int $firstImageId,

        #[Assert\NotNull]
        #[Assert\Type('integer')]
        public readonly int $secondImageId,
    ) {
    }

    public static function fromRequest(Request $request): static
    {
        return new self(
            firstImageId: $request->request->get('firstImageId'),
            secondImageId: $request->request->get('secondImageId'),
        );
    }
}