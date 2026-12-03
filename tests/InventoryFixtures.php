<?php

namespace Tests;

use App\Models\Location;
use App\Models\Product;
use App\Models\StockLevel;

trait InventoryFixtures
{
    protected function stock(int $onHand, string $sku = 'SKU-1', string $code = 'CAI'): StockLevel
    {
        $product = Product::query()->firstOrCreate(['sku' => $sku], ['name' => 'Item '.$sku]);
        $location = Location::query()->firstOrCreate(['code' => $code], ['name' => 'Location '.$code]);

        return StockLevel::query()->create([
            'product_id' => $product->id,
            'location_id' => $location->id,
            'on_hand' => $onHand,
            'reserved' => 0,
        ]);
    }
}
