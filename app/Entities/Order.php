<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class Order extends Entity
{
    protected $datamap = [
        'id' => 'o_Id', // 編號
        'sgId' => 'o_sg_Id', // 股東會資訊編號
        'saId' => 'o_sa_Id', // 子帳號編號
        'status' => 'o_Status', // 狀態 (0:待出貨、1:出貨)
        'memo' => 'o_Memo', // 備註
        'date' => 'o_Date', // 建立時間
        'sId' => 'o_sh_Id', // 出貨編號
        'hasLOA' => 'o_has_LOA', // 是否已送出委託書確認
    ];

    public const STATUS_PENDING = 0;
    public const STATUS_SHIPPED = 1;

    public const STATUS_NAMES = [
        self::STATUS_PENDING => '待出貨',
        self::STATUS_SHIPPED => '已出貨'
    ];

    public function formatShippableUser(): array
    {
        return [
            'userId' => $this->attributes['u_Id'],
            'name' => $this->attributes['u_Name'],
            'phone' => $this->attributes['u_Phone'],
            'location' => $this->attributes['l_Name'],
        ];
    }
}
