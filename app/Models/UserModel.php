<?php

namespace App\Models;

use CodeIgniter\Model;
use App\Entities\User;
use CodeIgniter\Database\BaseBuilder;

class UserModel extends Model
{
    // 指定資料表名稱
    protected $table = 'users';

    // 指定主鍵
    protected $primaryKey = 'u_Id';

    // 允許批量賦值欄位
    protected $allowedFields = [
        'u_Name',
        'u_Password',
        'u_r_Id',
        'u_Account',
        'u_Verified',
        'u_VerifyToken',
        'u_VerifyExpires',
        'u_l_Id',
        'u_Phone',
        'u_PostalCode',
        'u_Address',
        'u_ParentId',
        'u_CanAutoVote',
        'u_status'
    ];

    // 新增前動作
    protected $beforeInsert = ['hashPassword', 'generateVerifyToken'];  // 新增這一行在類別屬性中

    protected $returnType = User::class;

    protected $validationRules = [
        'u_Phone' => 'required'
    ];

    protected $validationMessages = [
        'u_Phone' => [
            'required'   => '手機為必填欄位'
        ]
    ];

    public const ROLE_ADMIN = 1;
    public const ROLE_LOCATION = 2;
    public const ROLE_GROUP = 3;
    public const ROLE_NOMAL = 4;

    /**
     * 雜湊密碼
     *
     * @param array $data
     * @return void
     */
    protected function hashPassword(array $data)
    {
        $data['data']['u_Password'] = password_hash(
            $data['data']['u_Password'],
            PASSWORD_BCRYPT
        );

        return $data;
    }

    protected function generateVerifyToken(array $data)
    {
        $verifyData = $this->generateNewVerification();
        $data['data'] = array_merge($data['data'], $verifyData);

        return $data;
    }

    /**
     * 生成新的驗證資訊
     *
     * @return array
     */
    public function generateNewVerification(): array
    {
        return [
            'u_VerifyToken' => bin2hex(random_bytes(32)),
            'u_VerifyExpires' => date('Y-m-d H:i:s', strtotime('+1 hours')),
            'u_Verified' => 1  //20250403 edit by Kevin 先不用審核Email正確性
        ];
    }

    /**
     * 檢查帳號是否存在
     *
     * @param string $account
     * @return boolean
     */
    public function isAccountExist(string $account): bool
    {
        return $this->where('u_Account', $account)->countAllResults() > 0;
    }

    /**
     * 驗證密碼
     *
     * @param string $password
     * @param string $hash
     * @return boolean
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public function getByEmailToken(string $token)
    {
        return $this->where('u_VerifyToken', $token)
            ->where('u_VerifyExpires >', date('Y-m-d H:i:s'))
            ->first();
    }

    public function getByAccountWithoutVerify(string $account)
    {
        return $this->where('u_Account', $account)
            ->where('u_Verified', 0)
            ->first();
    }

    public function getByAccount(string $account)
    {
        return $this->where('u_Account', $account)
            ->select('users.*,roles.r_Name')
            ->join('roles', 'roles.r_Id = users.u_r_Id')
            ->first();
    }

    /**
     * 取得使用者列表 (分頁顯示)
     *
     * @param array $params 過濾與分頁參數
     *     - 'page': 當前頁碼 (預設 1)
     *     - 'roleId': 過濾角色 ID
     *     - 'locationId': 過濾據點 ID
     *     - 'groupId': 過濾群組帳號 ID
     *     - 'keyword': 關鍵字搜尋 (名稱或電話)
     * @return array {
     *     @type int 'page' 當前頁碼
     *     @type int 'totalPages' 總頁數
     *     @type int 'total' 總筆數
     *     @type array 'items' 使用者資料陣列
     * }
     */
    public function getList(array $params = []): array
    {
        $builder = $this->createBaseBuilder();

        $this->applyFilters($builder, $params);

        $builder->orderBy('u_Name', 'ASC')
            ->groupBy('u.u_Id');

        $total = $builder->countAllResults(false);
        $page = !empty($params['page']) ?  $params['page'] : 1;
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $users = $builder->limit($limit, $offset)->get()->getResult($this->returnType);

        return [
            'page' => $page,
            'totalPages' => ceil($total / $limit),
            'total' => $total,
            'items' => array_map(fn(User $user) => $user->formatForList(), $users)
        ];
    }

    public function markEmailAsVerified($userId)
    {
        $this->update($userId, [
            'u_Verified' => 1,
            'u_VerifyToken' => null,
            'u_VerifyExpires' => null
        ]);
    }

    public function getGroupAccountOptionsByLocationId($locationId)
    {
        return $this->createBaseBuilder()
            ->where([
                'u.u_l_Id' => $locationId,
                'u.u_r_Id' => self::ROLE_GROUP,
                'u.u_Verified' => 1
            ])
            ->orderBy('u.u_Name', 'ASC')
            ->get()
            ->getResult($this->returnType);
    }

