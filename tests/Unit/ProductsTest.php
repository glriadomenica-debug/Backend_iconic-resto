<?php

namespace Tests\Unit;

use App\Models\Products;
use Tests\TestCase;

class ProductsTest extends TestCase
{
    public function test_image_is_serialized_as_a_public_url(): void
    {
        config(['app.url' => 'https://api.example.test']);

        $product = new Products([
            'image' => 'products/pizza.jpg',
        ]);

        $this->assertSame(
            'https://api.example.test/storage/products/pizza.jpg',
            $product->toArray()['image']
        );
    }

    public function test_missing_image_remains_null(): void
    {
        $product = new Products();

        $this->assertNull($product->toArray()['image']);
    }
}
