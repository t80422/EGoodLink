<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DocumentsSeeder extends Seeder
{
    public function run()
    {
        $data = [
            ['d_Name' => '身份證'],
            ['d_Name' => '駕照'],
            ['d_Name' => '健保卡'],
        ];

        $this->db->table('documents')->insertBatch($data);
    }
} 