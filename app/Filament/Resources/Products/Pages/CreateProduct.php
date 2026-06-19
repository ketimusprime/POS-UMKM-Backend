<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\StockMovement;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        $product = $this->record;

        if ($product->stock > 0) {
            StockMovement::create([
                'product_id' => $product->id,
                'reference_type' => 'initial_stock',
                'reference_id' => null,
                'type' => 'IN',
                'qty' => $product->stock,
                'before_stock' => 0,
                'after_stock' => $product->stock,
                'notes' => 'Initial stock on product creation',
                'user_id' => auth()->id(),
            ]);
        }
    }
}
