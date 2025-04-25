<?php

namespace Tests\Support\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DocumentCombinationsSeeder extends Seeder
{
    public function run()
    {
        // 假設已有 stockholder_gifts 與 documents 資料
        // 取得第一筆 stockholder_gifts 的 sg_Id
        $sg = $this->db->table('stockholder_gifts')->get()->getRowArray();
        $firstSgId = $sg['sg_Id'] ?? 1;

        // 取得所有 document 的 d_Id
        $docs = $this->db->table('documents')->get()->getResultArray();
        $data = [];
        foreach ($docs as $index => $doc) {
            $data[] = [
                'dc_sg_Id'    => $firstSgId,
                'dc_d_Id'     => $doc['d_Id'],
                'dc_Sequence' => $index,
            ];
        }

        $this->db->table('document_combinations')->insertBatch($data);
    }
} 