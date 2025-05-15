<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Entities\Order;

class OrderSeeder extends Seeder
{    
    public function run()
    {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        $data = [
            // 現有測試用戶的訂單
            [
                'o_sg_Id'      => 1,
                'o_sa_Id'      => 1,
                'o_has_LOA'    => true,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 1,
                'o_sa_Id'      => 2,
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,
                'o_sa_Id'      => 1,
                'o_has_LOA'    => true,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            
            // 用戶C的訂單 - 股票A有3筆
            [
                'o_sg_Id'      => 1,  // 股票A
                'o_sa_Id'      => 3,  // 子帳號C-1
                'o_has_LOA'    => true,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $yesterday,
            ],
            [
                'o_sg_Id'      => 1,  // 股票A
                'o_sa_Id'      => 3,  // 子帳號C-1
                'o_has_LOA'    => true,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $yesterday,
            ],
            [
                'o_sg_Id'      => 1,  // 股票A
                'o_sa_Id'      => 3,  // 子帳號C-1
                'o_has_LOA'    => true,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $yesterday,
            ],
            
            // 用戶C的訂單 - 股票B有2筆
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 3,  // 子帳號C-1
                'o_has_LOA'    => true,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $yesterday,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 3,  // 子帳號C-1
                'o_has_LOA'    => true,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $yesterday,
            ],
            
            // 用戶D的訂單 - 股票A有2筆
            [
                'o_sg_Id'      => 1,  // 股票A
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 1,  // 股票A
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            
            // 用戶D的訂單 - 股票B有10筆 (超過庫存量)
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
            [
                'o_sg_Id'      => 2,  // 股票B
                'o_sa_Id'      => 4,  // 子帳號D-1
                'o_has_LOA'    => false,
                'o_Status'     => Order::STATUS_PENDING,
                'o_s_Id'       => null,
                'o_Date'       => $today,
            ],
        ];

        $this->db->table('orders')->insertBatch($data);
    }
}
