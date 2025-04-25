<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ProductsSeeder extends Seeder
{
    public function run()
    {
        // 取得所有股東會資料
        $sgRecords = $this->db->table('stockholder_gifts')
            ->get()
            ->getResultArray();

        $data = [];
        
        foreach ($sgRecords as $index => $sg) {
            $data[] = [
                'p_sg_Id' => $sg['sg_Id'],
                'p_Name'  => 'Test Gift ' . ($index + 1),
                'p_Image' => 'gift_' . ($index + 1) . '.png',
            ];
        }

        if (!empty($data)) {
            $this->db->table('products')->insertBatch($data);
        }
    }
} 