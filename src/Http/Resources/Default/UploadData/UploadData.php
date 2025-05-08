<?php

namespace App\Http\Resources\Default\UploadData;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

class UploadData
{
    #[Assert\NotBlank]
    public ?string $originalName = null;

    #[Assert\NotNull(message: 'The file cannot be empty.')]
    #[Assert\File(
        maxSize: '5M',
        mimeTypes: ['image/jpeg', 'image/png', 'image/gif'],
        mimeTypesMessage: 'Please send the correct image (JPEG, PNG, GIF).'
    )]
    public ?UploadedFile $file = null;
}
