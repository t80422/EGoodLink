<?php

namespace App\Models;

use App\Entities\SubAccount;
use CodeIgniter\Model;

class SubAccountModel extends Model
{
    protected $table            = 'sub_accounts';
    protected $primaryKey       = 'sa_Id';
    protected $returnType       = SubAccount::class;
    protected $allowedFields    = [
        'sa_Name',
        'sa_Memo',
        'sa_IdCard',
        'sa_DrivingLicense',
        'sa_HIC',
        'sa_HRT',
        'sa_HC',
        'sa_u_Id',
        'sa_IdCardNum',
        'sa_power_of_attorney'
    ];

    protected $validationRules = [
        'sa_Name' => 'required',
        'sa_IdCardNum' => 'permit_empty|exact_length[10]|regex_match[/^[A-Z][1-2][0-9]{8}$/]',
        'sa_u_Id' => 'required|is_natural_no_zero'
    ];

    protected $validationMessages = [
        'sa_Name' => [
            'required' => '姓名為必填',
        ],
        'sa_IdCardNum' => [
            'exact_length' => '身份證字號必須為10碼',
            'regex_match' => '身分證字號格式不正確'
        ],
        'sa_u_Id' => [
            'required' => '所屬用戶為必填',
            'is_natural_no_zero' => '所屬用戶ID必須為正整數'
        ]
    ];

    public function getList(int $userId, $params = [])
    {
        $builder = $this->builder('sub_accounts sa');

        $builder->select('
            sa.*,
            users.u_Name as ownerName
        ')
            ->join('users', 'users.u_Id = sa.sa_u_Id')
            ->where('sa.sa_u_Id', $userId)
            ->orderBy('sa.sa_Name');

        // 搜尋
        if (!empty($params['keyword'])) {
            $keyword = $params['keyword'];
            $builder->groupStart()
                ->like('sa_Name', $keyword)
                ->orLike('sa_IdCardNum', $keyword)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);

        // 分頁
        $page = empty($params['page']) ? 1 : $params['page'];
        $limit = 20;
        $offset = ($page - 1) * $limit;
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

    public function isIdCardNumExists(string $idCardNum): bool
    {
        if (empty($idCardNum)) {
            return false;
        }
        
        $builder = $this->where('sa_IdCardNum', $idCardNum);

        return $builder->countAllResults() > 0;
    }

    public function getIdsByUserId(int $userId): array
    {
        return $this->where('sa_u_Id', $userId)
            ->select('sa_Id')
            ->findAll();
    }

    /**
     * 根據用戶ID列表獲取所有子帳號
     *
     * @param array $userIds 用戶ID列表
     * @return array 子帳號列表
     */
    public function findByUserIds(array $userIds): array
    {
        if (empty($userIds)) {
            return [];
        }
        
        return $this->whereIn('sa_u_Id', $userIds)->findAll();
    }

    /**
     * 根據用戶ID列表獲取子帳號列表，支持分頁和搜索
     *
     * @param array $userIds 用戶ID列表
     * @param array $params 查詢參數
     * @return array 分頁結果
     */
    public function getListByUserIds(array $userIds, array $params = []): array
    {
        if (empty($userIds)) {
            return [
                'total' => 0,
                'page' => 1,
                'totalPages' => 0,
                'items' => []
            ];
        }

        $builder = $this->builder('sub_accounts sa');

        $builder->select('
            sa.*,
            users.u_Name as ownerName
        ')
            ->join('users', 'users.u_Id = sa.sa_u_Id')
            ->whereIn('sa.sa_u_Id', $userIds)
            ->orderBy('sa.sa_Name');

        // 搜尋
        if (!empty($params['keyword'])) {
            $keyword = $params['keyword'];
            $builder->groupStart()
                ->like('sa_Name', $keyword)
                ->orLike('sa_IdCardNum', $keyword)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);

        // 分頁
        $page = empty($params['page']) ? 1 : $params['page'];
        $limit = 20;
        $offset = ($page - 1) * $limit;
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
