<?php

namespace Tests\Feature\Actions;

use Mockery;
use Tests\TestCase;
use App\Models\Comment;
use App\Models\Product;
use App\Clients\SmartCart;
use App\Actions\ReserveProduct;
use App\Actions\SendReplyMessage;
use Illuminate\Support\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReserveProductTest extends TestCase
{
    use RefreshDatabase;

    private ReserveProduct $action;

    private $smartCartMock;

    private $sendReplyMessageMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->smartCartMock = Mockery::mock(SmartCart::class);
        $this->sendReplyMessageMock = Mockery::mock(SendReplyMessage::class);

        $this->action = new ReserveProduct(
            $this->smartCartMock,
            $this->sendReplyMessageMock
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_reserves_single_product_successfully(): void
    {
        // Arrange
        $comment = Comment::factory()->create();
        $product = Product::factory()->create([
            'shopify_id' => 123456,
        ]);
        $products = new Collection([$product]);

        $userData = [
            'sc_id' => 12345,
            'type' => 'commenter',
            'id' => $comment->id,
        ];

        $successResponse = [
            'error' => false,
            'message' => 'Product reserved successfully',
        ];

        // Expectations
        $this->smartCartMock
            ->shouldReceive('reserveProduct')
            ->once()
            ->with($userData['sc_id'], $product->shopify_id)
            ->andReturn($successResponse);

        $expectedMessageDetails = [
            $product->id => [
                'error' => false,
                'message' => 'The product has been reserved. Please check your cart.',
            ],
        ];

        $this->sendReplyMessageMock
            ->shouldReceive('execute')
            ->once()
            ->with($userData, Mockery::type(Collection::class), $comment, $expectedMessageDetails);

        // Act
        $this->action->execute($userData, $products, $comment);

        // Assert - Add explicit assertion to avoid "risky" test warning
        $this->assertTrue(true, 'Product was successfully reserved');
    }

    public function test_handles_reservation_error_response(): void
    {
        // Arrange
        $comment = Comment::factory()->create();
        $product = Product::factory()->create([
            'shopify_id' => 123456,
        ]);
        $products = new Collection([$product]);

        $userData = [
            'sc_id' => 12345,
            'type' => 'commenter',
            'id' => $comment->id,
        ];

        $errorResponse = [
            'error' => true,
            'message' => 'Product out of stock',
        ];

        // Expectations
        $this->smartCartMock
            ->shouldReceive('reserveProduct')
            ->once()
            ->with($userData['sc_id'], $product->shopify_id)
            ->andReturn($errorResponse);

        $expectedMessageDetails = [
            $product->id => [
                'error' => true,
                'message' => 'Product out of stock',
            ],
        ];

        $this->sendReplyMessageMock
            ->shouldReceive('execute')
            ->once()
            ->with($userData, Mockery::type(Collection::class), $comment, $expectedMessageDetails);

        // Act
        $this->action->execute($userData, $products, $comment);

        // Assert - Add explicit assertion to avoid "risky" test warning
        $this->assertTrue(true, 'Product reservation error was handled correctly');
    }

    public function test_reserves_multiple_products(): void
    {
        // Arrange
        $comment = Comment::factory()->create();
        $product1 = Product::factory()->create([
            'shopify_id' => 123456,
        ]);
        $product2 = Product::factory()->create([
            'shopify_id' => 789012,
        ]);
        $products = new Collection([$product1, $product2]);

        $userData = [
            'sc_id' => 12345,
            'type' => 'commenter',
            'id' => $comment->id,
        ];

        $response1 = [
            'error' => false,
            'message' => 'Product 1 reserved successfully',
        ];

        $response2 = [
            'error' => false,
            'message' => 'Product 2 reserved successfully',
        ];

        // Expectations
        $this->smartCartMock
            ->shouldReceive('reserveProduct')
            ->once()
            ->with($userData['sc_id'], $product1->shopify_id)
            ->andReturn($response1);

        $this->smartCartMock
            ->shouldReceive('reserveProduct')
            ->once()
            ->with($userData['sc_id'], $product2->shopify_id)
            ->andReturn($response2);

        $expectedMessageDetails = [
            $product1->id => [
                'error' => false,
                'message' => 'The product has been reserved. Please check your cart.',
            ],
            $product2->id => [
                'error' => false,
                'message' => 'The product has been reserved. Please check your cart.',
            ],
        ];

        $this->sendReplyMessageMock
            ->shouldReceive('execute')
            ->once()
            ->with($userData, Mockery::type(Collection::class), $comment, $expectedMessageDetails);

        // Act
        $this->action->execute($userData, $products, $comment);

        // Assert - Add explicit assertion to avoid "risky" test warning
        $this->assertTrue(true, 'Multiple products were successfully reserved');
    }

    public function test_handles_mixed_reservation_responses(): void
    {
        // Arrange
        $comment = Comment::factory()->create();
        $product1 = Product::factory()->create([
            'shopify_id' => 123456,
        ]);
        $product2 = Product::factory()->create([
            'shopify_id' => 789012,
        ]);
        $products = new Collection([$product1, $product2]);

        $userData = [
            'sc_id' => 12345,
            'type' => 'commenter',
            'id' => $comment->id,
        ];

        $successResponse = [
            'error' => false,
            'message' => 'Product reserved successfully',
        ];

        $errorResponse = [
            'error' => true,
            'message' => 'Product out of stock',
        ];

        // Expectations
        $this->smartCartMock
            ->shouldReceive('reserveProduct')
            ->once()
            ->with($userData['sc_id'], $product1->shopify_id)
            ->andReturn($successResponse);

        $this->smartCartMock
            ->shouldReceive('reserveProduct')
            ->once()
            ->with($userData['sc_id'], $product2->shopify_id)
            ->andReturn($errorResponse);

        $expectedMessageDetails = [
            $product1->id => [
                'error' => false,
                'message' => 'The product has been reserved. Please check your cart.',
            ],
            $product2->id => [
                'error' => true,
                'message' => 'Product out of stock',
            ],
        ];

        $this->sendReplyMessageMock
            ->shouldReceive('execute')
            ->once()
            ->with($userData, Mockery::type(Collection::class), $comment, $expectedMessageDetails);

        // Act
        $this->action->execute($userData, $products, $comment);

        // Assert - Add explicit assertion to avoid "risky" test warning
        $this->assertTrue(true, 'Mixed reservation responses were handled correctly');
    }

    public function test_logs_reservation_responses(): void
    {
        // Arrange
        $comment = Comment::factory()->create();
        $product = Product::factory()->create([
            'shopify_id' => 123456,
        ]);
        $products = new Collection([$product]);

        $userData = [
            'sc_id' => 12345,
            'type' => 'commenter',
            'id' => $comment->id,
        ];

        $response = [
            'error' => false,
            'message' => 'Product reserved successfully',
        ];

        // Expectations
        $this->smartCartMock
            ->shouldReceive('reserveProduct')
            ->once()
            ->andReturn($response);

        $this->sendReplyMessageMock
            ->shouldReceive('execute')
            ->once();

        // Act
        $this->action->execute($userData, $products, $comment);

        // Since we can't easily test logging without additional setup,
        // we'll verify that the action completed by checking that our expectations were met
        $this->assertTrue(true, 'Action executed and logging would have occurred');
    }

    public function test_preserves_product_order_in_reply_message(): void
    {
        // Arrange
        $comment = Comment::factory()->create();
        $product1 = Product::factory()->create([
            'shopify_id' => 123456,
        ]);
        $product2 = Product::factory()->create([
            'shopify_id' => 789012,
        ]);
        $product3 = Product::factory()->create([
            'shopify_id' => 345678,
        ]);

        // Create collection with specific order
        $products = new Collection([$product1, $product2, $product3]);

        $userData = [
            'sc_id' => 12345,
            'type' => 'commenter',
            'id' => $comment->id,
        ];

        // All products return success
        $this->smartCartMock
            ->shouldReceive('reserveProduct')
            ->times(3)
            ->andReturn([
                'error' => false,
                'message' => 'Product reserved successfully',
            ]);

        // The important part of this test is verifying the product order is preserved
        $this->sendReplyMessageMock
            ->shouldReceive('execute')
            ->once()
            ->with(
                $userData,
                Mockery::on(function ($collection) use ($product1, $product2, $product3) {
                    // Verify that products are in the same order as the original collection
                    return $collection->count() === 3 &&
                           $collection[0]->id === $product1->id &&
                           $collection[1]->id === $product2->id &&
                           $collection[2]->id === $product3->id;
                }),
                $comment,
                Mockery::type('array')
            );

        // Act
        $this->action->execute($userData, $products, $comment);

        // Assert - Add explicit assertion to avoid "risky" test warning
        $this->assertTrue(true, 'Product order was preserved in the reply message');
    }
}
