<?php

namespace App\Http\Resources\Validator;

use App\Attribute\AccessCheck;
use App\Entity\Interfaces\OwnedByUserInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
class AccessCheckValidator extends ConstraintValidator
{
    public function __construct(
        private EntityManagerInterface $em,
        private TokenStorageInterface $tokenStorage,
    ) {}

    public function validate($value, Constraint $constraint): void
    {
        $token = $this->tokenStorage->getToken();

        if (!$token instanceof TokenInterface) {
            $this->context->buildViolation('User must be logged in to validate access.')
                ->addViolation();
            return;
        }

        $user = $token->getUser();

        if (!$user instanceof UserInterface) {
            $this->context->buildViolation('User must be logged in to validate access.')
                ->addViolation();
            return;
        }

        if ($value === null) {
            return;
        }

        $entity = $this->em->getRepository($constraint->entity)->find($value);

        if (!$entity) {
            $this->context->buildViolation($constraint->messageNotFound)
                ->addViolation();
            return;
        }

        if (
            $entity instanceof OwnedByUserInterface &&
            $entity->getUser()?->getId() !== $user->getId()
        ) {
            $this->context->buildViolation($constraint->messageAccessDenied)
                ->addViolation();
        }
    }
}
