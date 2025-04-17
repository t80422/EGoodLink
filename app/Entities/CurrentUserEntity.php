<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class CurrentUserEntity extends Entity
{
    protected $datamap = [];
    protected $dates   = [];
    protected $casts   = [
        'id' => 'integer',
        'roleId' => 'integer',
    ];

    /**
     * 檢查用戶是否具有特定角色
     *
     * @param integer $roleId
     * @return boolean
     */
    public function hasRole(int $roleId): bool
    {
        return isset($this->attributes['roleId']) && $this->attributes['roleId'] === $roleId;
    }

    /**
     * 獲取用戶ID
     *
     * @return integer|null
     */
    public function getId(): ?int
    {
        return $this->attributes['id'] ?? null;
    }

    /**
     * 獲取用戶角色ID
     *
     * @return integer|null
     */
    public function getRoleId(): ?int
    {
        return $this->attributes['roleId'] ?? null;
    }
} 