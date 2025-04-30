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
                'sa_u_Id' => 1, // 假設這是對應的使用者 ID
            ],
            [
                'sa_Id'   => 2,
                'sa_Name' => '子帳號2',
                'sa_u_Id' => 2, // 假設這是對應的使用者 ID
            ],
            // 可以根據需要添加更多的子帳號
        ];

        // 使用批次插入將資料插入到 sub_accounts 表中
        $this->db->table('sub_accounts')->insertBatch($data);
    }
}
