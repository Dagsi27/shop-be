<?php

namespace App\Resolver;

use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class DtoResolver implements ValueResolverInterface
{
    public function __construct(private ValidatorInterface $validator) {}

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $type = $argument->getType();

        if (!is_subclass_of($type, ValidatableDto::class)) {
            return [];
        }

        /** @var class-string<ValidatableDto> $type */
        yield $type::fromRequestAndValidate($request, $this->validator);
    }
}