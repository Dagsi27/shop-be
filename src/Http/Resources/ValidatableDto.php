<?php
namespace App\Http\Resources;

use Spatie\DataTransferObject\DataTransferObject;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

abstract class ValidatableDto extends DataTransferObject
{
    protected static ?SerializerInterface $serializer = null;
    protected static ?ValidatorInterface $validator = null;

    public static function injectServices(
        SerializerInterface $serializer,
        ValidatorInterface $validator
    ): void {
        static::$serializer = $serializer;
        static::$validator = $validator;
    }

    public static function fromRequestAndValidate(Request $request): static
    {
        if (!static::$validator) {
            throw new \LogicException('Validator not injected in ValidatableDto.');
        }

        $dto = static::fromRequest($request);

        $errors = static::$validator->validate($dto);

        if (count($errors) > 0) {
            throw new ValidationFailedException($dto, $errors);
        }

        return $dto;
    }

    public static function fromJsonAndValidate(string $json, string $type): static
    {
        if (!static::$serializer || !static::$validator) {
            throw new \LogicException('Serializer or Validator not injected in ValidatableDto.');
        }

        /** @var static $dto */
        $dto = static::$serializer->deserialize($json, $type, 'json');

        $errors = static::$validator->validate($dto);

        if (count($errors) > 0) {
            throw new ValidationFailedException($dto, $errors);
        }

        return $dto;
    }

    abstract public static function fromRequest(Request $request): static;
}