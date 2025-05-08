<?php

namespace App\Http\Resources;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

readonly class MapMultipartPayloadResolver implements ValueResolverInterface
{
    public function __construct(
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
    ) {}

    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        $hasAttribute = $argument->getAttributes(MapMultipartPayload::class, ArgumentMetadata::IS_INSTANCEOF);

        if (!$hasAttribute || !$argument->getType() || !class_exists($argument->getType())) {
            return [];
        }

        $data = array_replace_recursive(
            $request->request->all(),
            $request->files->all()
        );

        $dto = $this->serializer->denormalize(
            $data,
            $argument->getType(),
            null,
            [
                #'allow_extra_attributes' => false,
                'disable_type_enforcement' => true
            ]
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            $messages = [];
            foreach ($errors as $error) {
                $messages[] = $error->getPropertyPath() . ': ' . $error->getMessage();
            }
            throw new BadRequestHttpException(implode(', ', $messages));
        }

        yield $dto;
    }
}