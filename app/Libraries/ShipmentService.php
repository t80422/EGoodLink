<?php

namespace App\Libraries;

use App\Entities\Order;
use App\Entities\Shipment;
use App\Models\OrderModel;
use App\Models\ShipmentModel;
use Exception;

class ShipmentService
{
    protected $shipmentModel;
    protected $orderModel;

    public function __construct()
    {
        $this->shipmentModel = new ShipmentModel();
        $this->orderModel = new OrderModel();
    }

    public function createShipment(array $data)
    {
        $this->shipmentModel->db->transStart();

        try {
            // 新增出貨單
            $shipment = new Shipment([
                'number' => $this->shipmentModel->generateShipmentNum(),
                'date' => $data['date'],
                'memo' => $data['memo']
            ]);

            $shipmentId = $this->shipmentModel->insert($shipment);

            if (!$shipmentId) {
                throw new Exception('新增失敗');
            }

            // 取得用戶的子帳號
            $orderIds = $this->orderModel->getShippableOrderIdsByUserId($data['userId']);

            // 更新訂單狀態
            if (!$this->orderModel->updatedToShipped($orderIds, $shipmentId)) {
                throw new Exception('更新訂單狀態失敗');
            }

            $this->shipmentModel->db->transComplete();
        } catch (Exception $e) {
            $this->shipmentModel->db->transRollback();
            throw $e;
        }
    }

    public function getList($params = []): ?array
    {
        return $this->shipmentModel->getList($params);
    }

    public function getDetail(int $id)
    {
        // 取得出貨單資訊
        $shipment = $this->shipmentModel->find($id);

        if (!$shipment) {
            throw new Exception('找不到指定資料');
        }

        // 取得用戶資訊
        $userInfo = $this->shipmentModel->getUserInfo($id);

        // 取得紀念品明細
        $items = $this->shipmentModel->getProductDetails($id);

        return [
            'id' => $shipment->id,
            'number' => $shipment->number,
            'date' => $shipment->date,
            'memo' => $shipment->memo,
            'createdAt' => $shipment->createdAt,
            'userName' => $userInfo['userName'],
            'phone' => $userInfo['phone'],
            'items' => $items
        ];
    }

    public function updateShipment(int $id, array $data)
    {
        $shipment = $this->shipmentModel->find($id);

        if (!$shipment) {
            throw new Exception('找不到指定資料');
        }

        $shipment->fill([
            'date' => $data['date'] ?? $shipment->date,
            'memo' => $data['memo'] ?? $shipment->memo
        ]);

        $this->shipmentModel->update($id, $shipment);
    }

    public function deleteShipment($id)
    {
        $this->shipmentModel->db->transStart();

        try {
            // 將委託單狀態改回待出貨
            $this->orderModel->backToPending($id);

            // 刪除出貨單
            $this->shipmentModel->delete($id);

            $this->shipmentModel->db->transComplete();
        } catch (Exception $e) {
            $this->shipmentModel->db->transRollback();
            throw $e;
        }
    }

    public function getShippableUsers(array $params = [],array $sgIds): array
    {
        $result = $this->orderModel->getShippableUsers($params,$sgIds);
        $result['items'] = array_map(function (Order $item) {
            return $item->formatShippableUser();
        }, $result['items']);

        return $result;
    }

    public function getOrderSummary(int $userId,?int $page=null): array
    {
        return $this->orderModel->getProductSummaryByUserId($userId,$page);
    }

    /**
     * 取得我的出貨單列表
     *
     * @param array $params
     * @return array
     */
    public function getMyShipmentList(int $userId, array $params = []): array
    {
        $result = $this->shipmentModel->getShipmentList($userId, $params);
        
        if (isset($result['items']) && is_array($result['items'])) {
            $result['items'] = array_map(function (Shipment $item) {
                return $item->formatForList();
            }, $result['items']);
        }
        
        return $result;
    }

    /**
     * 取得出貨單匯出所需欄位資料
     *
     * @param int $shipmentId
     * @return array
     * @throws \Exception
     */
    public function getExportData(int $shipmentId): array
    {
        // 取得出貨單主檔
        $shipment = $this->shipmentModel->find($shipmentId);
        if (! $shipment) {
            throw new \Exception('找不到指定的出貨單');
        }

        // 備註
        $memo = $shipment->memo;

        // 訂單總件數
        $orderCount = $this->orderModel
            ->where('o_s_Id', $shipmentId)
            ->countAllResults(false);

        // 取得戶名、收件人、電話與地址
        $userInfo = $this->shipmentModel->getExportUserInfo($shipmentId) ?? [];

        // 取得紀念品明細
        $items = $this->shipmentModel->getProductDetails($shipmentId);
        
        // 取得逐件明細：股票名稱與戶名
        $ordersRaw = $this->orderModel
            ->builder('orders o')
            ->select('sg.sg_StockCode as stockCode, sg.sg_StockName as stockName, sa.sa_Name as accountName', false)
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->where('o.o_s_Id', $shipmentId)
            ->get()
            ->getResultArray();
        // 組合為 stock 與 accountName
        $orders = array_map(function ($row) {
            return [
                'stock'       => sprintf('%s %s', $row['stockCode'], $row['stockName']),
                'accountName' => $row['accountName'],
            ];
        }, $ordersRaw);

        return [
            'memo'             => $memo,
            'totalCount'       => $orderCount,
            'recipientName'    => $userInfo['userName'] ?? '',
            'recipientPhone'   => $userInfo['phone'] ?? '',
            'recipientAddress' => $userInfo['address'] ?? '',
            // sequential orders for first dynamic block
            'orders'           => $orders,
            // products items for second dynamic block
            'items'            => $items,
        ];
    }
}
