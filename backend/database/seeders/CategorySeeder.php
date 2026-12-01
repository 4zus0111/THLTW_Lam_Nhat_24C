<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $parents = [
            [
                'name' => 'Laptop',
                'slug' => 'laptop',
                'image' => 'categories/laptop.png',
                'icon' => 'laptop',
                'description' => 'Laptop học tập, văn phòng, đồ họa và gaming chính hãng.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Điện thoại',
                'slug' => 'dien-thoai',
                'image' => 'categories/smartphone.png',
                'icon' => 'smartphone',
                'description' => 'Smartphone cao cấp và tầm trung từ các thương hiệu hàng đầu.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Màn hình',
                'slug' => 'man-hinh',
                'image' => 'categories/monitor.png',
                'icon' => 'monitor',
                'description' => 'Màn hình văn phòng, thiết kế đồ họa và màn hình gaming tần số quét cao.',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Linh kiện PC',
                'slug' => 'linh-kien-pc',
                'image' => 'categories/pc-parts.png',
                'icon' => 'cpu',
                'description' => 'CPU, VGA, RAM, SSD, Mainboard và nguồn máy tính.',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Phụ kiện công nghệ',
                'slug' => 'phu-kien-cong-nghe',
                'image' => 'categories/accessories.png',
                'icon' => 'headphones',
                'description' => 'Bàn phím cơ, chuột gaming, tai nghe, sạc nhanh và hub chuyển đổi.',
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($parents as $category) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $category['slug']],
                array_merge($category, [
                    'parent_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }

        $parentIds = DB::table('categories')->pluck('id', 'slug');

        $children = [
            [
                'parent_slug' => 'laptop',
                'name' => 'Laptop Gaming',
                'slug' => 'laptop-gaming',
                'image' => 'categories/laptop-gaming.png',
                'icon' => 'gamepad-2',
                'description' => 'Laptop cấu hình mạnh trang bị GPU rời dành cho game thủ.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'parent_slug' => 'laptop',
                'name' => 'Laptop Văn phòng & Ultrabook',
                'slug' => 'laptop-van-phong',
                'image' => 'categories/laptop-office.png',
                'icon' => 'briefcase',
                'description' => 'Laptop mỏng nhẹ, pin lâu cho doanh nhân và sinh viên.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'parent_slug' => 'dien-thoai',
                'name' => 'iPhone',
                'slug' => 'iphone',
                'image' => 'categories/iphone.png',
                'icon' => 'smartphone',
                'description' => 'iPhone chính hãng VN/A bảo hành 12 tháng.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'parent_slug' => 'dien-thoai',
                'name' => 'Điện thoại Android',
                'slug' => 'dien-thoai-android',
                'image' => 'categories/android.png',
                'icon' => 'smartphone',
                'description' => 'Samsung Galaxy, Xiaomi và các dòng flagship Android.',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'parent_slug' => 'phu-kien-cong-nghe',
                'name' => 'Bàn phím & Chuột',
                'slug' => 'ban-phim-chuot',
                'image' => 'categories/keyboard-mouse.png',
                'icon' => 'keyboard',
                'description' => 'Bàn phím cơ custom và chuột không dây hiệu năng cao.',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'parent_slug' => 'phu-kien-cong-nghe',
                'name' => 'Tai nghe & Âm thanh',
                'slug' => 'tai-nghe-am-thanh',
                'image' => 'categories/audio.png',
                'icon' => 'headphones',
                'description' => 'Tai nghe chống ồn ANC, tai nghe gaming và loa Bluetooth.',
                'sort_order' => 2,
                'is_active' => true,
            ],
        ];

        foreach ($children as $child) {
            $parentSlug = $child['parent_slug'];
            unset($child['parent_slug']);

            DB::table('categories')->updateOrInsert(
                ['slug' => $child['slug']],
                array_merge($child, [
                    'parent_id' => $parentIds[$parentSlug] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }
    }
}
