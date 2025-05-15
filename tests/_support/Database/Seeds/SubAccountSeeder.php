<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SubAccountSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'sa_Id'   => 1,
                'sa_Name' => '子帳號1',
                'sa_u_Id' => 1, // 一般測試用戶
            ],
            [
                'sa_Id'   => 2,
                'sa_Name' => '子帳號2',
                'sa_u_Id' => 2, // 停用用戶
            ],
            [
                'sa_Id'   => 3,
                'sa_Name' => '子帳號C-1',
                'sa_u_Id' => 3, // 測試用戶C (足夠庫存)
            ],
            [
                'sa_Id'   => 4,
                'sa_Name' => '子帳號D-1',
                'sa_u_Id' => 4, // 測試用戶D (庫存不足)
            ],
        ];

        // 使用批次插入將資料插入到 sub_accounts 表中
        $this->db->table('sub_accounts')->insertBatch($data);
    }
}
