<?php

namespace App\Http\Resources\Dto\Category;

use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UpdateCategoryDto',
    properties: [
        new OA\Property(
            property: 'name',
            type: 'string',
            maxLength: 255,
            description: 'Updated name of the category'
        ),
    ]
)]
class UpdateCategoryDto extends ValidatableDto
{
    public function __construct(
        #[Assert\Length(max: 255, maxMessage: 'Name cannot exceed 255 characters.', groups: ['update'])]
        public readonly ?string $name = null
    ) {
    }

    public static function fromRequest(Request $request): static
    {
        return new self(
            name: $request->get('name')
        );
    }
}
