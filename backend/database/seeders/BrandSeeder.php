<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $brands = [
            [
                'name' => 'Apple',
                'slug' => 'apple',
                'logo' => 'brands/apple.png',
                'country' => 'United States',
                'website' => 'https://www.apple.com',
                'description' => 'Thương hiệu công nghệ hàng đầu với iPhone, MacBook, iPad và phụ kiện.',
                'is_active' => true,
            ],
            [
                'name' => 'ASUS',
                'slug' => 'asus',
                'logo' => 'brands/asus.png',
                'country' => 'Taiwan',
                'website' => 'https://www.asus.com',
                'description' => 'Nổi tiếng với dòng laptop ROG, TUF Gaming, Zenbook và linh kiện PC.',
                'is_active' => true,
            ],
            [
                'name' => 'Dell',
                'slug' => 'dell',
                'logo' => 'brands/dell.png',
                'country' => 'United States',
                'website' => 'https://www.dell.com',
                'description' => 'Laptop doanh nhân XPS, Latitude, Alienware và màn hình UltraSharp.',
                'is_active' => true,
            ],
            [
                'name' => 'Samsung',
                'slug' => 'samsung',
                'logo' => 'brands/samsung.png',
                'country' => 'South Korea',
                'website' => 'https://www.samsung.com',
                'description' => 'Điện thoại Galaxy, SSD NVMe, màn hình và thiết bị thông minh.',
                'is_active' => true,
            ],
            [
                'name' => 'Logitech',
                'slug' => 'logitech',
                'logo' => 'brands/logitech.png',
                'country' => 'Switzerland',
                'website' => 'https://www.logitech.com',
                'description' => 'Thiết bị ngoại vi văn phòng và gaming: chuột, bàn phím, webcam.',
                'is_active' => true,
            ],
            [
                'name' => 'Sony',
                'slug' => 'sony',
                'logo' => 'brands/sony.png',
                'country' => 'Japan',
                'website' => 'https://www.sony.com',
                'description' => 'Tai nghe chống ồn WH/WF series, máy ảnh và thiết bị giải trí.',
                'is_active' => true,
            ],
            [
                'name' => 'LG',
                'slug' => 'lg',
                'logo' => 'brands/lg.png',
                'country' => 'South Korea',
                'website' => 'https://www.lg.com',
                'description' => 'Màn hình UltraGear, UltraFine và laptop siêu nhẹ LG Gram.',
                'is_active' => true,
            ],
            [
                'name' => 'Keychron',
                'slug' => 'keychron',
                'logo' => 'brands/keychron.png',
                'country' => 'Hong Kong',
                'website' => 'https://www.keychron.com',
                'description' => 'Bàn phím cơ không dây hỗ trợ macOS và Windows.',
                'is_active' => true,
            ],
        ];

        foreach ($brands as $brand) {
            DB::table('brands')->updateOrInsert(
                ['slug' => $brand['slug']],
                array_merge($brand, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }
    }
}
