<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        $users = [
            // Admin
            [
                'role' => 'admin',
                'full_name' => 'Trần Quản Trị (Admin)',
                'email' => 'admin@datsan.vn',
                'phone' => '0901234567',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400',
                'status' => 'active',
                'points' => 9999,
            ],
            // Owners (3 active, 1 pending)
            [
                'role' => 'owner',
                'full_name' => 'Nguyễn Văn Minh (Chảo Lửa Sport)',
                'email' => 'chusan.minh@datsan.vn',
                'phone' => '0912345678',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400',
                'status' => 'active',
                'points' => 1500,
                'business_license' => 'GPKD-79-2023-00123',
                'id_card' => '079090012345',
                'court_cluster_name' => 'Cụm Sân Chảo Lửa',
                'court_cluster_address' => '30 Phan Thúc Duyện, Phường 4, Tân Bình, TP.HCM',
                'bank_name' => 'Vietcombank',
                'bank_account_number' => '0071001234567',
                'bank_account_name' => 'NGUYEN VAN MINH',
            ],
            [
                'role' => 'owner',
                'full_name' => 'Lê Hoàng Phong (Sao Vàng Sport)',
                'email' => 'chusan.phong@datsan.vn',
                'phone' => '0933456789',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=400',
                'status' => 'active',
                'points' => 2200,
                'business_license' => 'GPKD-79-2022-00891',
                'id_card' => '079088009876',
                'court_cluster_name' => 'Sao Vàng Sport',
                'court_cluster_address' => '238 Đường 3/2, Phường 12, Quận 10, TP.HCM',
                'bank_name' => 'Techcombank',
                'bank_account_number' => '19034567891011',
                'bank_account_name' => 'LE HOANG PHONG',
            ],
            [
                'role' => 'owner',
                'full_name' => 'Phạm Thanh Tùng (Arena Hà Nội)',
                'email' => 'chusan.tung@datsan.vn',
                'phone' => '0988776655',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=400',
                'status' => 'active',
                'points' => 1800,
                'business_license' => 'GPKD-01-2024-55443',
                'id_card' => '001090012345',
                'court_cluster_name' => 'Arena Hà Nội',
                'court_cluster_address' => '15 Lê Văn Lương, Trung Hòa, Cầu Giấy, Hà Nội',
                'bank_name' => 'MB Bank',
                'bank_account_number' => '0888123456789',
                'bank_account_name' => 'PHAM THANH TUNG',
            ],
            [
                'role' => 'owner',
                'full_name' => 'Đặng Quốc Bảo (Diamond Club)',
                'email' => 'chusan.bao@datsan.vn',
                'phone' => '0977889900',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=400',
                'status' => 'pending',
                'points' => 0,
                'business_license' => 'GPKD-01-2025-99881',
                'id_card' => '001099001122',
                'court_cluster_name' => 'Diamond Sport Club',
                'court_cluster_address' => '88 Hoàng Hoa Thám, Tây Hồ, Hà Nội',
                'bank_name' => 'VPBank',
                'bank_account_number' => '998877665544',
                'bank_account_name' => 'DANG QUOC BAO',
            ],
            // Regular Users (9 users)
            [
                'role' => 'user',
                'full_name' => 'Hoàng Trọng Nghĩa',
                'email' => 'trongnghia@gmail.com',
                'phone' => '0981112233',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?w=400',
                'status' => 'active',
                'points' => 850,
            ],
            [
                'role' => 'user',
                'full_name' => 'Võ Thị Thanh Thảo',
                'email' => 'thanhthao@gmail.com',
                'phone' => '0982223344',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=400',
                'status' => 'active',
                'points' => 420,
            ],
            [
                'role' => 'user',
                'full_name' => 'Hoàng Minh Tuấn',
                'email' => 'minhtuan@gmail.com',
                'phone' => '0983334455',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?w=400',
                'status' => 'active',
                'points' => 1200,
            ],
            [
                'role' => 'user',
                'full_name' => 'Lê Văn Nam',
                'email' => 'vannam@gmail.com',
                'phone' => '0984445566',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=400',
                'status' => 'active',
                'points' => 310,
            ],
            [
                'role' => 'user',
                'full_name' => 'Ngô Thanh Hải',
                'email' => 'thanhhai@gmail.com',
                'phone' => '0985556677',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?w=400',
                'status' => 'active',
                'points' => 650,
            ],
            [
                'role' => 'user',
                'full_name' => 'Đoàn Nhật Nam',
                'email' => 'nhatnam@gmail.com',
                'phone' => '0986667788',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=400',
                'status' => 'active',
                'points' => 980,
            ],
            [
                'role' => 'user',
                'full_name' => 'Ngô Khánh Huyền',
                'email' => 'khanhhuyen@gmail.com',
                'phone' => '0987778899',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?w=400',
                'status' => 'active',
                'points' => 560,
            ],
            [
                'role' => 'user',
                'full_name' => 'Trần Đức Anh',
                'email' => 'ducanh@gmail.com',
                'phone' => '0988889900',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?w=400',
                'status' => 'active',
                'points' => 200,
            ],
            [
                'role' => 'user',
                'full_name' => 'Nguyễn Bảo Ngọc',
                'email' => 'baongoc@gmail.com',
                'phone' => '0989990011',
                'password' => $defaultPassword,
                'avatar' => 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=400',
                'status' => 'locked',
                'points' => 50,
            ],
        ];

        foreach ($users as $data) {
            User::create($data);
        }
    }
}

