<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VoucherSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $vouchers = [
            [
                'code' => 'TECHWELCOME',
                'name' => 'Ưu đãi khách hàng mới',
                'description' => 'Giảm 500.000đ cho đơn hàng từ 10.000.000đ.',
                'discount_type' => 'fixed',
                'discount_value' => 500000,
                'max_discount_amount' => null,
                'min_order_amount' => 10000000,
                'usage_limit' => 100,
                'used_count' => 1,
                'usage_limit_per_user' => 1,
                'starts_at' => $now->copy()->subDay(),
                'expires_at' => $now->copy()->addMonths(3),
                'is_active' => true,
            ],
            [
                'code' => 'TECH10',
                'name' => 'Giảm 10% phụ kiện công nghệ',
                'description' => 'Mã giảm giá mẫu, giảm tối đa 1.000.000đ.',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'max_discount_amount' => 1000000,
                'min_order_amount' => 1000000,
                'usage_limit' => 500,
                'used_count' => 0,
                'usage_limit_per_user' => 1,
                'starts_at' => $now->copy()->subDay(),
                'expires_at' => $now->copy()->addMonths(3),
                'is_active' => true,
            ],
        ];

        foreach ($vouchers as $voucher) {
            DB::table('vouchers')->updateOrInsert(
                ['code' => $voucher['code']],
                array_merge($voucher, [
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ])
            );
        }
    }
}
