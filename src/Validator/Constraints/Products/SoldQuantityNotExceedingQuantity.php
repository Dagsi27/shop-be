<?php

namespace App\Validator\Constraints\Products;


use Symfony\Component\Validator\Constraint;

#[\Attribute]
class SoldQuantityNotExceedingQuantity extends Constraint
{
    public $message = 'The sold quantity cannot exceed the available quantity.';
}