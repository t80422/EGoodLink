<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SubAccountSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'sa_Id'      => 1,
                'sa_Name'    => '子帳號1',
                'sa_Account' => 'subaccount1@example.com',
                'sa_Password' => password_hash('password123', PASSWORD_BCRYPT),
                'sa_u_Id'    => 1, // 假設這是對應的用戶 ID
                'sa_Status'  => 1, // 啟用狀態
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'sa_Id'      => 2,
                'sa_Name'    => '子帳號2',
                'sa_Account' => 'subaccount2@example.com',
                'sa_Password' => password_hash('password123', PASSWORD_BCRYPT),
                'sa_u_Id'    => 2, // 假設這是對應的用戶 ID
                'sa_Status'  => 1, // 啟用狀態
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            // 可以根據需要添加更多測試資料
        ];

        $this->db->table('sub_accounts')->insertBatch($data);
    }
}