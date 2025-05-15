<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class User extends Entity
{
    protected $datamap = [
        'id' => 'u_Id', //編號
        'name' => 'u_Name', // 姓名
        'password' => 'u_Password', // 密碼
        'roleId' => 'u_r_Id', // 角色編號
        'email' => 'u_Account', // 帳號(Email)
        'verified' => 'u_Verified', // 驗證
        'verifyToken' => 'u_VerifyToken', // 驗證Token
        'verifyExpires' => 'u_VerifyExpires', // 驗證期限
        'locationId' => 'u_l_Id', // 據點編號
        'phone' => 'u_Phone', // 手機
        'postalCode' => 'u_PostalCode', // 	郵遞區號
        'address' => 'u_Address', // 地址
        'parentId' => 'u_ParentId', // 群組編號
        'canAutoVote' => 'u_CanAutoVote', // 可否自動投票
        'status' => 'u_status' // 啟用狀態(0:停用 1:啟用)
    ];

    /**
     * 將使用者實體格式化為列表清單的輸出格式
     *
     * @return array {
     *     @type int    'id'       使用者編號
     *     @type string 'name'     使用者姓名
     *     @type string 'email'    使用者 Email
     *     @type string 'phone'    使用者電話
     *     @type string|null 'location' 據點名稱
     *     @type string|null 'role'     角色名稱
     *     @type string|null 'group'    群組名稱
     *     @type mixed  'status'   使用者狀態
     * }
     */
    public function formatForList(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'location' => $this->attributes['locationName'] ?? null,
            'role' => $this->attributes['roleName'] ?? null,
            'group' => $this->attributes['parentName'] ?? null,
            'status' => $this->status,
            'canAutoVote' => $this->canAutoVote
        ];
    }

    /**
     * 將使用者實體格式化為詳細頁面所需資料
     *
     * @return array {
     *     @type int    'id'
     *     @type string 'name'
     *     @type string 'phone'
     *     @type int    'locationId'
     *     @type int    'roleId'
     *     @type int|null 'groupId'
     *     @type string 'postalCode'
     *     @type string 'address'
     *     @type bool   'canAutoVote'
     *     @type mixed  'status'
     * }
     */
    public function formatForDetail(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'locationId' => $this->locationId,
            'locationName' => $this->attributes['locationName'] ?? null,
            'roleId' => $this->roleId,
            'roleName' => $this->attributes['roleName'] ?? null,
            'groupId' => $this->parentId,
            'groupName' => $this->attributes['parentName'] ?? null,
            'postalCode' => $this->postalCode,
            'address' => $this->address,
            'canAutoVote' => $this->canAutoVote,
            'status' => $this->status,
            'verified' => $this->verified
        ];
    }

    /**
     * 將使用者實體格式化為下拉選項格式
     *
     * @return array {
     *     @type int    'value' 選項值
     *     @type string 'label' 選項標籤
     * }
     */
    public function formatForOption(): array
    {
        return [
            'value' => $this->id,
            'label' => $this->name
        ];
    }

    /**
     * 將使用者實體格式化為個人檔案頁面所需資料
     *
     * @return array {
     *     @type int    'id'
     *     @type string 'name'
     *     @type string 'phone'
     *     @type string 'postalCode'
     *     @type string 'address'
     *     @type int    'locationId'
     * }
     */
    public function formatForProfile(): array
    {
        return [
            "id" => $this->id,
            "name" => $this->name,
            "phone" => $this->phone,
            "postalCode" => $this->postalCode,
            "address" => $this->address,
            "locationId" => $this->locationId
        ];
    }
}
