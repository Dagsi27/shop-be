<?php

namespace App\Factory\Faker;

class ProductNameProvider
{
    protected static $productNames = [
        'Laptop', 'Smartphone', 'Tablet', 'Headphones', 'Smartwatch', 'Camera', 'Printer', 'Monitor', 'Keyboard', 'Mouse'
    ];

    public function productName()
    {
        return self::$productNames[array_rand(self::$productNames)];
    }
}