<?php

namespace App\Actions;

use App\Models\Tag;
use App\Models\Product;
use App\Clients\Shopify;
use App\Models\ReleasedTrigger;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class AssignTriggerNumber
{
    private const MIN_TRIGGER = 'A100';

    private const MAX_TRIGGER = 'Z999';

    public function __construct(
        private Shopify $shopifyClient,
        private ReleasedTrigger $releasedTriggerModel
    ) {}

    /**
     * Assigns a unique trigger number to a product.
     */
    public function execute(Product $product): string
    {
        $existingTrigger = $this->getExistingTrigger($product);
        if ($existingTrigger) {
            return $existingTrigger;
        }

        $triggerNumber = $this->getNextTriggerNumber();

        $product->tags()->create(['name' => $triggerNumber]);
        $this->shopifyClient->addTagToProduct($product->shopify_id, 'trigger-'.$triggerNumber);

        return $triggerNumber;
    }

    private function getExistingTrigger(Product $product): ?string
    {
        return $product->tags()
            ->whereRaw("name REGEXP '^[A-Z][0-9]{3}$'")
            ->value('name');
    }

    private function getNextTriggerNumber(): string
    {
        $releasedTrigger = $this->releasedTriggerModel->orderBy('name', 'asc')->first();
        if ($releasedTrigger) {
            $triggerName = $releasedTrigger->name;
            $releasedTrigger->delete();

            return $triggerName;
        }

        return $this->generateNewTriggerNumber();
    }

    private function generateNewTriggerNumber(): string
    {
        $assignedTriggers = Tag::whereRaw("name REGEXP '^[A-Z][0-9]{3}$'")
            ->pluck('name')
            ->flip();

        $startLetter = self::MIN_TRIGGER[0]; // 'A'
        $startNumber = (int) substr(self::MIN_TRIGGER, 1); // 100
        $endLetter = self::MAX_TRIGGER[0]; // 'Z'
        $endNumber = (int) substr(self::MAX_TRIGGER, 1); // 999

        for ($letter = $startLetter; $letter <= $endLetter; $letter++) {
            for ($number = $startNumber; $number <= $endNumber; $number++) {
                $trigger = $letter.$number;
                if (! isset($assignedTriggers[$trigger])) {
                    return $trigger;
                }
            }
        }

        throw new ModelNotFoundException('No available trigger numbers.');
    }
}
