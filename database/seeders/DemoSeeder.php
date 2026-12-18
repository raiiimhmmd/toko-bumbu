<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $kat = [];
        foreach (['Rempah Bubuk', 'Rempah Utuh', 'Bumbu Dapur', 'Bumbu Instan'] as $nama) {
            $kat[$nama] = Category::firstOrCreate(['name' => $nama])->id;
        }

        // kode, nama, kategori, satuan, harga beli, harga jual, stok, stok minimum
        $barang = [
            ['BB001', 'Kunyit Bubuk', 'Rempah Bubuk', 'kg', 40000, 55000, 12.5, 3],
            ['BB002', 'Ketumbar Bubuk', 'Rempah Bubuk', 'kg', 45000, 60000, 8, 3],
            ['BB003', 'Jahe Bubuk', 'Rempah Bubuk', 'kg', 60000, 80000, 2, 3],
            ['BB004', 'Lada Putih Bubuk', 'Rempah Bubuk', 'kg', 120000, 150000, 5.25, 2],
            ['BB005', 'Merica Hitam Butir', 'Rempah Utuh', 'kg', 110000, 140000, 6, 2],
            ['BB006', 'Cengkeh', 'Rempah Utuh', 'kg', 130000, 165000, 3.5, 1],
            ['BB007', 'Kayu Manis Batang', 'Rempah Utuh', 'kg', 70000, 95000, 4, 1.5],
            ['BB008', 'Pala Utuh', 'Rempah Utuh', 'kg', 150000, 190000, 1.2, 1],
            ['BB009', 'Kemiri', 'Bumbu Dapur', 'kg', 35000, 48000, 9, 3],
            ['BB010', 'Laos Bubuk', 'Bumbu Dapur', 'kg', 50000, 68000, 0, 2],
            ['BB011', 'Terasi Udang', 'Bumbu Dapur', 'pcs', 4000, 6000, 40, 10],
            ['BB012', 'Kaldu Ayam Sachet', 'Bumbu Instan', 'sachet', 800, 1200, 150, 50],
            ['BB013', 'Bumbu Racik Soto', 'Bumbu Instan', 'sachet', 1800, 2500, 60, 20],
            ['BB014', 'Bumbu Racik Rendang', 'Bumbu Instan', 'sachet', 2600, 3500, 18, 20],
            ['BB015', 'Lada Bubuk Sachet', 'Bumbu Instan', 'sachet', 900, 1500, 90, 30],
        ];

        foreach ($barang as [$kode, $nama, $k, $satuan, $beli, $jual, $stok, $min]) {
            Product::firstOrCreate(['code' => $kode], [
                'name' => $nama, 'category_id' => $kat[$k], 'unit' => $satuan,
                'buy_price' => $beli, 'sell_price' => $jual, 'stock' => $stok,
                'min_stock' => $min, 'is_active' => true,
            ]);
        }

        Supplier::firstOrCreate(['name' => 'UD Rempah Nusantara'], ['phone' => '081200000001', 'address' => 'Pasar Induk']);
        Supplier::firstOrCreate(['name' => 'CV Sumber Bumbu'], ['phone' => '081200000002', 'address' => 'Jl. Raya Bogor']);
    }
}
