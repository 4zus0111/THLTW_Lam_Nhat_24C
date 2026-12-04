<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TechStoreDemoSeeder extends Seeder
{
    private string $now;

    private array $categories = [];

    private array $brands = [];

    private array $products = [];

    private array $users = [];

    public function run(): void
    {
        fake()->seed(1234);
        $this->now = now()->toDateTimeString();

        DB::transaction(function (): void {
            $this->seedUsers();
            $this->seedCatalog();
            $this->seedSettings();
            $this->seedContent();
            $this->seedPromotions();
            $this->seedInventoryOpeningBalances();
            $this->seedOrders();
            $this->seedCommunity();
        });
    }

    private function seedUsers(): void
    {
        $accounts = [
            ['name' => 'Quản trị viên', 'email' => 'admin@techstore.test', 'role' => 'admin', 'phone' => '0900000001'],
            ['name' => 'Khách hàng thử nghiệm', 'email' => 'customer@techstore.test', 'role' => 'customer', 'phone' => '0900000002'],
        ];

        foreach ($accounts as $account) {
            DB::table('users')->updateOrInsert(
                ['email' => $account['email']],
                $account + [
                    'password' => Hash::make($account['role'] === 'admin' ? 'Admin@12345' : 'Customer@12345'),
                    'status' => 'active',
                    'email_verified_at' => $this->now,
                    'updated_at' => $this->now,
                    'created_at' => $this->now,
                ],
            );
        }

        $this->users = DB::table('users')->whereNull('deleted_at')->orderBy('id')->pluck('id')->all();

        for ($index = 1; $index <= 20; $index++) {
            $email = sprintf('customer%02d@techstore.test', $index);
            DB::table('users')->updateOrInsert(
                ['email' => $email],
                [
                    'name' => fake('vi_VN')->name(),
                    'phone' => sprintf('098%07d', $index),
                    'password' => Hash::make('Customer@12345'),
                    'role' => 'customer',
                    'status' => $index === 20 ? 'locked' : 'active',
                    'email_verified_at' => $this->now,
                    'updated_at' => $this->now,
                    'created_at' => $this->now,
                ],
            );
        }

        $this->users = DB::table('users')->where('role', 'customer')->whereNull('deleted_at')->orderBy('id')->pluck('id')->all();
    }

    private function seedCatalog(): void
    {
        $tree = [
            'Laptop' => ['Gaming', 'Văn phòng', 'Ultrabook', 'MacBook'],
            'Linh kiện PC' => ['CPU', 'VGA - Card đồ họa', 'Mainboard', 'RAM', 'SSD - HDD', 'Nguồn', 'Vỏ case', 'Tản nhiệt'],
            'Phụ kiện' => ['Chuột', 'Bàn phím', 'Tai nghe', 'Webcam', 'Lót chuột'],
            'Màn hình' => ['Màn hình gaming', 'Màn hình văn phòng'],
        ];

        foreach ($tree as $parentName => $children) {
            $parentId = $this->upsertCategory($parentName, null, true);
            foreach ($children as $childName) {
                $this->upsertCategory($childName, $parentId, false);
            }
        }

        $brandNames = [
            'ASUS', 'Acer', 'Dell', 'HP', 'Lenovo', 'MSI', 'Apple', 'Logitech', 'Razer', 'Corsair',
            'Intel', 'AMD', 'Gigabyte', 'Kingston', 'Samsung', 'Western Digital', 'LG',
        ];

        foreach ($brandNames as $name) {
            $slug = Str::slug($name);
            DB::table('brands')->updateOrInsert(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true, 'updated_at' => $this->now, 'created_at' => $this->now],
            );
            $this->brands[$name] = (int) DB::table('brands')->where('slug', $slug)->value('id');
        }

        $categoryIds = array_values($this->categories);
        $categoryNames = array_keys($this->categories);
        $catalog = [
            ['Laptop Gaming', ['ASUS TUF Gaming A15', 'MSI Katana 15', 'Acer Nitro V 15', 'Lenovo LOQ 15'], 24990000],
            ['Laptop Văn phòng', ['Dell Inspiron 14', 'HP Pavilion 15', 'Lenovo IdeaPad Slim 5', 'Acer Aspire 5'], 13990000],
            ['Ultrabook', ['ASUS Zenbook 14 OLED', 'Dell XPS 13', 'HP Spectre x360 14', 'Lenovo Yoga Slim 7'], 27990000],
            ['MacBook', ['MacBook Air 13 M3', 'MacBook Air 15 M3', 'MacBook Pro 14 M4', 'MacBook Pro 16 M4'], 27990000],
            ['CPU', ['Intel Core i5-14400F', 'Intel Core i7-14700K', 'AMD Ryzen 5 7600', 'AMD Ryzen 7 7800X3D'], 4490000],
            ['VGA - Card đồ họa', ['ASUS Dual GeForce RTX 4060', 'Gigabyte GeForce RTX 4070 SUPER', 'MSI GeForce RTX 4060 Ti', 'Gigabyte Radeon RX 7800 XT'], 8990000],
            ['Mainboard', ['ASUS TUF B760M-PLUS', 'MSI PRO B650M-A WIFI', 'Gigabyte B760M DS3H', 'ASUS ROG STRIX B650E-F'], 3290000],
            ['RAM', ['Kingston Fury Beast 16GB DDR5', 'Corsair Vengeance 32GB DDR5', 'Kingston Fury Beast 32GB DDR4', 'Corsair Vengeance RGB 32GB'], 1190000],
            ['SSD - HDD', ['Samsung 990 EVO 1TB', 'WD Black SN850X 1TB', 'Kingston NV2 500GB', 'Samsung 990 PRO 2TB'], 1490000],
            ['Nguồn', ['Corsair RM750e 750W', 'Corsair CV650 650W', 'MSI MAG A850GL 850W', 'ASUS TUF 750B'], 1690000],
            ['Vỏ case', ['Corsair 4000D Airflow', 'ASUS Prime AP201', 'MSI MAG Forge 100R', 'NZXT H5 Flow'], 1390000],
            ['Tản nhiệt', ['DeepCool AK400', 'DeepCool LS520 SE', 'Corsair H100 RGB', 'Thermalright Peerless Assassin 120'], 590000],
            ['Chuột', ['Logitech G Pro X Superlight 2', 'Logitech G304 Lightspeed', 'Razer DeathAdder V3', 'Razer Basilisk V3'], 690000],
            ['Bàn phím', ['Logitech MX Keys S', 'Keychron K8 Pro', 'Corsair K70 RGB TKL', 'Razer BlackWidow V4'], 1590000],
            ['Tai nghe', ['Logitech G733 Lightspeed', 'HyperX Cloud III', 'Razer BlackShark V2 X', 'Sony WH-1000XM5'], 1290000],
            ['Webcam', ['Logitech C920 HD Pro', 'Logitech Brio 500', 'Razer Kiyo X', 'AverMedia PW315'], 1390000],
            ['Lót chuột', ['Logitech G840 XL', 'Razer Gigantus V2 XXL', 'Corsair MM300 Pro', 'SteelSeries QcK Edge'], 290000],
            ['Màn hình gaming', ['LG UltraGear 27GP850', 'Samsung Odyssey G5 27', 'ASUS TUF VG27AQ3A', 'MSI G274QPF-QD'], 4990000],
            ['Màn hình văn phòng', ['Dell P2422H 24 inch', 'LG 27UP850 4K', 'Samsung ViewFinity S6', 'ASUS ProArt PA278QV'], 3290000],
        ];

        $sequence = 1;
        foreach ($catalog as [$categoryName, $names, $basePrice]) {
            $categoryId = $this->categories[$categoryName] ?? $categoryIds[0];
            foreach (array_slice($names, 0, 3) as $name) {
                $this->upsertProduct($sequence++, $name, $categoryId, $basePrice);
            }
        }

        // Add a few deterministic variants to reach a useful 50–80 item demo catalog.
        $extraNames = [
            'Laptop ASUS Vivobook 16', 'Laptop Acer Swift Go 14', 'Laptop Lenovo ThinkPad E14',
            'CPU Intel Core i9-14900K', 'CPU AMD Ryzen 9 7950X', 'VGA ASUS ROG GeForce RTX 4080 SUPER',
            'RAM Kingston Fury 64GB DDR5', 'SSD Samsung 990 PRO 4TB', 'Chuột Logitech MX Master 3S',
            'Bàn phím Keychron Q1 Max', 'Tai nghe Sony INZONE H9', 'Màn hình LG UltraWide 34 inch',
        ];
        foreach ($extraNames as $name) {
            $this->upsertProduct($sequence++, $name, $categoryIds[($sequence - 1) % count($categoryIds)], 5990000 + $sequence * 130000);
        }
    }

    private function upsertCategory(string $name, ?int $parentId, bool $featured): int
    {
        $slug = Str::slug($name);
        DB::table('categories')->updateOrInsert(
            ['slug' => $slug],
            [
                'parent_id' => $parentId,
                'name' => $name,
                'description' => 'Danh mục '.mb_strtolower($name).' chính hãng tại TechStore.',
                'sort_order' => count($this->categories),
                'is_featured' => $featured,
                'is_active' => true,
                'updated_at' => $this->now,
                'created_at' => $this->now,
            ],
        );
        $id = (int) DB::table('categories')->where('slug', $slug)->value('id');
        $this->categories[$name] = $id;

        return $id;
    }

    private function upsertProduct(int $sequence, string $name, int $categoryId, int $basePrice): void
    {
        $slug = Str::slug($name);
        $sku = sprintf('TS-%04d', $sequence);
        $existingId = DB::table('products')->where('sku', $sku)->value('id');
        $price = $basePrice + (($sequence % 5) * 250000);
        $attributes = [
            'category_id' => $categoryId,
            'brand_id' => array_values($this->brands)[($sequence - 1) % count($this->brands)],
            'name' => $name,
            'slug' => $slug,
            'short_description' => $name.' chính hãng, bảo hành 24 tháng.',
            'description' => '<p>'.e($name).' là lựa chọn phù hợp cho nhu cầu học tập, làm việc và giải trí.</p>',
            'price' => $price,
            'sale_price' => $sequence % 4 === 0 ? (int) floor($price * 0.9) : null,
            'low_stock_threshold' => 5,
            'warranty_months' => 24,
            'specifications' => json_encode([
                ['label' => 'Bảo hành', 'value' => '24 tháng'],
                ['label' => 'Tình trạng', 'value' => 'Mới 100%'],
            ], JSON_UNESCAPED_UNICODE),
            'is_featured' => $sequence <= 8,
            'is_active' => true,
            'meta_title' => $name.' chính hãng',
            'meta_description' => 'Mua '.$name.' tại TechStore với giá tốt và bảo hành chính hãng.',
            'updated_at' => $this->now,
        ];

        if ($existingId) {
            DB::table('products')->where('id', $existingId)->update($attributes);
            $id = (int) $existingId;
        } else {
            $id = (int) DB::table('products')->insertGetId($attributes + [
                'sku' => $sku,
                'stock' => $sequence % 13 === 0 ? 2 : 6,
                'sold_count' => 0,
                'rating_avg' => 0,
                'rating_count' => 0,
                'created_at' => $this->now,
            ]);
        }

        $this->products[] = [
            'id' => $id,
            'name' => $name,
            'sku' => $sku,
            'price' => $price,
            'sale_price' => $sequence % 4 === 0 ? (int) floor($price * 0.9) : null,
        ];
    }

    private function seedSettings(): void
    {
        $settings = [
            'site_name' => 'TechStore',
            'contact_email' => 'support@techstore.test',
            'contact_phone' => '1900 1234',
            'contact_address' => '12 Nguyễn Văn Bảo, Gò Vấp, TP. Hồ Chí Minh',
            'social_facebook' => 'https://facebook.com/techstore',
            'social_youtube' => 'https://youtube.com/@techstore',
            'social_tiktok' => 'https://tiktok.com/@techstore',
            'seo_default_title' => 'TechStore | Công nghệ chính hãng',
            'seo_default_description' => 'Laptop, linh kiện máy tính và phụ kiện công nghệ chính hãng.',
            'shipping_fee' => '30000',
            'free_shipping_threshold' => '5000000',
            'low_stock_threshold' => '5',
            'bank_code' => '',
            'bank_account_number' => '',
            'bank_account_name' => '',
            'bank_transfer_note_prefix' => 'TECHSTORE',
        ];

        foreach ($settings as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'updated_at' => $this->now, 'created_at' => $this->now],
            );
        }
    }

    private function seedContent(): void
    {
        $postCategories = [];
        foreach (['Tin công nghệ', 'Tư vấn chọn mua', 'Thủ thuật'] as $name) {
            $slug = Str::slug($name);
            DB::table('post_categories')->updateOrInsert(
                ['slug' => $slug],
                ['name' => $name, 'sort_order' => count($postCategories), 'is_active' => true, 'updated_at' => $this->now, 'created_at' => $this->now],
            );
            $postCategories[] = (int) DB::table('post_categories')->where('slug', $slug)->value('id');
        }

        $titles = [
            'Cách chọn laptop phù hợp với nhu cầu học tập', 'Nên nâng cấp RAM hay SSD trước?',
            'Những công nghệ màn hình đáng chú ý năm nay', 'Hướng dẫn vệ sinh máy tính tại nhà',
            'So sánh SSD SATA và SSD NVMe', 'Chọn chuột gaming theo kiểu cầm tay',
            'Xây dựng cấu hình PC gaming cân bằng', 'Mẹo kéo dài tuổi thọ pin laptop',
        ];
        $authorId = (int) DB::table('users')->where('email', 'admin@techstore.test')->value('id');
        foreach ($titles as $index => $title) {
            $slug = Str::slug($title);
            DB::table('posts')->updateOrInsert(
                ['slug' => $slug],
                [
                    'post_category_id' => $postCategories[$index % count($postCategories)],
                    'author_id' => $authorId,
                    'title' => $title,
                    'excerpt' => $title.' — hướng dẫn và thông tin hữu ích từ TechStore.',
                    'content' => '<h2>'.e($title).'</h2><p>TechStore tổng hợp những lưu ý thực tế giúp bạn lựa chọn và sử dụng thiết bị hiệu quả hơn.</p>',
                    'status' => 'published',
                    'published_at' => now()->subDays(8 - $index)->toDateTimeString(),
                    'meta_title' => $title,
                    'meta_description' => $title.' cùng TechStore.',
                    'updated_at' => $this->now,
                    'created_at' => $this->now,
                ],
            );
        }

        foreach ([
            ['Giới thiệu', 'gioi-thieu'], ['Chính sách đổi trả', 'chinh-sach-doi-tra'],
            ['Chính sách bảo hành', 'chinh-sach-bao-hanh'], ['Hướng dẫn mua hàng', 'huong-dan-mua-hang'],
            ['Điều khoản sử dụng', 'dieu-khoan'],
        ] as [$title, $slug]) {
            DB::table('pages')->updateOrInsert(
                ['slug' => $slug],
                ['title' => $title, 'content' => '<h2>'.e($title).'</h2><p>TechStore cam kết mang đến sản phẩm chính hãng và dịch vụ hỗ trợ tận tâm.</p>', 'is_active' => true, 'meta_title' => $title.' | TechStore', 'updated_at' => $this->now, 'created_at' => $this->now],
            );
        }

        foreach ([
            ['title' => 'Ưu đãi công nghệ cuối năm', 'subtitle' => 'Giảm đến 20% cho sản phẩm chọn lọc', 'image' => 'banners/year-end.webp', 'button_text' => 'Mua ngay', 'sort_order' => 1],
            ['title' => 'Nâng cấp góc máy của bạn', 'subtitle' => 'Đầy đủ linh kiện và phụ kiện chính hãng', 'image' => 'banners/setup.webp', 'button_text' => 'Khám phá', 'sort_order' => 2],
        ] as $banner) {
            DB::table('banners')->updateOrInsert(
                ['title' => $banner['title']],
                $banner + ['is_active' => true, 'updated_at' => $this->now, 'created_at' => $this->now],
            );
        }

        foreach ([
            ['location' => 'header', 'label' => 'Trang chủ', 'url' => '/', 'sort_order' => 1],
            ['location' => 'header', 'label' => 'Sản phẩm', 'url' => '/products', 'sort_order' => 2],
            ['location' => 'footer', 'label' => 'Giới thiệu', 'url' => '/pages/gioi-thieu', 'sort_order' => 1],
            ['location' => 'footer', 'label' => 'Liên hệ', 'url' => '/contact', 'sort_order' => 2],
        ] as $menu) {
            DB::table('menu_items')->updateOrInsert(
                ['location' => $menu['location'], 'label' => $menu['label']],
                $menu + ['open_in_new_tab' => false, 'is_active' => true, 'updated_at' => $this->now, 'created_at' => $this->now],
            );
        }

        foreach ([
            ['name' => 'Nguyễn Minh Anh', 'email' => 'minhanh@example.test', 'subject' => 'Tư vấn laptop', 'status' => 'new'],
            ['name' => 'Trần Quốc Bảo', 'email' => 'quocbao@example.test', 'subject' => 'Kiểm tra bảo hành', 'status' => 'processing'],
            ['name' => 'Lê Thu Hà', 'email' => 'thuha@example.test', 'subject' => 'Hỏi về đơn hàng', 'status' => 'resolved'],
        ] as $contact) {
            DB::table('contacts')->updateOrInsert(
                ['email' => $contact['email'], 'subject' => $contact['subject']],
                $contact + [
                    'phone' => '0901234567',
                    'message' => 'Tôi muốn nhận thêm thông tin về '.mb_strtolower($contact['subject']).'.',
                    'reply_content' => $contact['status'] === 'resolved' ? 'TechStore đã tiếp nhận và hỗ trợ yêu cầu của bạn.' : null,
                    'replied_by' => $contact['status'] === 'resolved' ? $authorId : null,
                    'replied_at' => $contact['status'] === 'resolved' ? $this->now : null,
                    'updated_at' => $this->now,
                    'created_at' => $this->now,
                ],
            );
        }
    }

    private function seedPromotions(): void
    {
        $promotions = [
            ['code' => 'WELCOME10', 'name' => 'Chào mừng khách mới', 'type' => 'percent', 'value' => 10, 'min_order_amount' => 1000000, 'max_discount_amount' => 500000, 'starts_at' => now()->subDays(2), 'ends_at' => now()->addMonths(2), 'usage_limit' => null],
            ['code' => 'GIAM500K', 'name' => 'Giảm 500 nghìn', 'type' => 'fixed', 'value' => 500000, 'min_order_amount' => 5000000, 'max_discount_amount' => null, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'usage_limit' => null],
            ['code' => 'TECH2025', 'name' => 'Ưu đãi đã hết hạn', 'type' => 'percent', 'value' => 15, 'min_order_amount' => 2000000, 'max_discount_amount' => 1000000, 'starts_at' => now()->subYear(), 'ends_at' => now()->subMonth(), 'usage_limit' => 100],
            ['code' => 'LIMITED5', 'name' => 'Mã ưu đãi giới hạn', 'type' => 'percent', 'value' => 5, 'min_order_amount' => 0, 'max_discount_amount' => 250000, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'usage_limit' => 50],
        ];

        foreach ($promotions as $promotion) {
            DB::table('promotions')->updateOrInsert(
                ['code' => $promotion['code']],
                $promotion + ['description' => $promotion['name'], 'usage_limit_per_user' => 1, 'used_count' => 0, 'is_active' => true, 'updated_at' => $this->now, 'created_at' => $this->now],
            );
        }
    }

    private function seedInventoryOpeningBalances(): void
    {
        foreach ($this->products as $index => $product) {
            $code = sprintf('PN-261204-%04d', $index + 1);
            $openingQuantity = (int) DB::table('products')->where('id', $product['id'])->value('stock');
            $unitCost = (int) floor($product['price'] * 0.8);
            DB::table('stock_documents')->updateOrInsert(
                ['code' => $code],
                ['type' => 'import', 'supplier_name' => 'Nhà phân phối TechStore', 'note' => 'Nhập tồn kho ban đầu', 'total_amount' => $unitCost * $openingQuantity, 'created_by' => DB::table('users')->where('email', 'admin@techstore.test')->value('id'), 'updated_at' => $this->now, 'created_at' => $this->now],
            );
            $documentId = (int) DB::table('stock_documents')->where('code', $code)->value('id');
            DB::table('stock_document_items')->updateOrInsert(
                ['stock_document_id' => $documentId, 'product_id' => $product['id']],
                ['quantity' => $openingQuantity, 'unit_cost' => $unitCost, 'updated_at' => $this->now, 'created_at' => $this->now],
            );

            if (! DB::table('stock_movements')->where('reference_type', 'App\\Models\\StockDocument')->where('reference_id', $documentId)->where('product_id', $product['id'])->exists()) {
                DB::table('stock_movements')->insert([
                    'product_id' => $product['id'],
                    'type' => 'import',
                    'quantity_change' => $openingQuantity,
                    'stock_after' => (int) DB::table('products')->where('id', $product['id'])->value('stock'),
                    'reference_type' => 'App\\Models\\StockDocument',
                    'reference_id' => $documentId,
                    'note' => 'Initial stock',
                    'created_by' => DB::table('users')->where('email', 'admin@techstore.test')->value('id'),
                    'created_at' => $this->now,
                ]);
            }
        }
    }

    private function seedOrders(): void
    {
        $statuses = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];
        $paymentStatuses = ['unpaid', 'unpaid', 'unpaid', 'paid', 'unpaid'];
        $adminId = (int) DB::table('users')->where('email', 'admin@techstore.test')->value('id');

        for ($number = 1; $number <= 40; $number++) {
            $code = sprintf('ORD-261204-%05s', $number);
            if (DB::table('orders')->where('code', $code)->exists()) {
                continue;
            }

            $customerId = $this->users[($number - 1) % count($this->users)];
            $customer = DB::table('users')->where('id', $customerId)->first();
            $selected = [$this->products[($number * 3) % count($this->products)], $this->products[($number * 7 + 5) % count($this->products)]];
            $subtotal = array_sum(array_map(fn (array $product): int => $product['sale_price'] ?? $product['price'], $selected));
            $status = $statuses[($number - 1) % count($statuses)];
            $paymentStatus = $status === 'completed' ? 'paid' : $paymentStatuses[($number - 1) % count($paymentStatuses)];
            $orderId = (int) DB::table('orders')->insertGetId([
                'code' => $code,
                'user_id' => $customerId,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone ?? '0900000000',
                'shipping_address_line' => fake('vi_VN')->streetAddress(),
                'province_code' => '79',
                'province_name' => 'Thành phố Hồ Chí Minh',
                'ward_code' => '26734',
                'ward_name' => 'Phường Bến Nghé',
                'note' => null,
                'payment_method' => $number % 2 === 0 ? 'cod' : 'bank_transfer',
                'payment_status' => $paymentStatus,
                'order_status' => $status,
                'subtotal' => $subtotal,
                'discount_total' => 0,
                'shipping_fee' => $subtotal >= 5000000 ? 0 : 30000,
                'grand_total' => $subtotal + ($subtotal >= 5000000 ? 0 : 30000),
                'promotion_id' => null,
                'promotion_code' => null,
                'cancel_reason' => $status === 'cancelled' ? 'Khách hàng đổi ý.' : null,
                'cancelled_by' => $status === 'cancelled' ? $customerId : null,
                'confirmed_at' => in_array($status, ['confirmed', 'shipping', 'completed'], true) ? now()->subDays(3)->toDateTimeString() : null,
                'shipped_at' => in_array($status, ['shipping', 'completed'], true) ? now()->subDays(2)->toDateTimeString() : null,
                'completed_at' => $status === 'completed' ? now()->subDay()->toDateTimeString() : null,
                'cancelled_at' => $status === 'cancelled' ? now()->subDay()->toDateTimeString() : null,
                'created_at' => now()->subDays($number)->toDateTimeString(),
                'updated_at' => $this->now,
            ]);

            foreach ($selected as $product) {
                DB::table('order_items')->insert([
                    'order_id' => $orderId,
                    'product_id' => $product['id'],
                    'product_name' => $product['name'],
                    'product_sku' => $product['sku'],
                    'product_image' => null,
                    'unit_price' => $product['sale_price'] ?? $product['price'],
                    'quantity' => 1,
                    'line_total' => $product['sale_price'] ?? $product['price'],
                    'created_at' => $this->now,
                    'updated_at' => $this->now,
                ]);

                if ($status !== 'cancelled') {
                    $stockAfter = max(0, (int) DB::table('products')->where('id', $product['id'])->value('stock') - 1);
                    DB::table('products')->where('id', $product['id'])->update([
                        'stock' => $stockAfter,
                        'sold_count' => DB::raw($status === 'completed' ? 'sold_count + 1' : 'sold_count'),
                    ]);
                    DB::table('stock_movements')->insert([
                        'product_id' => $product['id'],
                        'type' => 'sale',
                        'quantity_change' => -1,
                        'stock_after' => $stockAfter,
                        'reference_type' => 'App\\Models\\Order',
                        'reference_id' => $orderId,
                        'note' => 'Demo order '.$code,
                        'created_by' => null,
                        'created_at' => $this->now,
                    ]);
                }
            }

            DB::table('order_status_histories')->insert([
                'order_id' => $orderId,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => 'Đơn hàng được tạo.',
                'changed_by' => null,
                'created_at' => now()->subDays($number)->toDateTimeString(),
            ]);
            if ($status !== 'pending') {
                DB::table('order_status_histories')->insert([
                    'order_id' => $orderId,
                    'from_status' => 'pending',
                    'to_status' => $status,
                    'note' => $status === 'cancelled' ? 'Khách hàng hủy đơn.' : 'Cập nhật trạng thái demo.',
                    'changed_by' => $status === 'cancelled' ? $customerId : $adminId,
                    'created_at' => now()->subDays(max(0, $number - 1))->toDateTimeString(),
                ]);
            }
        }
    }

    private function seedCommunity(): void
    {
        $reviewedUsers = [];
        foreach ($this->products as $index => $product) {
            $completedOrder = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('order_items.product_id', $product['id'])
                ->where('orders.order_status', 'completed')
                ->select('orders.id', 'orders.user_id')
                ->first();
            if (! $completedOrder || isset($reviewedUsers[$product['id']])) {
                continue;
            }

            DB::table('reviews')->updateOrInsert(
                ['user_id' => $completedOrder->user_id, 'product_id' => $product['id']],
                [
                    'order_id' => $completedOrder->id,
                    'rating' => 4 + ($index % 2),
                    'title' => 'Sản phẩm tốt',
                    'comment' => 'Sản phẩm đúng mô tả, đóng gói cẩn thận và hoạt động ổn định sau thời gian sử dụng.',
                    'status' => $index % 3 === 0 ? 'pending' : 'approved',
                    'admin_note' => null,
                    'updated_at' => $this->now,
                    'created_at' => $this->now,
                ],
            );
            $reviewedUsers[$product['id']] = true;

            $approvedRatings = DB::table('reviews')->where('product_id', $product['id'])->where('status', 'approved');
            DB::table('products')->where('id', $product['id'])->update([
                'rating_avg' => (float) ($approvedRatings->avg('rating') ?? 0),
                'rating_count' => (int) $approvedRatings->count(),
            ]);
        }

        foreach (array_slice($this->products, 0, 12) as $index => $product) {
            DB::table('wishlist_items')->updateOrInsert(
                ['user_id' => $this->users[$index % count($this->users)], 'product_id' => $product['id']],
                ['updated_at' => $this->now, 'created_at' => $this->now],
            );
        }
    }
}
