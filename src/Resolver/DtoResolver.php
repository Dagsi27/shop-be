<?php

namespace App\Resolver;

use App\Http\Resources\ValidatableDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class DtoResolver implements ValueResolverInterface
{
    public function __construct(private ValidatorInterface $validator, private SerializerInterface $serializer) {}

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $type = $argument->getType();

        if (!is_subclass_of($type, ValidatableDto::class)) {
            return [];
        }

        $type::injectServices($this->serializer, $this->validator);

        if (str_starts_with($request->headers->get('Content-Type', ''), 'application/json')) {
            yield $type::fromJsonAndValidate($request->getContent(), $type);
        } else {
            yield $type::fromRequestAndValidate($request);
        }
    }
}