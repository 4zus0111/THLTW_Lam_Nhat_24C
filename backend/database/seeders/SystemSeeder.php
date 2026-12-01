<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SystemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $settings = [
            ['key' => 'store_name', 'value' => 'TechShop', 'type' => 'text', 'group' => 'general', 'label' => 'Tên cửa hàng', 'description' => 'Tên hiển thị của cửa hàng.', 'is_public' => true],
            ['key' => 'store_email', 'value' => 'support@techshop.vn', 'type' => 'email', 'group' => 'contact', 'label' => 'Email hỗ trợ', 'description' => 'Địa chỉ email hỗ trợ khách hàng.', 'is_public' => true],
            ['key' => 'store_phone', 'value' => '19001234', 'type' => 'text', 'group' => 'contact', 'label' => 'Điện thoại', 'description' => 'Số điện thoại liên hệ cửa hàng.', 'is_public' => true],
            ['key' => 'free_shipping_threshold', 'value' => '1000000', 'type' => 'number', 'group' => 'shipping', 'label' => 'Ngưỡng miễn phí giao hàng', 'description' => 'Giá trị đơn hàng tối thiểu để được miễn phí giao hàng, tính bằng VND.', 'is_public' => true],
            ['key' => 'maintenance_mode', 'value' => 'false', 'type' => 'boolean', 'group' => 'general', 'label' => 'Chế độ bảo trì', 'description' => 'Bật hoặc tắt chế độ bảo trì cửa hàng.', 'is_public' => false],
        ];

        foreach ($settings as $setting) {
            DB::table('systems')->updateOrInsert(
                ['key' => $setting['key']],
                array_merge($setting, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }
    }
}
