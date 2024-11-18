<?php

namespace App\Factory;

use App\Entity\Product;
use App\Factory\Faker\ProductNameProvider;
use Faker\Factory as FakerFactory;
use Zenstruck\Foundry\ModelFactory;
use Zenstruck\Foundry\Proxy;

/**
 * @extends ModelFactory<Product>
 */
final class ProductFactory extends ModelFactory
{
    protected function initialize(): self
    {
        $faker = FakerFactory::create();
        $faker->addProvider(new ProductNameProvider());

        return $this
            ->afterInstantiate(function(Product $product) use ($faker): void {
                $product->setName($faker->productName());
            });
    }

    protected function getDefaults(): array
    {
        return [
            'price' => self::faker()->randomFloat(2, 10, 100)
        ];
    }

    protected static function getClass(): string
    {
        return Product::class;
    }
}
