<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $authorId = DB::table('users')->where('email', 'staff@techshop.vn')->value('id');
        $categoryId = DB::table('categories')->where('slug', 'laptop')->value('id');
        $posts = [
            [
                'title' => 'Cách chọn laptop phù hợp cho sinh viên',
                'slug' => 'cach-chon-laptop-cho-sinh-vien',
                'excerpt' => 'Các tiêu chí cần cân nhắc khi chọn laptop phục vụ học tập.',
                'content' => 'Hãy xác định nhu cầu học tập, ngân sách, thời lượng pin và trọng lượng máy. Với các ngành đồ họa hoặc kỹ thuật, nên ưu tiên cấu hình CPU, RAM và GPU phù hợp với phần mềm chuyên môn.',
                'thumbnail' => 'posts/chon-laptop-sinh-vien.jpg',
                'meta_title' => 'Kinh nghiệm chọn laptop cho sinh viên',
                'meta_description' => 'Tìm hiểu cách chọn laptop học tập phù hợp với nhu cầu và ngân sách.',
                'status' => 'published',
                'is_featured' => true,
                'views' => 356,
                'published_at' => $now->copy()->subDays(2),
            ],
            [
                'title' => 'Những lưu ý khi mua màn hình gaming',
                'slug' => 'luu-y-khi-mua-man-hinh-gaming',
                'excerpt' => 'Độ phân giải, tần số quét và loại tấm nền là những thông số đáng quan tâm.',
                'content' => 'Khi chọn màn hình gaming, hãy cân đối độ phân giải với cấu hình máy, chọn tần số quét phù hợp với thể loại game và kiểm tra các cổng kết nối cần dùng.',
                'thumbnail' => 'posts/luu-y-man-hinh-gaming.jpg',
                'meta_title' => 'Kinh nghiệm chọn màn hình gaming',
                'meta_description' => 'Các thông số quan trọng cần biết trước khi mua màn hình gaming.',
                'status' => 'published',
                'is_featured' => false,
                'views' => 214,
                'published_at' => $now->copy()->subDay(),
            ],
        ];

        foreach ($posts as $post) {
            DB::table('posts')->updateOrInsert(
                ['slug' => $post['slug']],
                array_merge($post, [
                    'user_id' => $authorId,
                    'category_id' => $categoryId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ])
            );
        }
    }
}
