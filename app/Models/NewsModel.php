<?php

namespace App\Models;

use CodeIgniter\Model;

class NewsModel extends Model
{
    protected $table            = 'news';
    protected $primaryKey       = 'n_Id';
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'n_Title',
        'n_Content',
        'n_Date'
    ];

    public function getList($params = [])
    {
        $builder = $this->builder();

        // 應用排序
        $builder->orderBy('n_Date', 'DESC');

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
