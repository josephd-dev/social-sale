<?php

namespace Tests\Feature\Actions;

use Mockery;
use App\Models\Tag;
use Tests\TestCase;
use App\Models\Product;
use App\Clients\Shopify;
use App\Models\ReleasedTrigger;
use App\Actions\AssignTriggerNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AssignTriggerNumberTest extends TestCase
{
    use RefreshDatabase;

    private AssignTriggerNumber $action;

    private $shopifyMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shopifyMock = Mockery::mock(Shopify::class);
        $this->action = new AssignTriggerNumber(
            $this->shopifyMock,
            new ReleasedTrigger
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_returns_existing_trigger_if_product_already_has_one(): void
    {
        $product = Product::factory()->create();
        $existingTrigger = 'A123';
        Tag::create([
            'name' => $existingTrigger,
            'product_id' => $product->id,
            'is_system_tag' => true,
        ]);

        $trigger = $this->action->execute($product);

        $this->assertEquals($existingTrigger, $trigger);
        $this->assertEquals(1, Tag::where('name', $existingTrigger)->count(), 'No new tags should have been created');
    }

    public function test_uses_released_trigger_if_available(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);
        $releasedTrigger = 'B234';
        ReleasedTrigger::create(['name' => $releasedTrigger]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once()
            ->with($product->shopify_id, 'trigger-'.$releasedTrigger);

        $trigger = $this->action->execute($product);

        $this->assertEquals($releasedTrigger, $trigger);
        $this->assertDatabaseHas('tags', [
            'name' => $releasedTrigger,
            'product_id' => $product->id,
            'is_system_tag' => true,
        ]);
        $this->assertDatabaseMissing('released_triggers', [
            'name' => $releasedTrigger,
        ]);
    }

    public function test_generates_new_trigger_when_no_released_triggers_available(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once()
            ->with($product->shopify_id, Mockery::pattern('/trigger-[A-Z][0-9]{3}/'));

        $trigger = $this->action->execute($product);

        $this->assertMatchesRegularExpression('/^[A-Z][0-9]{3}$/', $trigger);
        $this->assertDatabaseHas('tags', [
            'name' => $trigger,
            'product_id' => $product->id,
            'is_system_tag' => true,
        ]);
    }

    public function test_skips_already_assigned_triggers_when_generating_new_one(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        Tag::create(['name' => 'A100', 'product_id' => Product::factory()->create()->id, 'is_system_tag' => true]);
        Tag::create(['name' => 'A101', 'product_id' => Product::factory()->create()->id, 'is_system_tag' => true]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product);

        $this->assertMatchesRegularExpression('/^[A-Z][0-9]{3}$/', $trigger);
        $this->assertNotEquals('A100', $trigger);
        $this->assertNotEquals('A101', $trigger);
        $this->assertDatabaseHas('tags', [
            'name' => $trigger,
            'product_id' => $product->id,
            'is_system_tag' => true,
        ]);
    }

    public function test_generates_trigger_within_valid_range(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product);

        $letter = $trigger[0];
        $number = (int) substr($trigger, 1);

        $this->assertGreaterThanOrEqual('A', $letter);
        $this->assertLessThanOrEqual('Z', $letter);
        $this->assertGreaterThanOrEqual(100, $number);
        $this->assertLessThanOrEqual(999, $number);
    }

    public function test_generated_trigger_matches_required_format(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product);

        $this->assertMatchesRegularExpression('/^[A-Z][0-9]{3}$/', $trigger);

        $this->assertDatabaseHas('tags', [
            'name' => $trigger,
            'product_id' => $product->id,
            'is_system_tag' => true,
        ]);
    }
}
