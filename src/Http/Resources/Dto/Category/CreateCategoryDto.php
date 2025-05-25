<?php

namespace App\Http\Resources\Dto\Category;

use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;

class CreateCategoryDto extends ValidatableDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Name cannot be blank.', groups: ['create'])]
        #[Assert\Length(max: 255, maxMessage: 'Name cannot exceed 255 characters.')]
        public readonly ?string $name
    ) {
    }

    public static function fromRequest(Request $request): static
    {
        return new self(
            name: $request->get('name')
        );
    }
}
