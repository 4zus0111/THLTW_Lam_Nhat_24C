<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $product = DB::table('products')->where('slug', 'iphone-16-pro-256gb')->first();
        $userId = DB::table('users')->where('email', 'admin@techshop.vn')->value('id');
        $quantity = 15;
        $unitCost = 23500000;

        DB::table('inventory_receipts')->updateOrInsert(
            ['receipt_code' => 'DEMO-IMPORT-0001'],
            [
                'type' => 'import',
                'supplier_name' => 'Công ty phân phối TechShop',
                'supplier_phone' => '02812345678',
                'total_amount' => $quantity * $unitCost,
                'status' => 'completed',
                'note' => 'Phiếu nhập kho mẫu.',
                'created_by' => $userId,
                'completed_at' => $now->copy()->subDays(10),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]
        );

        $receiptId = DB::table('inventory_receipts')->where('receipt_code', 'DEMO-IMPORT-0001')->value('id');
        DB::table('inventory_receipt_items')->updateOrInsert(
            ['inventory_receipt_id' => $receiptId, 'product_id' => $product->id],
            [
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $quantity * $unitCost,
                'note' => 'Lô hàng mẫu',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('inventory_logs')->updateOrInsert(
            [
                'product_id' => $product->id,
                'inventory_receipt_id' => $receiptId,
                'type' => 'import',
            ],
            [
                'user_id' => $userId,
                'order_id' => null,
                'quantity_change' => $quantity,
                'stock_before' => 25,
                'stock_after' => 40,
                'note' => 'Nhập kho theo phiếu DEMO-IMPORT-0001.',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
