<?php
namespace App\Http\Resources;

use Spatie\DataTransferObject\DataTransferObject;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

abstract class ValidatableDto extends DataTransferObject
{
    public static function fromRequestAndValidate(
        Request $request,
        ValidatorInterface $validator,
    ): static {
        $dto = static::fromRequest($request);

        $groups = static::getValidationGroupsFromRequest($request);

        $errors = $validator->validate($dto, null, $groups);

        if (count($errors) > 0) {
            throw new ValidationFailedException($dto, $errors);
        }

        return $dto;
    }

    abstract public static function fromRequest(Request $request): static;

    private static function getValidationGroupsFromRequest(Request $request): array
    {
        return match ($request->getMethod()) {
            Request::METHOD_POST => ['Default', 'create'],
            Request::METHOD_PUT, Request::METHOD_PATCH => ['Default', 'update'],
            default => ['Default'],
        };
    }
}