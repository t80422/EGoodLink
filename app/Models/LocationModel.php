<?php

namespace App\Models;

use CodeIgniter\Model;

class LocationModel extends Model
{
    protected $table = 'locations';
    protected $primaryKey = 'l_Id';
    protected $allowedFields = [
        'l_Name',
        'l_Image',
        'l_Phone',
        'l_Address',
        'l_LineLink'
    ];

    // 設定返回類型
    protected $returnType = \App\Entities\Location::class;

    /**
     * 獲取據點列表，支援分頁和搜尋
     * 
     * @param array $params 查詢參數，可包含 page, limit, keyword 等
     * @return array 分頁結果
     */
    public function getList($params = []): array
    {
        $builder = $this->builder();

        // 應用排序
        $builder->orderBy('l_Id', 'DESC');

        // 計算總筆數
        $total = $builder->countAllResults(false);

        // 處理分頁
        $page = empty($params['page']) ? 1 : (int)$params['page'];
        $limit =  20;
        $offset = ($page - 1) * $limit;

        // 獲取當前頁的資料
        $items = $builder->limit($limit, $offset)
            ->get()
            ->getResult($this->returnType);

        return [
            'total' => $total,
            'page' => $page,
            'totalPages' => ceil($total / $limit),
            'items' => $items
        ];
    }
}
