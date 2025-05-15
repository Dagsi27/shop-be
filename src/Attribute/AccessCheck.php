<?php

namespace App\Attribute;

use App\Http\Resources\Validator\AccessCheckValidator;
use Attribute;
use Symfony\Component\Validator\Constraint;

#[Attribute(Attribute::TARGET_PROPERTY)]
class AccessCheck extends Constraint
{
    public string $messageNotFound = 'Entity not found.';
    public string $messageAccessDenied = 'Access denied to this entity.';
    public string $entity;

    public function __construct(
        string $entity,
        string $messageNotFound = null,
        string $messageAccessDenied = null,
        array $groups = null,
        $payload = null
    ) {
        parent::__construct(groups: $groups, payload: $payload);
        $this->entity = $entity;

        if ($messageNotFound !== null) {
            $this->messageNotFound = $messageNotFound;
        }
        if ($messageAccessDenied !== null) {
            $this->messageAccessDenied = $messageAccessDenied;
        }
    }

    public function validatedBy(): string
    {
        return AccessCheckValidator::class;
    }
}