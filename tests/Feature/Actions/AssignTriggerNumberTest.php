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
        $existingTrigger = 'A001';
        Tag::create([
            'name' => $existingTrigger,
            'product_id' => $product->id,
            'is_system_tag' => true,
        ]);

        $trigger = $this->action->execute($product, 'TEST-001');

        $this->assertEquals($existingTrigger, $trigger);
        $this->assertEquals(1, Tag::where('name', $existingTrigger)->count(), 'No new tags should have been created');
    }

    public function test_uses_released_trigger_if_available(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);
        $releasedTrigger = 'B001';
        ReleasedTrigger::create(['name' => $releasedTrigger]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once()
            ->with($product->shopify_id, 'trigger-' . $releasedTrigger);

        $trigger = $this->action->execute($product, 'TEST-001');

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

        $trigger = $this->action->execute($product, 'TEST-001');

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

        Tag::create(['name' => 'A001', 'product_id' => Product::factory()->create()->id, 'is_system_tag' => true]);
        Tag::create(['name' => 'A002', 'product_id' => Product::factory()->create()->id, 'is_system_tag' => true]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product, 'TEST-001');

        $this->assertMatchesRegularExpression('/^[A-Z][0-9]{3}$/', $trigger);
        $this->assertNotEquals('A001', $trigger);
        $this->assertNotEquals('A002', $trigger);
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

        $trigger = $this->action->execute($product, 'TEST-001');

        $letter = $trigger[0];
        $number = (int) substr($trigger, 1);

        $this->assertGreaterThanOrEqual('A', $letter);
        $this->assertLessThanOrEqual('Z', $letter);
        $this->assertGreaterThanOrEqual(1, $number);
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

        $trigger = $this->action->execute($product, 'TEST-001');

        $this->assertMatchesRegularExpression('/^[A-Z][0-9]{3}$/', $trigger);

        $this->assertDatabaseHas('tags', [
            'name' => $trigger,
            'product_id' => $product->id,
            'is_system_tag' => true,
        ]);
    }

    public function test_generates_trigger_based_on_p2_sku_prefix(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product, 'P2-TEST-001');

        // Should start with N for P2 prefix
        $this->assertStringStartsWith('N', $trigger);
        $this->assertMatchesRegularExpression('/^[N][0-9]{3}$/', $trigger);
    }

    public function test_generates_trigger_based_on_p4_sku_prefix(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product, 'P4-TEST-001');

        // Should start with R for P4 prefix
        $this->assertStringStartsWith('R', $trigger);
        $this->assertMatchesRegularExpression('/^[R][0-9]{3}$/', $trigger);
    }

    public function test_generates_trigger_based_on_p5_sku_prefix(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product, 'P5-TEST-001');

        // Should start with E for P5 prefix
        $this->assertStringStartsWith('E', $trigger);
        $this->assertMatchesRegularExpression('/^[E][0-9]{3}$/', $trigger);
    }

    public function test_generates_trigger_based_on_p7_sku_prefix(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product, 'P7-TEST-001');

        // Should start with H for P7 prefix
        $this->assertStringStartsWith('H', $trigger);
        $this->assertMatchesRegularExpression('/^[H][0-9]{3}$/', $trigger);
    }

    public function test_generates_trigger_based_on_p9_sku_prefix(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product, 'P9-TEST-001');

        // Should start with B for P9 prefix
        $this->assertStringStartsWith('B', $trigger);
        $this->assertMatchesRegularExpression('/^[B][0-9]{3}$/', $trigger);
    }

    public function test_generates_trigger_with_default_sequence_for_unknown_sku_prefix(): void
    {
        $product = Product::factory()->create([
            'shopify_id' => 12345,
        ]);

        $this->shopifyMock
            ->shouldReceive('addTagToProduct')
            ->once();

        $trigger = $this->action->execute($product, 'XY-TEST-001');

        // Should start with A for unknown prefix
        $this->assertStringStartsWith('A', $trigger);
        $this->assertMatchesRegularExpression('/^[A][0-9]{3}$/', $trigger);
    }
}
