<?php
namespace App\Http\Resources;

use App\Service\Validator\AccessValidator;
use Spatie\DataTransferObject\DataTransferObject;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

abstract class ValidatableDto extends DataTransferObject
{
    public static function fromRequestAndValidate(
        Request $request,
        ValidatorInterface $validator,
    ): static {
        $dto = static::fromRequest($request);

        $errors = $validator->validate($dto);

        if (count($errors) > 0) {
            throw new ValidationFailedException($dto, $errors);
        }

        return $dto;
    }

    abstract public static function fromRequest(Request $request): static;
}