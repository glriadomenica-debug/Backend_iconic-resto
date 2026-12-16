<?php

namespace Tests\Unit;

use App\Models\Products;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProductsTest extends TestCase
{
    public function test_image_is_serialized_as_a_public_url(): void
    {
        config(['app.url' => 'https://api.example.test']);
        URL::forceRootUrl('https://api.example.test');
        URL::forceScheme('https');

        $product = new Products([
            'image' => 'products/pizza.jpg',
        ]);

        $this->assertSame(
            'https://api.example.test/storage/products/pizza.jpg',
            $product->toArray()['image']
        );
    }

    public function test_external_image_url_is_not_rewritten_as_a_storage_url(): void
    {
        $imageUrl = 'https://images.example.test/pizza.jpg?size=large';
        $product = new Products([
            'image' => $imageUrl,
        ]);

        $this->assertSame($imageUrl, $product->toArray()['image']);
    }

    public function test_local_image_url_uses_https_in_production(): void
    {
        config([
            'app.env' => 'production',
            'app.url' => 'http://api.example.test',
        ]);
        URL::forceRootUrl('http://api.example.test');
        URL::forceScheme('http');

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
        $product = new Products;

        $this->assertNull($product->image);
    }
}
