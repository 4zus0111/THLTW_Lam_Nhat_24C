<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $password = Hash::make('password');

        $users = [
            [
                'name' => 'Quản trị viên',
                'email' => 'admin@techshop.vn',
                'email_verified_at' => $now,
                'password' => $password,
                'phone' => '0901000001',
                'avatar' => 'avatars/admin.png',
                'address' => '123 Nguyễn Văn Cừ, Quận 5, TP.HCM',
                'role' => 'admin',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Nhân viên bán hàng',
                'email' => 'staff@techshop.vn',
                'email_verified_at' => $now,
                'password' => $password,
                'phone' => '0901000002',
                'avatar' => 'avatars/staff.png',
                'address' => '45 Lê Lợi, Quận 1, TP.HCM',
                'role' => 'staff',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Nguyễn Văn An',
                'email' => 'nguyenvana@gmail.com',
                'email_verified_at' => $now,
                'password' => $password,
                'phone' => '0912345678',
                'avatar' => null,
                'address' => '256 Lý Thường Kiệt, Quận 10, TP.HCM',
                'role' => 'customer',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Trần Thị Bình',
                'email' => 'tranthib@gmail.com',
                'email_verified_at' => $now,
                'password' => $password,
                'phone' => '0987654321',
                'avatar' => null,
                'address' => '18 Cầu Giấy, Hà Nội',
                'role' => 'customer',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Lê Minh Tuấn',
                'email' => 'leminhtuan@gmail.com',
                'email_verified_at' => $now,
                'password' => $password,
                'phone' => '0933445566',
                'avatar' => null,
                'address' => '72 Nguyễn Huệ, TP. Huế',
                'role' => 'customer',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                $user
            );
        }
    }
}
