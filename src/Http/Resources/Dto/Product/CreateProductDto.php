<?php

namespace App\Http\Resources\Dto\Product;

use App\Attribute;
use App\Entity\Category;
use App\Http\Resources\Dto\Default\UploadData\UploadDataArrayCaster;
use App\Http\Resources\Dto\Default\UploadData\UploadDataDto;
use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CreateProductDto',
    required: ['name', 'price', 'condition', 'categoryId'],
    properties: [
        new OA\Property(
            property: 'name',
            type: 'string',
            maxLength: 255,
            description: 'Product name'
        ),
        new OA\Property(
            property: 'price',
            type: 'number',
            format: 'float',
            description: 'Product price'
        ),
        new OA\Property(
            property: 'condition',
            type: 'string',
            description: 'Product condition',
            enum: ['new', 'used']
        ),
        new OA\Property(
            property: 'discount',
            type: 'number',
            format: 'float',
            minimum: 0,
            maximum: 100,
            description: 'Discount percentage'
        ),
        new OA\Property(
            property: 'quantity',
            type: 'integer',
            description: 'Quantity available'
        ),
        new OA\Property(
            property: 'soldQuantity',
            type: 'integer',
            description: 'Quantity sold'
        ),
        new OA\Property(
            property: 'description',
            type: 'string',
            maxLength: 65535,
            description: 'Product description'
        ),
        new OA\Property(
            property: 'rating',
            type: 'number',
            format: 'float',
            minimum: 0,
            maximum: 5,
            description: 'Product rating'
        ),
        new OA\Property(
            property: 'images',
            type: 'array',
            description: 'Array of images',
            items: new OA\Items(ref: '#/components/schemas/UploadDataDto')
        ),
        new OA\Property(
            property: 'categoryId',
            type: 'integer',
            description: 'Category identifier'
        ),
    ]
)]
class CreateProductDto extends ValidatableDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Name cannot be blank.', groups: ['create'])]
        #[Assert\Length(max: 255, maxMessage: 'Name cannot exceed 255 characters.')]
        public readonly ?string $name,

        #[Assert\NotBlank(message: 'Price cannot be blank.', groups: ['create'])]
        #[Assert\Positive(message: 'Price must be a positive number.')]
        public readonly ?float $price,

        #[Assert\NotBlank(message: 'Condition cannot be blank.', groups: ['create'])]
        #[Assert\Choice(choices: ['new', 'used'], message: 'Condition must be either "new" or "used".')]
        public readonly ?string $condition,

        #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'Discount must be between 0% and 100%')]
        public readonly ?float $discount = null,

        #[Assert\Positive(message: 'Quantity must be a positive number.')]
        public readonly ?int $quantity = null,

        #[Assert\Positive(message: 'Sold quantity must be a positive number.')]
        public readonly ?int $soldQuantity = null,

        #[Assert\Length(max: 65535, maxMessage: 'Description cannot exceed 65535 characters.')]
        public readonly ?string $description = null,

        #[Assert\Range(min: 0, max: 5, notInRangeMessage: 'Rating must be between 0 and 5.')]
        public readonly ?float $rating = null,

        #[Assert\Valid]
        /** @var UploadDataDto[] */
        public readonly array $images,

        #[Assert\NotBlank(message: 'Category Id cannot be blank.', groups: ['create'])]
        #[Attribute\AccessCheck(entity: Category::class)]
        public readonly ?int $categoryId
    ) {
    }

    public static function fromRequest(Request $request): static
    {
        return new self(
            name: $request->get('name'),
            price: $request->get('price'),
            condition: $request->get('condition'),
            discount: $request->get('discount'),
            quantity: $request->get('quantity'),
            soldQuantity: $request->get('soldQuantity'),
            description: $request->get('description'),
            rating: $request->get('rating'),
            images: UploadDataArrayCaster::cast($request->request->all('images'), $request->files->all('images')),
            categoryId: $request->get('categoryId')
        );
    }
}
