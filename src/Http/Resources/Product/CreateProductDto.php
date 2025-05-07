<?php

namespace App\Http\Resources\Product;

use App\Http\Resources\Default\UploadData;
use Symfony\Component\Validator\Constraints as Assert;

class CreateProductDto
{
    public function __construct(

        #[Assert\NotBlank(message: 'Name cannot be blank.')]
        #[Assert\Length(max: 255, maxMessage: 'Name cannot exceed 255 characters.')]
        public readonly string $name,

        #[Assert\NotBlank(message: 'Price cannot be blank.')]
        #[Assert\Positive(message: 'Price must be a positive number.')]
        public readonly float $price,

        #[Assert\NotBlank(message: 'Condition cannot be blank.')]
        #[Assert\Choice(choices: ['new', 'used'], message: 'Condition must be either "new" or "used".')]
        public readonly string $condition,

        #[Assert\Range(min: 0, max: 100, notInRangeMessage: 'Discount must be between 0% and 100%')]
        public readonly ?float $discount = null,

        #[Assert\Positive(message: 'Quantity must be a positive number.')]
        public readonly int $quantity,

        #[Assert\Positive(message: 'Sold quantity must be a positive number.')]
        public readonly int $soldQuantity,

        #[Assert\Length(max: 65535, maxMessage: 'Description cannot exceed 65535 characters.')]
        public readonly ?string $description = null,

        #[Assert\Range(min: 0, max: 5, notInRangeMessage: 'Rating must be between 0 and 5.')]
        public readonly ?float $rating = null,

        #[Assert\All([
            new Assert\Type(type: UploadData::class, message: 'Each file must be an instance of UploadData.')
        ])]
        public array $images = [],
    ) {
    }
}