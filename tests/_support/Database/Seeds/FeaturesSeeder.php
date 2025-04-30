<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class FeaturesSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'f_Id'      => 1,
                'f_Name'    => '功能1',
                'f_Code'    => 'CODE1',
            ],
            [
                'f_Id'      => 2,
                'f_Name'    => '功能2',
                'f_Code'    => 'CODE2',
            ],
        ];

        $this->db->table('features')->insertBatch($data);
    }
}