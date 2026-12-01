<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $userId = DB::table('users')->where('email', 'nguyenvana@gmail.com')->value('id');
        $voucherId = DB::table('vouchers')->where('code', 'TECHWELCOME')->value('id');

        $orders = [
            [
                'order_code' => 'DEMO-ORDER-0001',
                'voucher_id' => $voucherId,
                'voucher_code' => 'TECHWELCOME',
                'customer_name' => 'Nguyễn Văn An',
                'customer_email' => 'nguyenvana@gmail.com',
                'customer_phone' => '0912345678',
                'shipping_address' => '256 Lý Thường Kiệt',
                'shipping_ward' => 'Phường 14',
                'shipping_district' => 'Quận 10',
                'shipping_province' => 'TP. Hồ Chí Minh',
                'subtotal' => 32480000,
                'discount_amount' => 500000,
                'shipping_fee' => 0,
                'total_amount' => 31980000,
                'payment_method' => 'bank_transfer',
                'payment_status' => 'paid',
                'order_status' => 'completed',
                'note' => 'Đơn hàng mẫu đã giao thành công.',
                'paid_at' => $now->copy()->subDays(5),
                'shipped_at' => $now->copy()->subDays(4),
                'delivered_at' => $now->copy()->subDays(3),
                'items' => [
                    ['slug' => 'iphone-16-pro-256gb', 'quantity' => 1, 'unit_price' => 26990000],
                    ['slug' => 'apple-airpods-pro-2-usb-c', 'quantity' => 1, 'unit_price' => 5490000],
                ],
            ],
            [
                'order_code' => 'DEMO-ORDER-0002',
                'voucher_id' => null,
                'voucher_code' => null,
                'customer_name' => 'Trần Thị Bình',
                'customer_email' => 'tranthib@gmail.com',
                'customer_phone' => '0987654321',
                'shipping_address' => '18 Cầu Giấy',
                'shipping_ward' => 'Dịch Vọng',
                'shipping_district' => 'Cầu Giấy',
                'shipping_province' => 'Hà Nội',
                'subtotal' => 31189000,
                'discount_amount' => 0,
                'shipping_fee' => 30000,
                'total_amount' => 31219000,
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'order_status' => 'pending',
                'note' => 'Đơn hàng mẫu đang chờ xác nhận.',
                'paid_at' => null,
                'shipped_at' => null,
                'delivered_at' => null,
                'items' => [
                    ['slug' => 'asus-tuf-gaming-a15', 'quantity' => 1, 'unit_price' => 30990000],
                    ['slug' => 'logitech-mx-master-3s', 'quantity' => 1, 'unit_price' => 199000],
                ],
            ],
        ];

        foreach ($orders as $order) {
            $items = $order['items'];
            unset($order['items']);
            $orderUserId = $order['order_code'] === 'DEMO-ORDER-0002'
                ? DB::table('users')->where('email', 'tranthib@gmail.com')->value('id')
                : $userId;

            DB::table('orders')->updateOrInsert(
                ['order_code' => $order['order_code']],
                array_merge($order, [
                    'user_id' => $orderUserId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ])
            );

            $orderId = DB::table('orders')->where('order_code', $order['order_code'])->value('id');

            foreach ($items as $item) {
                $product = DB::table('products')->where('slug', $item['slug'])->first();
                $lineTotal = $item['quantity'] * $item['unit_price'];

                DB::table('orders_detail')->updateOrInsert(
                    ['order_id' => $orderId, 'product_id' => $product->id],
                    [
                        'product_name' => $product->name,
                        'product_sku' => $product->sku,
                        'product_thumbnail' => $product->thumbnail,
                        'warranty_months' => $product->warranty_months,
                        'unit_price' => $item['unit_price'],
                        'quantity' => $item['quantity'],
                        'total_price' => $lineTotal,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            DB::table('payments')->updateOrInsert(
                ['transaction_code' => 'DEMO-PAY-'.$order['order_code']],
                [
                    'order_id' => $orderId,
                    'user_id' => $orderUserId,
                    'payment_method' => $order['payment_method'],
                    'amount' => $order['total_amount'],
                    'currency' => 'VND',
                    'status' => $order['payment_status'] === 'paid' ? 'completed' : 'pending',
                    'gateway_response' => null,
                    'paid_at' => $order['paid_at'],
                    'note' => 'Giao dịch thanh toán mẫu.',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            if ($order['voucher_id'] !== null) {
                DB::table('voucher_usages')->updateOrInsert(
                    ['order_id' => $orderId, 'voucher_id' => $order['voucher_id']],
                    [
                        'user_id' => $orderUserId,
                        'discount_amount' => $order['discount_amount'],
                        'used_at' => $order['created_at'] ?? $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }
}
