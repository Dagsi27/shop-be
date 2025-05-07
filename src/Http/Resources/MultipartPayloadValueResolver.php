<?php

namespace App\Http\Resources;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ArgumentResolver\RequestPayloadValueResolver;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AutoconfigureTag(name: 'controller.argument_value_resolver')]
class MultipartPayloadValueResolver implements ValueResolverInterface
{
    private RequestPayloadValueResolver $innerResolver;

    public function __construct(
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        TranslatorInterface $translator = null
    ) {
        $this->innerResolver = new RequestPayloadValueResolver($serializer, $validator, $translator);
    }

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $attributes = $argument->getAttributes(MapMultipartPayload::class);
        if (empty($attributes)) {
            return [];
        }
        $mapped = iterator_to_array($this->innerResolver->resolve($request, $argument));

        $dto = $mapped[0] ?? null;
        dd($dto);
        if ($dto && is_object($dto)) {
            foreach ($request->files->all() as $key => $value) {
                if (property_exists($dto, $key)) {
                    $dto->{$key} = $value;
                }
            }
        }

        return [$dto];
    }
}
