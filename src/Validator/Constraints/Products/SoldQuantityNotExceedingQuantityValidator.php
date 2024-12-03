<?php

namespace App\Validator\Constraints\Products;


use App\Entity\Product;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class SoldQuantityNotExceedingQuantityValidator extends ConstraintValidator
{
    public function validate($value, Constraint $constraint)
    {
        $product = $this->context->getObject();

        if ($product instanceof Product) {
            if ($product->getSoldQuantity() > $product->getQuantity()) {
                $this->context->buildViolation($constraint->message)
                    ->addViolation();
            }
        }
    }
}