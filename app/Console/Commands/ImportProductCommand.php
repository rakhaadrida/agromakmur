<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductImport;
use App\Imports\ProductSkuValidationImport;

class ImportProductCommand extends Command
{
    protected $signature = 'product:import {file}';

    protected $description = 'Import products and product prices from Excel';

    public function handle()
    {
        $file = $this->argument('file');

        if (!file_exists($file)) {
            $this->error('File tidak ditemukan!');
            return 1;
        }

        try {
            $validator = new ProductSkuValidationImport();

            Excel::import($validator, $file);

            $duplicates = $validator->getDuplicates();

            if (!empty($duplicates)) {
                $this->error('Ditemukan SKU duplikat:');

                foreach ($duplicates as $duplicate) {
                    $this->line(
                        "SKU: {$duplicate['sku']} - Baris: {$duplicate['row']}"
                    );
                }

                $this->warn('Import dibatalkan.');

                return 1;
            }

            $this->info('Validasi SKU berhasil.');

            Excel::import(new ProductImport(), $file);

            $this->info('Import produk dan harga berhasil!');

            return 0;

        } catch (\Throwable $e) {
            $this->error('Import gagal: ' . $e->getMessage());

            return 1;
        }
    }
}
