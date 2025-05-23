<?php

namespace App\Libraries;

use App\Entities\InventoryLog;
use App\Entities\Shipment;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\ShipmentModel;
use Exception;

class ShipmentService
{
    protected $shipmentModel;
    protected $orderModel;
    private $productModel;
    private $productService;

    public function __construct()
    {
        $this->shipmentModel = new ShipmentModel();
        $this->orderModel = new OrderModel();
        $this->productModel = new ProductModel();
        $this->productService = new ProductService();
    }

    public function createShipment(array $data)
    {
        $this->shipmentModel->db->transStart();

        try {
            foreach ($data['userIds'] as $userId) {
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

                // 更新紀念品庫存
                foreach ($data['sgIds'] as $sgId) {
                    $products = $this->productModel->getBySGId($sgId);
                    $product = !empty($products) ? end($products) : null;

                    // 取得數量
                    $orders = $this->orderModel->getIdsByUserIdAndSGIds($userId, [$sgId]);
                    $qty = count($orders);

                    $this->productService->updateInventory($product->id, -$qty, '出貨', InventoryLog::TYPE_OUT);
                }

                // 更新訂單狀態
                $orderIds = $this->orderModel->getIdsByUserIdAndSGIds((int)$userId, $data['sgIds']);

                // 將含有 o_Id 鍵值對的複雜陣列轉換為純值陣列
                $orderIdsSimple = array_column($orderIds, 'o_Id');
                $this->orderModel->updatedToShipped($orderIdsSimple, $shipmentId);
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

    /**
     * 取得可出貨的會員列表
     *
     * @param array $sgIds 股東會ID陣列
     * @return array 可出貨的會員列表
     */
    public function getShippableUsers(array $pIds): array
    {
        // 取得紀念品
        $products = $this->productModel->find($pIds);
        $sgIds = array_column($products, 'sgId');

        // 取得選擇的股東會需求帳號
        $requireUsers = $this->orderModel->getRequireUserBySGIds($sgIds);

        // 判斷庫存是否足夠,並蒐集可出貨的帳號
        $validUsers = [];

        foreach ($requireUsers as $userId => $userData) {
            $canShip = true; // 預設該用戶可以出貨

            // 檢查該用戶的每個股東會需求是否都有足夠庫存
            foreach ($userData['sgIds'] as $sgId => $requiredCount) {
                // 如果該股東會ID不存在庫存中，或者庫存不夠，則標記為不可出貨
                $product = null;
                // 找到對應sgId的產品
                foreach ($products as $p) {
                    if ($p->sgId == $sgId) {
                        $product = $p;
                        break;
                    }
                }

                // 檢查產品是否存在且庫存是否足夠
                if ($product === null || $product->qty < $requiredCount) {
                    $canShip = false;
                    break; // 一旦發現有一個股東會的庫存不足，就跳出迴圈
                }
            }

            // 如果該用戶的所有需求都能滿足，則加入有效用戶列表，包含用戶資訊
            if ($canShip) {
                $validUsers[$userId] = $userData['info'];
            }
        }

        return $validUsers;
    }

    public function getOrderSummary(int $userId, ?int $page = null): array
    {
        return $this->orderModel->getProductSummaryByUserId($userId, $page);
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
