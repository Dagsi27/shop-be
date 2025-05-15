<?php

namespace App\Http\Resources\Default\UploadData;

use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

readonly class UploadDataDto
{
    public function __construct(

        #[Assert\NotBlank(message: 'Image name cannot be blank.')]
        #[Assert\Regex(
            pattern: '/^[a-zA-Z0-9_-]+$/',
            message: 'File name can only contain letters, numbers, dashes, and underscores.'
        )]
        public string $originalName,

        #[Assert\NotNull(message: 'File is required.')]
        #[Assert\NotBlank(message: 'File is required.')]
        #[Assert\File(
            maxSize: '5M',
            mimeTypes: ['image/jpeg', 'image/png'],
            mimeTypesMessage: 'Please upload a valid image (JPEG or PNG).'
        )]
        public UploadedFile $file
    ) {}
}
