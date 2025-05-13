<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class OrderSeeder extends Seeder
{    public function run()
    {
        $data = [
            [
                'o_sg_Id'      => 1,
                'o_sa_Id'      => 1,
                'o_has_LOA'    => true,
                'o_Status'     => 1,
                'o_s_Id'       => null,
                'o_Date'       => date('Y-m-d'),
            ],
            [
                'o_sg_Id'      => 1,
                'o_sa_Id'      => 2,
                'o_has_LOA'    => false,
                'o_Status'     => 1,
                'o_s_Id'       => null,
                'o_Date'       => date('Y-m-d'),
            ],
            [
                'o_sg_Id'      => 2,
                'o_sa_Id'      => 1,
                'o_has_LOA'    => true,
                'o_Status'     => 1,
                'o_s_Id'       => null,
                'o_Date'       => date('Y-m-d'),
            ],
            [
                'o_sg_Id'      => 2,
                'o_sa_Id'      => 2,
                'o_has_LOA'    => false,
                'o_Status'     => 1,
                'o_s_Id'       => 1,
                'o_Date'       => date('Y-m-d'),
            ],
            [
                'o_sg_Id'      => 3,
                'o_sa_Id'      => 3,
                'o_has_LOA'    => true,
                'o_Status'     => 1,
                'o_s_Id'       => 1,
                'o_Date'       => date('Y-m-d'),
            ],
        ];

        $this->db->table('orders')->insertBatch($data);
    }
}
