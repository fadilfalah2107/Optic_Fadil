<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Frame Rayban Classic',
                'sku' => 'FRM-RB-001',
                'category' => 'Frame',
                'brand' => 'Rayban',
                'buy_price' => 350000,
                'sell_price' => 650000,
                'stock' => 15,
                'stock_min' => 5,
            ],
            [
                'name' => 'Frame Oakley Sport',
                'sku' => 'FRM-OA-001',
                'category' => 'Frame',
                'brand' => 'Oakley',
                'buy_price' => 450000,
                'sell_price' => 850000,
                'stock' => 8,
                'stock_min' => 3,
            ],
            [
                'name' => 'Frame Lokal Titanium',
                'sku' => 'FRM-LK-001',
                'category' => 'Frame',
                'brand' => 'Lokal',
                'buy_price' => 80000,
                'sell_price' => 185000,
                'stock' => 25,
                'stock_min' => 10,
            ],
            [
                'name' => 'Lensa Single Vision Anti Radiasi',
                'sku' => 'LNS-SV-001',
                'category' => 'Lensa',
                'brand' => 'Essilor',
                'buy_price' => 150000,
                'sell_price' => 300000,
                'stock' => 50,
                'stock_min' => 10,
            ],
            [
                'name' => 'Lensa Progresif Varilux',
                'sku' => 'LNS-PR-001',
                'category' => 'Lensa',
                'brand' => 'Essilor',
                'buy_price' => 800000,
                'sell_price' => 1500000,
                'stock' => 10,
                'stock_min' => 3,
            ],
            [
                'name' => 'Lensa Bifocal',
                'sku' => 'LNS-BF-001',
                'category' => 'Lensa',
                'brand' => 'Hoya',
                'buy_price' => 250000,
                'sell_price' => 500000,
                'stock' => 20,
                'stock_min' => 5,
            ],
            [
                'name' => 'Softlens Acuvue 1 Day',
                'sku' => 'SL-ACU-001',
                'category' => 'Softlens',
                'brand' => 'Acuvue',
                'buy_price' => 85000,
                'sell_price' => 145000,
                'stock' => 30,
                'stock_min' => 10,
            ],
            [
                'name' => 'Softlens FreshLook Colors',
                'sku' => 'SL-FL-001',
                'category' => 'Softlens',
                'brand' => 'Alcon',
                'buy_price' => 120000,
                'sell_price' => 200000,
                'stock' => 4,
                'stock_min' => 10,
            ],
            [
                'name' => 'Cairan Pembersih Softlens 60ml',
                'sku' => 'CRN-SP-001',
                'category' => 'Cairan',
                'brand' => 'ReNu',
                'buy_price' => 35000,
                'sell_price' => 65000,
                'stock' => 40,
                'stock_min' => 15,
            ],
            [
                'name' => 'Tali Kacamata Premium',
                'sku' => 'AKS-TL-001',
                'category' => 'Aksesoris',
                'brand' => 'Generic',
                'buy_price' => 15000,
                'sell_price' => 35000,
                'stock' => 3,
                'stock_min' => 10,
            ],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(['sku' => $product['sku']], $product);
        }
    }
}
