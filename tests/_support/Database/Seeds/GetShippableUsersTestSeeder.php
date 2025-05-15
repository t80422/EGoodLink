<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Entities\StockholderGift;
use App\Entities\Order;

class GetShippableUsersTestSeeder extends Seeder
{
    public function run()
    {
        // 清空資料表，以確保測試環境的一致性
        $this->db->table('products')->truncate();
        $this->db->table('stockholder_gifts')->truncate();
        $this->db->table('orders')->truncate();
        $this->db->table('users')->truncate();
        $this->db->table('sub_accounts')->truncate();

        // 建立測試股東會紀念品
        $sgData = [
            [
                'sg_Id'         => 1,
                'sg_StockCode'  => 'TST001',
                'sg_StockName'  => '充足庫存',
                'sg_MeetingDate'=> date('Y-m-d'),
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType'=> StockholderGift::MEETING_TYPE_REGULAR,
                'sg_LOA'        => true,
            ],
            [
                'sg_Id'         => 2,
                'sg_StockCode'  => 'TST002',
                'sg_StockName'  => '庫存不足',
                'sg_MeetingDate'=> date('Y-m-d'),
                'sg_GiftStatus' => StockholderGift::GIFT_STATUS_GIFT,
                'sg_MeetingType'=> StockholderGift::MEETING_TYPE_REGULAR,
                'sg_LOA'        => true,
            ]
        ];
        $this->db->table('stockholder_gifts')->insertBatch($sgData);

        // 建立測試商品庫存
        $productData = [
            [
                'p_sg_Id'      => 1,
                'p_Name'       => '紀念品1',
                'p_Image'      => 'gift_1.png',
                'p_InboundQty' => 20,  // 充足庫存
                'p_OutboundQty'=> 0
            ],
            [
                'p_sg_Id'      => 2,
                'p_Name'       => '紀念品2',
                'p_Image'      => 'gift_2.png',
                'p_InboundQty' => 1,   // 不足庫存
                'p_OutboundQty'=> 0
            ]
        ];
        $this->db->table('products')->insertBatch($productData);

        // 建立測試用戶
        $userData = [
            [
                'u_Id'      => 101,
                'u_Name'    => '測試用戶1',
                'u_Phone'   => '0912345678',
                'u_Account' => 'testuser1',
                'u_Password' => password_hash('password1', PASSWORD_BCRYPT),
                'u_r_Id' => 1,
            ],
            [
                'u_Id'      => 102,
                'u_Name'    => '測試用戶2',
                'u_Phone'   => '0923456789',
                'u_Account' => 'testuser2',
                'u_Password' => password_hash('password2', PASSWORD_BCRYPT),
                'u_r_Id' => 1,
            ]
        ];
        $this->db->table('users')->insertBatch($userData);

        // 建立子帳號
        $saData = [
            [
                'sa_Id'    => 101,
                'sa_u_Id'  => 101,
                'sa_Name'  => '子帳號1-1',
            ],
            [
                'sa_Id'    => 102,
                'sa_u_Id'  => 101,
                'sa_Name'  => '子帳號1-2',
            ],
            [
                'sa_Id'    => 103,
                'sa_u_Id'  => 102,
                'sa_Name'  => '子帳號2-1',
            ],
            [
                'sa_Id'    => 104,
                'sa_u_Id'  => 102,
                'sa_Name'  => '子帳號2-2',
            ]
        ];
        $this->db->table('sub_accounts')->insertBatch($saData);

        // 建立訂單
        $orderData = [
            // 用戶1 - 股東會1需要10個（庫存充足）
            [
                'o_sg_Id'   => 1,
                'o_sa_Id'   => 101,
                'o_has_LOA' => true,
                'o_Status'  => Order::STATUS_PENDING,
                'o_Date'    => date('Y-m-d'),
            ],
            [
                'o_sg_Id'   => 1,
                'o_sa_Id'   => 102,
                'o_has_LOA' => true,
                'o_Status'  => Order::STATUS_PENDING,
                'o_Date'    => date('Y-m-d'),
            ],
            // 用戶1 - 股東會2需要1個（庫存充足）
            [
                'o_sg_Id'   => 2,
                'o_sa_Id'   => 101,
                'o_has_LOA' => true,
                'o_Status'  => Order::STATUS_PENDING,
                'o_Date'    => date('Y-m-d'),
            ],
            // 用戶2 - 股東會1需要5個（庫存充足）
            [
                'o_sg_Id'   => 1,
                'o_sa_Id'   => 103,
                'o_has_LOA' => true,
                'o_Status'  => Order::STATUS_PENDING,
                'o_Date'    => date('Y-m-d'),
            ],
            [
                'o_sg_Id'   => 1,
                'o_sa_Id'   => 104,
                'o_has_LOA' => true,
                'o_Status'  => Order::STATUS_PENDING,
                'o_Date'    => date('Y-m-d'),
            ],
            // 用戶2 - 股東會2需要2個（庫存不足）
            [
                'o_sg_Id'   => 2,
                'o_sa_Id'   => 103,
                'o_has_LOA' => true,
                'o_Status'  => Order::STATUS_PENDING,
                'o_Date'    => date('Y-m-d'),
            ],
            [
                'o_sg_Id'   => 2,
                'o_sa_Id'   => 104,
                'o_has_LOA' => true,
                'o_Status'  => Order::STATUS_PENDING,
                'o_Date'    => date('Y-m-d'),
            ]
        ];
        $this->db->table('orders')->insertBatch($orderData);
    }
}
