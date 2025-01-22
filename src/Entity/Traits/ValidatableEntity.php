<?php

namespace App\Entity\Traits;

use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpFoundation\Response;

trait ValidatableEntity
{
    public function validate(ValidatorInterface $validator): void
    {
        $errors = $validator->validate($this);
        if (count($errors) > 0) {
            throw new HttpException(Response::HTTP_BAD_REQUEST, (string) $errors);
        }
    }
}