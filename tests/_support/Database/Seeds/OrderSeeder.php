<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'o_sg_Id'      => 1,
                'o_sa_Id'      => 1,
                'o_has_LOA'    => true,
            ],
            [
                'o_sg_Id'      => 2,
                'o_sa_Id'      => 2,
                'o_has_LOA'    => false,
            ],
        ];

        $this->db->table('orders')->insertBatch($data);
    }
}
