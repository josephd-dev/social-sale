<?php

namespace Tests\Feature\Actions;

use ArrayIterator;
use App\Models\Tag;
use Tests\TestCase;
use App\Models\Product;
use App\Clients\Shopify;
use App\Actions\SyncProducts;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SyncProductsTest extends TestCase
{
    use RefreshDatabase;

    public function setup(): void
    {
        $this->markTestSkipped();
    }

    public function testSyncProducts(): void
    {
        $this->partialMock(Shopify::class, function ($mock) {
            $mock->shouldReceive('getProductMetafields')
                ->andReturn([['value' => 'Short description 1']]);
            $mock->shouldReceive('getAllProducts')
                ->once()
                ->andReturn(new ArrayIterator([
                    [
                        'id' => 111,
                        'title' => 'Product 1',
                        'handle' => 'product-handle-1',
                        'tags' => 'tag1, tag2, tag3, trigger-dagger',
                        'images' => [
                            ['src' => 'image-url'],
                        ],
                        'variants' => [
                            [
                                'id' => 111,
                                'title' => 'Product 1',
                                'sku' => 'sku1',
                            ],
                        ],
                    ],
                    [
                        'id' => 222,
                        'title' => 'Product 2',
                        'handle' => 'product-handle-2',
                        'tags' => 'tag2, tag3, tag4, tag2',
                        'images' => [
                            ['src' => 'image-url'],
                        ],
                        'variants' => [
                            [
                                'id' => 222,
                                'title' => 'Product 2',
                                'sku' => 'sku2',
                            ],
                        ],
                    ],
                    [
                        'id' => 333,
                        'title' => 'Product 3',
                        'handle' => 'product-handle-3',
                        'tags' => 'tag3, tag4, tag5',
                        'images' => [
                            ['src' => 'image-url'],
                        ],
                        'variants' => [],
                    ],
                ]));
        });

        /** @var SyncProducts */
        $action = \app(SyncProducts::class);

        $action->execute();

        $this->assertDatabaseHas('products', [
            'shopify_id' => 111,
            'name' => 'Product 1',
            'handle' => 'product-handle-1',
            'image_url' => 'image-url',
            'short_description' => 'Short description 1',
        ]);
        $this->assertDatabaseHas('tags', [
            'name' => 'dagger',
        ]);
        $this->assertEquals(1, Tag::count());
        $this->assertEquals(2, Product::count());
    }

    public function testSyncProductWithoutImagesOrShortDescription(): void
    {
        $this->partialMock(Shopify::class, function ($mock) {
            $mock->shouldReceive('getProductMetafields')
                ->andReturn([]);
            $mock->shouldReceive('getAllProducts')
                ->once()
                ->andReturn(new ArrayIterator([
                    [
                        'id' => 111,
                        'title' => 'Product 1',
                        'handle' => 'product-handle-1',
                        'tags' => 'tag1, tag2, tag3, trigger-dagger',
                        'images' => [],
                        'variants' => [
                            [
                                'id' => 111,
                                'title' => 'Product 1',
                                'sku' => 'sku1',
                            ],
                        ],
                    ],
                ]));
        });
        /** @var SyncProducts */
        $action = \app(SyncProducts::class);

        $action->execute();

        $this->assertDatabaseHas('products', [
            'shopify_id' => 111,
            'name' => 'Product 1',
            'handle' => 'product-handle-1',
            'image_url' => null,
            'short_description' => null,
        ]);
        $this->assertDatabaseHas('tags', [
            'name' => 'dagger',
        ]);
        $this->assertEquals(1, Tag::count());
        $this->assertEquals(1, Product::count());
    }
}
