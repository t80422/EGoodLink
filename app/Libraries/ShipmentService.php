<?php

namespace App\Libraries;

use App\Entities\InventoryLog;
use App\Entities\Shipment;
use App\Models\LocationModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\ShipmentModel;
use App\Models\UserModel;
use Exception;

class ShipmentService
{
    protected $shipmentModel;
    protected $orderModel;
    private $productModel;
    private $userModel;
    private $productService;
    private $locationModel;

    public function __construct()
    {
        $this->shipmentModel = new ShipmentModel();
        $this->orderModel = new OrderModel();
        $this->productModel = new ProductModel();
        $this->productService = new ProductService();
        $this->userModel = new UserModel();
        $this->locationModel = new LocationModel();
    }

    public function createShipment(array $info, array $orders, array $products)
    {
        try {
            // 新增出貨單
            $shipment = new Shipment([
                'number' => $this->shipmentModel->generateShipmentNum(),
                'date' => $info['date'],
                'memo' => $info['memo'],
                'name' => $info['name']
            ]);

            $shipmentId = $this->shipmentModel->insert($shipment);

            foreach ($products as $product) {
                $inventory = $product->qty;
                $sgId = $product->sgId;
                $orderByProduct = array_filter($orders, function ($order) use ($sgId) {
                    return $order['o_sg_Id'] == $sgId;
                });

                if (empty($orderByProduct)) {
                    continue;
                }

                // 更新訂單狀態
                $orderIds = array_column($orderByProduct, 'o_Id');
                $this->orderModel->updatedToShipped($orderIds, $shipmentId);

                // 更新紀念品庫存
                $qty = count($orderByProduct);

                if ($qty <= $inventory) {
                    $this->productService->updateInventory($product->id, -$qty, '出貨', InventoryLog::TYPE_OUT);
                } else {
                    throw new Exception('庫存不足');
                }
            }
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function createByLocation(array $info, int $locationId, array $productIds)
    {
        $this->shipmentModel->db->transStart();

        try {
            // 取得紀念品資訊
            $products = $this->productModel->find($productIds);
            $sgIds = array_map(function ($product) {
                return $product->sgId;
            }, $products);

            // 取得據點名稱
            $location = $this->locationModel->find($locationId);
            $info['name'] = $location->name;

            $orders = $this->orderModel->getShippabeleOrdersBySGIdsAndLocationId($sgIds, $locationId);

            $this->createShipment($info, $orders, $products);
            $this->shipmentModel->db->transComplete();
        } catch (Exception $e) {
            $this->shipmentModel->db->transRollback();
            throw $e;
        }
    }

    public function createByMember(array $info, array $userIds, array $productIds)
    {
        $this->shipmentModel->db->transStart();

        try {
            // 取得紀念品資訊
            $products = $this->productModel->find($productIds);
            $sgIds = array_map(function ($product) {
                return $product->sgId;
            }, $products);

            // 取得用戶資訊
            $users = $this->userModel->find($userIds);

            $orders = [];

            foreach ($users as $user) {
                $info['name'] = $user->name;
                // 判斷是否為群組帳號
                if ($user->roleId == UserModel::ROLE_GROUP) {
                    $orders = $this->orderModel->getShippableOrdersBySGIdsAndGroupId($sgIds, $user->id);
                } else {
                    $orders = $this->orderModel->getShippableOrdersBySGIdsAndUserId($sgIds, $user->id);
                }

                $this->createShipment($info, $orders, $products);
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

        // 取得明細
        $orders = $this->orderModel->getByShipmentId($id);

        return [
            'id' => $shipment->id,
            'number' => $shipment->number,
            'date' => $shipment->date,
            'memo' => $shipment->memo,
            'name' => $shipment->name,
            'createdAt' => $shipment->createdAt,
            'items' => $orders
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
            'memo' => $data['memo'] ?? $shipment->memo,
            'name' => $data['name'] ?? $shipment->name
        ]);

        $this->shipmentModel->update($id, $shipment);
    }

    public function deleteShipment($id)
    {
        $this->shipmentModel->db->transStart();

        try {
            // 調整庫存
            // 1. 使用 o_s_Id 找到相關訂單
            $orders = $this->orderModel->where('o_s_Id', $id)->findAll();

            // 2. 按 sgId 分組並統計數量
            $sgIdCounts = [];
            foreach ($orders as $order) {
                $sgId = $order->o_sg_Id;
                if (!isset($sgIdCounts[$sgId])) {
                    $sgIdCounts[$sgId] = 0;
                }
                $sgIdCounts[$sgId]++;
            }

            // 3. 找出每個 sgId 最新的產品並調整庫存
            foreach ($sgIdCounts as $sgId => $qty) {
                $products = $this->productModel->getBySGId($sgId);
                $product = !empty($products) ? end($products) : null;

                if ($product) {
                    // 增加庫存（取消出貨）
                    $this->productService->updateInventory($product->id, $qty, '取消出貨', InventoryLog::TYPE_IN);
                }
            }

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
     * @param object $params 包含 pIds 和 locationId 的參數物件
     * @return array 可出貨的會員列表
     */
    public function getShippableUsers($params): array
    {
        // 取得該據點底下的帳號需求
        $productIds = $params->pIds;

        if (empty($productIds) || !is_array($productIds)) {
            throw new Exception('請提供有效的產品ID陣列');
        }

        $locationId = $params->locationId;

        if (empty($locationId)) {
            throw new Exception('請提供有效的據點ID');
        }

        // 取得據點底下各帳號的商品需求
        $demands = $this->orderModel->getLocationAccountOrderDemands($locationId, $productIds);

        // 使用抽象方法檢查庫存並返回可出貨帳號
        return $this->filterItemsByInventory(
            $demands,
            $productIds,
            fn($item) => $item['demands'], // 取得需求列表
            fn($demand) => $demand['p_Id'], // 取得產品ID
            fn($demand) => $demand['p_qty'] // 取得需求數量
        );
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

    /**
     * 取得可出貨的據點列表
     *
     * @param array $pIds 紀念品ID陣列
     * @return array 可出貨的據點列表
     */
    public function getShippableLocations(array $pIds): array
    {
        // 取得各據點紀念品需求
        $locationDemands = $this->orderModel->getLocationOrderDemands($pIds);

        return $this->filterItemsByInventory(
            $locationDemands,
            $pIds,
            fn($item) => $item['demands'], // 取得需求列表
            fn($demand) => $demand['productId'], // 取得產品ID
            fn($demand) => $demand['qty'] // 取得需求數量
        );
    }

    /**
     * 檢查項目的庫存是否足夠並返回可出貨的項目
     *
     * @param array $items 需求項目列表
     * @param array $productIds 產品ID陣列
     * @param callable $getDemands 取得需求列表的回調函數
     * @param callable $getProductId 取得產品ID的回調函數
     * @param callable $getRequiredQty 取得需求數量的回調函數
     * @return array 庫存足夠的項目列表
     */
    private function filterItemsByInventory(
        array $items,
        array $productIds,
        callable $getDemands,
        callable $getProductId,
        callable $getRequiredQty
    ): array {
        // 取得產品庫存
        $productsInventory = $this->productModel->getInventoryByIds($productIds);

        $validItems = [];

        foreach ($items as $key => $item) {
            $canShip = true; // 預設該項目可以出貨
            $demands = $getDemands($item);

            // 檢查該項目的每個產品需求是否都有足夠庫存
            foreach ($demands as $demand) {
                $productId = $getProductId($demand);
                $requiredQty = $getRequiredQty($demand);
                $availableQty = $productsInventory[$productId] ?? 0;

                // 如果庫存不足，則標記為不可出貨
                if ($availableQty < $requiredQty) {
                    $canShip = false;
                    break; // 一旦發現有一個產品庫存不足，就跳出迴圈
                }
            }

            // 如果該項目的所有需求都能滿足，則加入有效項目列表
            if ($canShip) {
                $validItems[$key] = $item;
            }
        }

        return $validItems;
    }
}