    public function getDetail($userId): ?User
    {
        $builder = $this->createBaseBuilder();

        return $builder->where('u.u_Id', $userId)
            ->get()
            ->getFirstRow($this->returnType);
    }

    public function validateResetToken(string $token): ?User
    {
        return $this->where('u_VerifyToken', $token)
            ->where('u_VerifyExpires >', date('Y-m-d H:i:s'))
            ->first();
    }

    public function resetPsw(int $userId, string $newPsw)
    {
        $this->update($userId, [
            'u_Password' => password_hash($newPsw, PASSWORD_BCRYPT),
            'u_VerifyToken' => null,
            'u_VerifyExpires' => null
        ]);
    }

    public function getByEmail(string $email): ?User
    {
        return $this->where('u_Account', $email)
            ->first();
    }

    private function createBaseBuilder(): BaseBuilder
    {
        return $this->builder('users u')
            ->select('
            u.*,
            r.r_Name as roleName,
            l.l_Name as locationName,
            parent.u_Name as parentName
        ')
            ->join('roles r', 'r.r_Id = u.u_r_Id')
            ->join('locations l', 'l.l_Id = u.u_l_Id', 'left')
            ->join('users as parent', 'parent.u_Id = u.u_ParentId', 'left')
            ->join('sub_accounts sa', 'sa.sa_u_Id = u.u_Id', 'left');
    }

    private function applyFilters(BaseBuilder $builder, array $params)
    {
        // 角色
        if (!empty($params['roleId'])) {
            $builder->where('u.u_r_Id', $params['roleId']);
        }

        // 據點
        if (!empty($params['locationId'])) {
            $builder->where('u.u_l_Id', $params['locationId']);
        }

        // 群組帳號
        if (!empty($params['groupId'])) {
            $builder->where('u.u_ParentId', $params['groupId']);
        }

        // 關鍵字 使用者姓名、電話、子帳號身分證字號、子帳號姓名
        if (!empty($params['keyword'])) {
            $builder->groupStart()
                ->like('u.u_Name', $params['keyword'])
                ->orLike('u.u_Phone', $params['keyword'])
                ->orLike('sa.sa_IdCardNum', $params['keyword'])
                ->orLike('sa.sa_Name', $params['keyword'])
                ->groupEnd();
        }
    }

    /**
     * 查找指定據點底下所有非自動投票的群組帳號
     *
     * @param int $locationId 據點ID
     * @return array 群組帳號列表
     */
    public function findNonAutoVoteGroupUsersByLocation(int $locationId): array
    {
        return $this->where('u_l_Id', $locationId)
            ->where('u_r_Id', self::ROLE_GROUP) // 群組帳號
            ->where('u_CanAutoVote', 0) // 排除自動投票的用戶
            ->findAll();
    }

    /**
     * 查找指定據點底下直接關聯的非自動投票一般帳號（沒有父級群組）
     *
     * @param int $locationId 據點ID
     * @return array 一般帳號列表
     */
    public function findDirectNormalUsersByLocation(int $locationId): array
    {
        return $this->where('u_l_Id', $locationId)
            ->where('u_r_Id', self::ROLE_NOMAL) // 一般帳號
            ->where('u_CanAutoVote', 0) // 排除自動投票的用戶
            ->groupStart()
            ->where('u_ParentId IS NULL', null, false) // 沒有父帳號
            ->orWhere('u_ParentId', 0) // 或父帳號為0
            ->groupEnd()
            ->findAll();
    }

    /**
     * 查找指定父級底下所有非自動投票的一般帳號
     *
     * @param int $parentId 父級ID
     * @return array 一般帳號列表
     */
    public function findNonAutoVoteNormalUsersByParent(int $parentId): array
    {
        return $this->where('u_ParentId', $parentId)
            ->where('u_r_Id', self::ROLE_NOMAL) // 一般帳號
            ->where('u_CanAutoVote', 0) // 排除自動投票的用戶
            ->findAll();
    }

    /**
     * 查找指定據點的管理者帳號和據點帳號
     *
     * @param int $locationId 據點ID
     * @return array 帳號列表
     */
    public function findAdminAndLocationUsersByLocation(int $locationId): array
    {
        return $this->where('u_l_Id', $locationId)
            ->whereIn('u_r_Id', [self::ROLE_ADMIN, self::ROLE_LOCATION]) // 管理者帳號和據點帳號
            ->findAll();
    }

    /**
     * 獲取群組帳號下所有一般帳號的ID
     *
     * @param int $groupId 群組帳號ID
     * @return array 一般帳號ID列表
     */
    public function getMemberIdsByGroupId(int $groupId): array
    {
        return $this->where('u_ParentId', $groupId)
            ->where('u_r_Id', self::ROLE_NOMAL) // 一般帳號
            ->select('u_Id')
            ->findAll();
    }
}
