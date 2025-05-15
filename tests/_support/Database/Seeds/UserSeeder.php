<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\UserModel;

class UserSeeder extends Seeder
{
    public function run()
    {
        // 創建角色資料
        $roleData = [
            ['r_Id' => 1, 'r_Name' => '總管理者'],
            ['r_Id' => 2, 'r_Name' => '據點帳號'],
            ['r_Id' => 3, 'r_Name' => '群組帳號'],
            ['r_Id' => 4, 'r_Name' => '一般帳號'],
        ];
        $this->db->table('roles')->insertBatch($roleData);

        // 測試用戶
        $userData = [
            'u_Name' => '測試用戶',
            'u_Account' => 'test@example.com',
            'u_Password' => password_hash('password123', PASSWORD_BCRYPT),
            'u_r_Id' => UserModel::ROLE_NOMAL, // 一般帳號
            'u_Verified' => 1, // 已驗證
            'u_status' => 1, // 啟用狀態
            'u_CanAutoVote' => 0,
            'u_Phone' => '0912345678',
            'u_PostalCode' => '100',
            'u_Address' => '測試地址',
            'u_l_Id' => 1, // 假設已有位置資料
        ];

        // 停用狀態的測試用戶
        $disabledUserData = [
            'u_Name' => '停用用戶',
            'u_Account' => 'disabled@example.com',
            'u_Password' => password_hash('password123', PASSWORD_BCRYPT),
            'u_r_Id' => UserModel::ROLE_NOMAL, // 一般帳號
            'u_Verified' => 1, // 已驗證
            'u_status' => 0, // 停用狀態
            'u_CanAutoVote' => 0,
            'u_Phone' => '0987654321',
            'u_PostalCode' => '200',
            'u_Address' => '停用地址',
            'u_l_Id' => 1, // 假設已有位置資料
        ];

        // 管理員帳號，用於後台登入測試
        $adminUserData = [
            'u_Name'       => '管理員用戶',
            'u_Account'    => 'admin@example.com',
            'u_Password'   => password_hash('password123', PASSWORD_BCRYPT),
            'u_r_Id'       => UserModel::ROLE_ADMIN, // 總管理者
            'u_Verified'   => 1,
            'u_status'     => 1,
            'u_CanAutoVote'=> 0,
            'u_Phone'      => '0900000000',
            'u_PostalCode' => '300',
            'u_Address'    => '管理員地址',
            'u_l_Id'       => 1,
        ];

        // E股投登入用戶
        $autoVoteUserData = [
            'u_Name'       => '自動投票用戶',
            'u_Account'    => 'autovote@example.com',
            'u_Password'   => password_hash('password123', PASSWORD_BCRYPT),
            'u_r_Id'       => UserModel::ROLE_NOMAL,
            'u_Verified'   => 1,
            'u_status'     => 1,
            'u_CanAutoVote'=> 1,
            'u_Phone'      => '0911111111',
            'u_PostalCode' => '400',
            'u_Address'    => '自動投票用戶地址',
            'u_l_Id'       => 1,
        ];        // 用戶C - 有足夠庫存的訂單
        $userCData = [
            'u_Name'       => '測試用戶C',
            'u_Account'    => 'userc@example.com',
            'u_Password'   => password_hash('password123', PASSWORD_BCRYPT),
            'u_r_Id'       => UserModel::ROLE_NOMAL,
            'u_Verified'   => 1,
            'u_status'     => 1,
            'u_CanAutoVote'=> 0,
            'u_Phone'      => '0922222222',
            'u_PostalCode' => '500',
            'u_Address'    => '用戶C地址',
            'u_l_Id'       => 1,
        ];
        
        // 用戶D - 有部分庫存不足的訂單
        $userDData = [
            'u_Name'       => '測試用戶D',
            'u_Account'    => 'userd@example.com',
            'u_Password'   => password_hash('password123', PASSWORD_BCRYPT),
            'u_r_Id'       => UserModel::ROLE_NOMAL,
            'u_Verified'   => 1,
            'u_status'     => 1,
            'u_CanAutoVote'=> 0,
            'u_Phone'      => '0933333333',
            'u_PostalCode' => '600',
            'u_Address'    => '用戶D地址',
            'u_l_Id'       => 1,
        ];

        // 批次插入測試用戶（含一般、停用、管理員、自動投票及測試用戶C、D）
        $this->db->table('users')->insertBatch([
            $userData,
            $disabledUserData,
            $adminUserData,
            $autoVoteUserData,
            $userCData,
            $userDData,
        ]);
    }
} 