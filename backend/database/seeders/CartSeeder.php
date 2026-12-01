<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CartSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $userId = DB::table('users')->where('email', 'nguyenvana@gmail.com')->value('id');
        $voucherId = DB::table('vouchers')->where('code', 'TECH10')->value('id');

        DB::table('carts')->updateOrInsert(
            ['user_id' => $userId],
            [
                'session_id' => null,
                'voucher_id' => $voucherId,
                'note' => 'Vui lòng kiểm tra sản phẩm trước khi giao.',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $cartId = DB::table('carts')->where('user_id', $userId)->value('id');
        $items = [
            ['slug' => 'lg-ultragear-27gs60f', 'quantity' => 1, 'unit_price' => 4490000],
            ['slug' => 'logitech-mx-master-3s', 'quantity' => 1, 'unit_price' => 2390000],
        ];

        foreach ($items as $item) {
            $productId = DB::table('products')->where('slug', $item['slug'])->value('id');

            DB::table('cart_items')->updateOrInsert(
                ['cart_id' => $cartId, 'product_id' => $productId],
                [
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
