<?php

namespace App\Attribute;

class ValidateEntityAcess
{
    public function __construct(
        public string $entityClass,
        public ?string $messageNotFound = 'Entity not found.',
        public ?string $messageAccessDenied = 'Access denied to this resource.'
    ) {}
}