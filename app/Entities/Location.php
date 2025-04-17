<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class Location extends Entity
{
    protected $attributes = [
        'l_Id' => null,
        'l_Name' => null,
        'l_Image' => null,
        'l_Phone' => null,
        'l_Address' => null,
        'l_LineLink' => null
    ];

    protected $datamap = [
        'id' => 'l_Id',
        'name' => 'l_Name',
        'image' => 'l_Image',
        'phone' => 'l_Phone',
        'address' => 'l_Address',
        'lineLink' => 'l_LineLink'
    ];

    /**
     * 獲取圖片的完整URL
     */
    public function getImageUrl(): ?string
    {
        if (empty($this->attributes['l_Image'])) {
            return null;
        }
        
        return base_url('uploads/locations/' . $this->attributes['l_Image']);
    }

    /**
     * 格式化為列表顯示的格式
     */
    public function formatForList(): array
    {
        return [
            'id' => $this->attributes['l_Id'],
            'name' => $this->attributes['l_Name'],
            'phone' => $this->attributes['l_Phone'],
            'address' => $this->attributes['l_Address'],
            'lineLink' => $this->attributes['l_LineLink'],
            'imgUrl' => $this->getImageUrl()
        ];
    }

    /**
     * 格式化為詳細資訊顯示的格式
     */
    public function formatForDetail(): array
    {
        $data = [
            'id' => $this->attributes['l_Id'],
            'name' => $this->attributes['l_Name'],
            'phone' => $this->attributes['l_Phone'],
            'address' => $this->attributes['l_Address'],
            'lineLink' => $this->attributes['l_LineLink']
        ];

        if (!empty($this->attributes['l_Image'])) {
            $data['imageUrl'] = $this->getImageUrl();
        }

        return $data;
    }

    /**
     * 格式化為選單選項的格式
     */
    public function formatForOption(): array
    {
        return [
            'value' => $this->attributes['l_Id'],
            'label' => $this->attributes['l_Name']
        ];
    }
} 