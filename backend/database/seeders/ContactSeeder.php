<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContactSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $userId = DB::table('users')->where('email', 'nguyenvana@gmail.com')->value('id');

        DB::table('contacts')->updateOrInsert(
            [
                'email' => 'nguyenvana@gmail.com',
                'subject' => 'Tư vấn chọn laptop',
            ],
            [
                'user_id' => $userId,
                'name' => 'Nguyễn Văn An',
                'phone' => '0912345678',
                'message' => 'Tôi muốn được tư vấn laptop phù hợp cho công việc văn phòng.',
                'status' => 'new',
                'reply_message' => null,
                'replied_by' => null,
                'replied_at' => null,
                'ip_address' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ]
        );
    }
}
