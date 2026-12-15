<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductSkuValidationImport implements ToCollection, WithHeadingRow
{
    protected array $duplicates = [];

    public function collection(Collection $rows)
    {
        $seen = [];

        foreach ($rows as $index => $row) {
            $sku = trim((string) $row['sku']);
            $normalizedSku = mb_strtoupper($sku);

            if (isset($seen[$normalizedSku])) {
                $this->duplicates[] = [
                    'sku' => $sku,
                    'row' => $index + 2,
                ];
            } else {
                $seen[$normalizedSku] = true;
            }
        }
    }

    public function getDuplicates(): array
    {
        return $this->duplicates;
    }
}
