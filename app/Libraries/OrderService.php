<?php

namespace App\Libraries;

use App\Entities\Order;
use App\Entities\StockholderGift;
use App\Models\OrderModel;

class OrderService
{
    private $docSer;

    public function __construct()
    {
        $this->docSer = new DocumentService();
    }

    public function getConditions():array{
        $options=[];

        // 取得股東會相關選項
        $codeTables = ['meetingType', 'marketType'];

        foreach($codeTables as $type){
            $options['moreCondition'][$type] = $this->formatCodeTableOptions(StockholderGift::CODE_TABLES[$type]);
        }

        // 取得訂單狀態選項
        $options['orderStatus'] = $this->formatCodeTableOptions(Order::STATUS_NAMES);

        // 取得繳交項目
        $options['documents']= $this->docSer->getOptions();

        return $options;
    }

    private function formatCodeTableOptions(array $codeTables):array{
        return array_map(function($code, $name){
            return [
                'value' => $code,
                'label' => $name
            ];
        }, array_keys($codeTables), array_values($codeTables));
    }
}
