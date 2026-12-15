<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Collection;

class ProductImport implements ToCollection, WithHeadingRow, WithChunkReading
{
    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $product = Product::where('sku', $row['sku'])->first();

                if (!$product) {
                    $product = Product::whereNull('sku')
                        ->whereRaw('LOWER(TRIM(name)) = ?', [
                            mb_strtolower(trim($row['name']))
                        ])
                        ->first();
                }

                if ($product) {
                    $product->update([
                        'sku' => $row['sku'],
                        'name' => $row['name'],
                        'category_id' => $row['category_id'],
                        'unit_id' => $row['unit_id'],
                    ]);
                } else {
                    $product = Product::create([
                        'sku' => $row['sku'],
                        'name' => $row['name'],
                        'category_id' => $row['category_id'],
                        'unit_id' => $row['unit_id'],
                    ]);
                }

                $prices = [
                    1 => $row['purchase_price'],
                    2 => $row['wholesale_price'],
                    3 => $row['retail_price'],
                ];

                foreach ($prices as $priceId => $price) {
                    $price = (int) $price;

                    $basePrice = (int) round($price / 1.1);
                    $taxAmount = $price - $basePrice;

                    ProductPrice::updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'price_id' => $priceId,
                        ],
                        [
                            'price' => $price,
                            'base_price' => $basePrice,
                            'tax_amount' => $taxAmount,
                        ]
                    );
                }
            }
        });
    }

    public function chunkSize(): int
    {
        return 200;
    }
}
