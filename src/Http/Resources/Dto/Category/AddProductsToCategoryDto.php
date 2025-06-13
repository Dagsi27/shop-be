<?php

namespace App\Http\Resources\Dto\Category;

use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AddProductsToCategoryDto',
    required: ['products'],
    properties: [
        new OA\Property(
            property: 'products',
            description: 'Array of product IDs to be added to category',
            type: 'array',
            items: new OA\Items(type: 'integer', format: 'int64', minimum: 1)
        )
    ]
)]
class AddProductsToCategoryDto extends ValidatableDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Products array cannot be empty.')]
        #[Assert\Count(min: 1, minMessage: 'At least one product ID is required.')]
        #[Assert\All([
            new Assert\Type(type: 'integer', message: 'Each product ID must be an integer.'),
            new Assert\Positive(message: 'Each product ID must be a positive integer.'),
        ])]
        public readonly array $products
    ) {
    }

    public static function fromRequest(Request $request): static
    {
        return new self(
            products: $request->get('products')
        );
    }
}
