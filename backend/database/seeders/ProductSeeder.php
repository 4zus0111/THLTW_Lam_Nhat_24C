<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $categories = DB::table('categories')->pluck('id', 'slug');
        $brands = DB::table('brands')->pluck('id', 'slug');

        $products = [
            [
                'category_slug' => 'iphone',
                'brand_slug' => 'apple',
                'name' => 'iPhone 16 Pro 256GB',
                'slug' => 'iphone-16-pro-256gb',
                'sku' => 'APL-IP16P-256',
                'short_description' => 'Điện thoại Apple iPhone 16 Pro bộ nhớ 256GB.',
                'description' => 'iPhone 16 Pro với màn hình Super Retina XDR, chip A18 Pro và hệ thống camera chuyên nghiệp.',
                'specifications' => ['Màn hình' => '6.3 inch Super Retina XDR', 'Chip' => 'Apple A18 Pro', 'RAM' => '8GB', 'Bộ nhớ' => '256GB', 'Camera' => 'Fusion 48MP'],
                'price' => 28990000,
                'sale_price' => 26990000,
                'cost_price' => 23500000,
                'stock_quantity' => 40,
                'sold_quantity' => 18,
                'warranty_months' => 12,
                'thumbnail' => 'products/iphone-16-pro-256gb.jpg',
                'is_featured' => true,
                'status' => 'active',
                'views' => 1280,
            ],
            [
                'category_slug' => 'dien-thoai-android',
                'brand_slug' => 'samsung',
                'name' => 'Samsung Galaxy S25 256GB',
                'slug' => 'samsung-galaxy-s25-256gb',
                'sku' => 'SAM-S25-256',
                'short_description' => 'Samsung Galaxy S25 256GB, hiệu năng mạnh mẽ trong thiết kế gọn nhẹ.',
                'description' => 'Samsung Galaxy S25 sở hữu màn hình Dynamic AMOLED 2X, camera đa dụng và các tính năng Galaxy AI.',
                'specifications' => ['Màn hình' => '6.2 inch Dynamic AMOLED 2X', 'Chip' => 'Snapdragon 8 Elite', 'RAM' => '12GB', 'Bộ nhớ' => '256GB', 'Camera' => '50MP + 10MP + 12MP'],
                'price' => 22990000,
                'sale_price' => 21490000,
                'cost_price' => 19000000,
                'stock_quantity' => 25,
                'sold_quantity' => 11,
                'warranty_months' => 12,
                'thumbnail' => 'products/samsung-galaxy-s25-256gb.jpg',
                'is_featured' => true,
                'status' => 'active',
                'views' => 950,
            ],
            [
                'category_slug' => 'laptop-gaming',
                'brand_slug' => 'asus',
                'name' => 'ASUS TUF Gaming A15',
                'slug' => 'asus-tuf-gaming-a15',
                'sku' => 'ASU-TUFA15-R7',
                'short_description' => 'Laptop gaming Ryzen 7, RTX 4060, màn hình 144Hz.',
                'description' => 'ASUS TUF Gaming A15 phù hợp chơi game và sáng tạo nội dung với hệ thống tản nhiệt hiệu quả.',
                'specifications' => ['CPU' => 'AMD Ryzen 7 8845HS', 'GPU' => 'NVIDIA GeForce RTX 4060 8GB', 'RAM' => '16GB DDR5', 'Ổ cứng' => '512GB NVMe SSD', 'Màn hình' => '15.6 inch FHD 144Hz'],
                'price' => 32990000,
                'sale_price' => 30990000,
                'cost_price' => 27500000,
                'stock_quantity' => 15,
                'sold_quantity' => 8,
                'warranty_months' => 24,
                'thumbnail' => 'products/asus-tuf-gaming-a15.jpg',
                'is_featured' => true,
                'status' => 'active',
                'views' => 780,
            ],
            [
                'category_slug' => 'laptop-van-phong',
                'brand_slug' => 'dell',
                'name' => 'Dell Inspiron 14 5440',
                'slug' => 'dell-inspiron-14-5440',
                'sku' => 'DEL-IN5440-U5',
                'short_description' => 'Laptop 14 inch gọn nhẹ cho học tập và công việc văn phòng.',
                'description' => 'Dell Inspiron 14 5440 có thiết kế di động, hiệu năng ổn định và màn hình độ phân giải cao.',
                'specifications' => ['CPU' => 'Intel Core Ultra 5 125H', 'RAM' => '16GB', 'Ổ cứng' => '512GB NVMe SSD', 'Màn hình' => '14 inch FHD+', 'Trọng lượng' => '1.54 kg'],
                'price' => 21990000,
                'sale_price' => 20490000,
                'cost_price' => 18000000,
                'stock_quantity' => 12,
                'sold_quantity' => 6,
                'warranty_months' => 12,
                'thumbnail' => 'products/dell-inspiron-14-5440.jpg',
                'is_featured' => false,
                'status' => 'active',
                'views' => 420,
            ],
            [
                'category_slug' => 'man-hinh',
                'brand_slug' => 'lg',
                'name' => 'Màn hình LG UltraGear 27GS60F',
                'slug' => 'lg-ultragear-27gs60f',
                'sku' => 'LG-27GS60F',
                'short_description' => 'Màn hình gaming 27 inch Full HD, tần số quét 180Hz.',
                'description' => 'Màn hình LG UltraGear có tần số quét cao, thời gian phản hồi nhanh và hỗ trợ đồng bộ hình ảnh.',
                'specifications' => ['Kích thước' => '27 inch', 'Độ phân giải' => '1920 x 1080', 'Tấm nền' => 'IPS', 'Tần số quét' => '180Hz', 'Thời gian phản hồi' => '1ms'],
                'price' => 4990000,
                'sale_price' => 4490000,
                'cost_price' => 3700000,
                'stock_quantity' => 20,
                'sold_quantity' => 13,
                'warranty_months' => 24,
                'thumbnail' => 'products/lg-ultragear-27gs60f.jpg',
                'is_featured' => false,
                'status' => 'active',
                'views' => 630,
            ],
            [
                'category_slug' => 'ban-phim-chuot',
                'brand_slug' => 'logitech',
                'name' => 'Chuột không dây Logitech MX Master 3S',
                'slug' => 'logitech-mx-master-3s',
                'sku' => 'LOG-MXM3S',
                'short_description' => 'Chuột không dây công thái học, kết nối đa thiết bị.',
                'description' => 'MX Master 3S có cảm biến chính xác cao, nút cuộn MagSpeed và khả năng chuyển đổi giữa nhiều thiết bị.',
                'specifications' => ['Kết nối' => 'Bluetooth / Logi Bolt', 'Độ phân giải' => '200–8000 DPI', 'Pin' => 'Sạc USB-C', 'Tương thích' => 'Windows, macOS, Linux'],
                'price' => 2690000,
                'sale_price' => 2390000,
                'cost_price' => 1850000,
                'stock_quantity' => 35,
                'sold_quantity' => 22,
                'warranty_months' => 12,
                'thumbnail' => 'products/logitech-mx-master-3s.jpg',
                'is_featured' => true,
                'status' => 'active',
                'views' => 890,
            ],
            [
                'category_slug' => 'tai-nghe-am-thanh',
                'brand_slug' => 'sony',
                'name' => 'Tai nghe Sony WH-1000XM5',
                'slug' => 'sony-wh-1000xm5',
                'sku' => 'SON-WH1000XM5',
                'short_description' => 'Tai nghe chụp tai không dây với chống ồn chủ động.',
                'description' => 'Sony WH-1000XM5 mang đến khả năng chống ồn thích ứng, đàm thoại rõ và thời lượng pin dài.',
                'specifications' => ['Kết nối' => 'Bluetooth 5.2', 'Chống ồn' => 'Chủ động ANC', 'Thời lượng pin' => 'Tối đa 30 giờ', 'Sạc' => 'USB-C'],
                'price' => 8990000,
                'sale_price' => 7990000,
                'cost_price' => 6500000,
                'stock_quantity' => 18,
                'sold_quantity' => 9,
                'warranty_months' => 12,
                'thumbnail' => 'products/sony-wh-1000xm5.jpg',
                'is_featured' => true,
                'status' => 'active',
                'views' => 710,
            ],
            [
                'category_slug' => 'tai-nghe-am-thanh',
                'brand_slug' => 'apple',
                'name' => 'Apple AirPods Pro 2 USB-C',
                'slug' => 'apple-airpods-pro-2-usb-c',
                'sku' => 'APL-APP2-USBC',
                'short_description' => 'Tai nghe true wireless chống ồn, hộp sạc USB-C.',
                'description' => 'AirPods Pro 2 hỗ trợ chống ồn chủ động, âm thanh thích ứng và tích hợp sâu với các thiết bị Apple.',
                'specifications' => ['Kết nối' => 'Bluetooth', 'Chống ồn' => 'Chủ động ANC', 'Cổng sạc' => 'USB-C', 'Chống nước' => 'IP54'],
                'price' => 5990000,
                'sale_price' => 5490000,
                'cost_price' => 4300000,
                'stock_quantity' => 30,
                'sold_quantity' => 27,
                'warranty_months' => 12,
                'thumbnail' => 'products/apple-airpods-pro-2-usb-c.jpg',
                'is_featured' => true,
                'status' => 'active',
                'views' => 1430,
            ],
        ];

        foreach ($products as $product) {
            $categoryId = $categories[$product['category_slug']] ?? null;
            $brandId = $brands[$product['brand_slug']] ?? null;
            unset($product['category_slug'], $product['brand_slug']);

            DB::table('products')->updateOrInsert(
                ['slug' => $product['slug']],
                array_merge($product, [
                    'category_id' => $categoryId,
                    'brand_id' => $brandId,
                    'specifications' => json_encode($product['specifications'], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ])
            );
        }

        foreach ($products as $product) {
            $productId = DB::table('products')->where('slug', $product['slug'])->value('id');
            $imagePath = 'products/'.$product['slug'].'.jpg';

            DB::table('product_images')->updateOrInsert(
                ['product_id' => $productId, 'image_path' => $imagePath],
                [
                    'alt_text' => $product['name'],
                    'is_primary' => true,
                    'sort_order' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
