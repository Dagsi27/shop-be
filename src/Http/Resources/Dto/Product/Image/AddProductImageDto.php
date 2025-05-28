<?php

namespace App\Http\Resources\Dto\Product\Image;

use App\Http\Resources\Dto\Default\UploadData\UploadDataArrayCaster;
use App\Http\Resources\Dto\Default\UploadData\UploadDataDto;
use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AddProductImageDto',
    required: ['images'],
    properties: [
        new OA\Property(
            property: 'images',
            type: 'array',
            description: 'Array of images',
            items: new OA\Items(ref: '#/components/schemas/UploadDataDto')
        ),
    ]
)]
class AddProductImageDto extends ValidatableDto
{
    public function __construct(
        #[Assert\Valid]
        /** @var UploadDataDto[] */
        public readonly array $images,
    ) {
    }

    public static function fromRequest(Request $request): static
    {
        return new self(
            images: UploadDataArrayCaster::cast($request->request->all('images'), $request->files->all('images')),
        );
    }
}