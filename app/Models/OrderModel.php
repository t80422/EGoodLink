<?php

namespace App\Models;

use App\Entities\Order;
use App\Entities\StockholderGift;
use CodeIgniter\Model;
use Exception;

class OrderModel extends Model
{
    protected $table            = 'orders';
    protected $primaryKey       = 'o_Id';
    protected $returnType       = Order::class;
    protected $allowedFields    = [
        'o_sg_Id',
        'o_sa_Id',
        'o_Status',
        'o_Memo',
        'o_s_Id',
        'o_Date',
        'o_has_LOA'
    ];

    // 使用 Order 實體中定義的狀態常數
    public const STATUS = Order::STATUS_NAMES;

    /**
     * 建立基礎查詢（共用）
     * 
     * @return \CodeIgniter\Database\BaseBuilder
     */
    protected function createBaseQuery()
    {
        return $this->builder('orders o')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->join('users u', 'u.u_Id = sa.sa_u_Id');
    }

    /**
     * 應用通用過濾條件
     * 
     * @param \CodeIgniter\Database\BaseBuilder $builder 查詢生成器
     * @param array $params 過濾參數
     * @return \CodeIgniter\Database\BaseBuilder
     */
    protected function applyCommonFilters($builder, array $params)
    {
        // 年分
        if (!empty($params['year'])) {
            $startDate = $params['year'] . '-01-01';
            $endDate = $params['year'] . '-12-31';
            $builder->where('sg_MeetingDate >=', $startDate)
                ->where('sg_MeetingDate <=', $endDate);
        }

        // 股票/關鍵字搜尋
        if (!empty($params['keyword'])) {
            $builder->groupStart()
                ->like('sg.sg_StockName', $params['keyword'])
                ->orLike('sg.sg_StockCode', $params['keyword'])
                ->orLike('u.u_Name', $params['keyword'])
                ->orLike('sa.sa_Name', $params['keyword'])
                ->groupEnd();
        }

        // 股票
        if (!empty($params['stock'])) {
            $builder->groupStart()
                ->like('sg.sg_StockCode', $params['stock'])
                ->orLike('sg.sg_StockName', $params['stock'])
                ->groupEnd();
        }

        return $builder;
    }

    /**
     * 取得列表
     *
     * @param array $params
     * @return array
     */
    public function getList($params = []): array
    {
        $builder = $this->createBaseQuery()
            ->select('
                o.o_Id,
                o.o_sg_Id,
                sg.sg_StockCode,
                sg.sg_StockName,
                sg.sg_MeetingDate,
                sg.sg_MeetingType,
                sa.sa_Name,
                o.o_Status,
                o.o_Memo,
                s.s_Number,
                p.p_Name
            ')
            ->join('shipments s', 's.s_Id = o.o_s_Id', 'left')
            ->join('products p', 'p.p_sg_Id = sg.sg_Id')
            ->where('u.u_Id', $params['userId']);

        $builder = $this->applyCommonFilters($builder, $params);

        // 狀態
        if (!empty($params['status'])) {
            $builder->where('o_Status', $params['status']);
        }

        // 繳交
        if (!empty($params['documentIds']) && is_array($params['documentIds'])) {
            $builder->join('document_combinations', 'document_combinations.dc_sg_Id = stockholder_gifts.sg_Id', 'left')
                ->join('documents', 'documents.d_Id = document_combinations.dc_d_Id', 'left')
                ->whereIn('documents.d_Id', $params['documentIds']);
        }

        // 代領截止日
        if (!empty($params['deadlineDateStart'])) {
            $builder->where('sg_DeadlineDate >=', $params['deadlineDateStart']);
        }

        if (!empty($params['deadlineDateEnd'])) {
            $builder->where('sg_DeadlineDate <=', $params['deadlineDateEnd']);
        }

        // 開會性質
        if (!empty($params['meetingType'])) {
            $builder->where('sg_MeetingType', $params['meetingType']);
        }

        // 市場別
        if (!empty($params['marketType'])) {
            $builder->where('sg_MarketType', $params['marketType']);
        }

        // 分頁
        $page = empty($params['page']) ? 1 : $params['page'];
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $builder->limit($limit, $offset);
        $total = $builder->countAllResults(false);
        $orders = $builder->get()->getResultArray();

        // 如果沒有訂單,直接返回空結果
        if (empty($orders)) {
            return [
                'items' => [],
                'total' => 0,
                'page' => $params['page'] ?? 1,
                'totalPages' => 0
            ];
        }

        $sgIds = array_unique(array_column($orders, 'o_sg_Id'));

        // 取得文件組合
        $docBuilder = $this->db->table('document_combinations')
            ->select('
            document_combinations.dc_sg_Id,
            document_combinations.dc_Sequence,
            documents.d_Name
        ')
            ->join('documents', 'documents.d_Id = document_combinations.dc_d_Id')
            ->whereIn('document_combinations.dc_sg_Id', $sgIds)
            ->orderBy('document_combinations.dc_Sequence', 'ASC');

        $docResults = $docBuilder->get()->getResultArray();

        // 整理文件資料
        $docMap = [];

        foreach ($docResults as $doc) {
            $sgId = $doc['dc_sg_Id'];
            $sequence = $doc['dc_Sequence'];

            if (!isset($docMap[$sgId][$sequence])) {
                $docMap[$sgId][$sequence] = [
                    'seq' => $sequence,
                    'docs' => []
                ];
            }
            $docMap[$sgId][$sequence]['docs'][] = $doc['d_Name'];
        }

        // 組合全部資料
        $processOrders = [];

        foreach ($orders as $order) {
            $sgId = $order['o_sg_Id'];
            $orderData = [
                'id' => $order['o_Id'],
                'stockCode' => $order['sg_StockCode'],
                'stockName' => $order['sg_StockName'],
                'meetingDate' => $order['sg_MeetingDate'],
                'meetingType' => StockholderGift::CODE_TABLES['meetingType'][$order['sg_MeetingType']] ?? "",
                'name' => $order['sa_Name'],
                'status' => Order::STATUS_NAMES[$order['o_Status']],
                'memo' => $order['o_Memo'],
                'shipmentNumber' => $order['s_Number'],
                'docCombine' => isset($docMap[$sgId]) ? array_values($docMap[$sgId]) : [],
                'productName' => $order['p_Name'] ?? '',
            ];
            $processOrders[] = $orderData;
        }

        return [
            'total' => $total,
            'page' => $page,
            'totalPages' => ceil($total / $limit),
            'items' => $processOrders
        ];
    }

    /**
     * 取得管理後台訂單列表
     *
     * @param array $params
     * @return array
     */
    public function getList_admin($params = [])
    {
        $builder = $this->createBaseQuery()
            ->select('
                o.o_Id orderId,
                o.o_Status status,
                sg.sg_StockCode stockCode,
                sg.sg_StockName stockName,
                sg.sg_MeetingType meetingType,
                u.u_Name userName,
                sa.sa_Name subAccountName
            ');

        $builder = $this->applyCommonFilters($builder, $params);

        // 分頁
        $page = empty($params['page']) ? 1 : (int)$params['page'];
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $builder->limit($limit, $offset);
        $total = $builder->countAllResults(false);
        $items = $builder->get()->getResultArray();

        // 格式化狀態顯示
        foreach ($items as &$item) {
            $item['status'] = Order::STATUS_NAMES[$item['status']];
            $item['meetingType'] = StockholderGift::CODE_TABLES['meetingType'][$item['meetingType']] ?? "";
        }

        return [
            'total' => $total,
            'page' => $page,
            'totalPages' => ceil($total / $limit),
            'items' => $items
        ];
    }

    public function getDetail(int $id): string
    {
        $data = $this->select('o_Memo')
            ->where('o_Id', $id)
            ->first();

        return $data->memo ?? '';
    }

    /**
     * 更新訂單為已出貨
     *
     * @param array $orderIds
     * @param integer $shipmentId
     * @return void
     */
    public function updatedToShipped(array $orderIds, int $shipmentId): bool
    {
        if (empty($orderIds)) {
            throw new Exception('沒有可出貨的訂單');
        }

        return $this->whereIn('o_Id', $orderIds)
            ->set([
                'o_Status' => Order::STATUS_SHIPPED,
                'o_s_Id' => $shipmentId
            ])
            ->update();
    }

    /**
     * 將取消出貨的委託轉回待出貨
     *
     * @param string $shipmentId 出貨編號
     * @return void
     */
    public function backToPending($shipmentId)
    {
        if (empty($shipmentId)) {
            throw new Exception('未提供 shipmentId');
        }

        $this->where('o_s_Id', $shipmentId)
            ->set('o_Status', Order::STATUS_PENDING)
            ->update();
    }

    public function batchSetPending(array $orderIds)
    {
        return $this->whereIn('o_Id', $orderIds)
            ->set('o_Status', Order::STATUS_PENDING)
            ->update();
    }

    /**
     * 取得指定用戶的產品摘要
     *
     * @param int $userId 用戶 ID
     * @param int|null $inputPage 頁碼
     * @return array {
     *     @type int       'total'       總紀念品種類數
     *     @type int       'page'        當前頁碼
     *     @type int       'totalPages'  總頁數
     *     @type array[]   'items'       本頁的紀念品清單
     * }
     */
    public function getProductSummaryByUserId(int $userId, ?int $inputPage = null): array
    {
        $builder = $this->builder('orders o')
            ->select('
                sg.sg_Id,
                sg.sg_StockCode,
                sg.sg_StockName,
                p.p_Name as productName,
                COUNT(*) as qty
            ')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('products p', 'p.p_sg_Id = sg.sg_Id')
            ->where([
                'sa.sa_u_Id' => $userId,
                'o.o_Status' => Order::STATUS_PENDING
            ])
            ->where('((sg.sg_LOA = 0) OR (sg.sg_LOA = 1 AND o.o_has_LOA = 1))')
            ->groupBy('sg.sg_Id, sg.sg_StockCode, sg.sg_StockName, p.p_Name')
            ->orderBy('sg.sg_StockCode', 'ASC');

        $total = $builder->countAllResults(false);
        $page = max(1, $inputPage ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $items = $builder->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $formattedItems = array_map(function ($item) {
            return [
                'stock' => $item['sg_StockCode'] . ' ' . $item['sg_StockName'],
                'productName' => $item['productName'],
                'qty' => (int)$item['qty']
            ];
        }, $items);

        return [
            'total' => $total,           // 總紀念品種類數
            'page' => $page,             // 當前頁碼
            'totalPages' => ceil($total / $limit),  // 總頁數
            'items' => $formattedItems   // 本頁的紀念品清單
        ];
    }

    /**
     * 批次新增且排除重複委託
     *
     * @param array $combos 包含 'sgId' 與 'saId' 的資料陣列
     * @param int   $status 訂單狀態
     * @return bool 是否成功
     */
    public function insertBatchUnique(array $combos)
    {
        // 取出所有傳入的 sgId 與 saId
        $sgIds = array_column($combos, 'sgId');
        $saIds = array_column($combos, 'saId');

        // 查詢已存在的訂單組合
        $existingRows = $this->builder()
            ->whereIn('o_sg_Id', $sgIds)
            ->whereIn('o_sa_Id', $saIds)
            ->select('o_sg_Id, o_sa_Id')
            ->get()
            ->getResultArray();

        // 建立存在組合的索引
        $existing = [];

        foreach ($existingRows as $row) {
            $existing[$row['o_sg_Id'] . '-' . $row['o_sa_Id']] = true;
        }

        // 準備批次資料
        $batchData = [];

        foreach ($combos as $item) {
            $sgId = $item['sgId'] ?? null;
            $saId = $item['saId'] ?? null;

            if (!$sgId || !$saId) {
                continue;
            }

            $key = $sgId . '-' . $saId;

            if (isset($existing[$key])) {
                continue;
            }
            $batchData[] = [
                'o_sg_Id'  => $sgId,
                'o_sa_Id'  => $saId
            ];
        }

        if (!empty($batchData)) {
            $this->insertBatch($batchData);
        }
    }

    /**
     * 取得多個股東會的委託人數
     *
     * @param array $sgIds 股東會 ID 陣列
     * @return array 以 sgId 為 key，委託人數為 value 的對應陣列
     */
    public function getEntrustCountsByStockholderGifts(array $sgIds): array
    {
        if (empty($sgIds)) {
            return [];
        }

        // 預先用 0 填充所有 sgId 的結果
        $map = array_fill_keys($sgIds, 0);

        $builder = $this->builder('orders o')
            ->select('o.o_sg_Id, COUNT(DISTINCT o.o_sa_Id) as total', false)
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->whereIn('o.o_sg_Id', $sgIds)
            ->where('o.o_Status', Order::STATUS_PENDING)
            ->where('((sg.sg_LOA = 0) OR (sg.sg_LOA = 1 AND o.o_has_LOA = 1))')
            ->groupBy('o.o_sg_Id');

        $results = $builder->get()->getResultArray();

        // 更新有委託數量的項目
        foreach ($results as $row) {
            $map[$row['o_sg_Id']] = (int)$row['total'];
        }

        return $map;
    }

    /**
     * 取得指定股東會的子帳號身分證字號列表
     *
     * @param int $sgId 股東會 ID
     * @return array 身分證字號 陣列
     */
    public function getIdCardNumsBySgId(int $sgId): array
    {
        if ($sgId <= 0) {
            return [];
        }

        return $this->builder('orders o')
            ->select('sa.sa_IdCardNum as idCardNum')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->where([
                'o.o_sg_Id' => $sgId,
                'o.o_Status' => Order::STATUS_PENDING
            ])
            ->where('((sg.sg_LOA = 0) OR (sg.sg_LOA = 1 AND o.o_has_LOA = 1))')
            ->orderBy('sa.sa_IdCardNum', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * 取得委託書委託列表
     *
     * @return array
     */
    public function getLOAOrders($params): array
    {
        $builder = $this->createBaseQuery()
            ->select('
                o.o_Id orderId,
                sg.sg_StockCode stockCode,
                sg.sg_StockName stockName,
                u.u_Name as accountName,
                sa.sa_Name as subAccountName,
                o.o_has_LOA as hasLOA
            ')
            ->where('sg.sg_LOA', true);

        $builder = $this->applyCommonFilters($builder, $params);

        // 分頁
        $page = empty($params['page']) ? 1 : $params['page'];
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $builder->limit($limit, $offset);
        $total = $builder->countAllResults(false);
        $results = $builder->get()->getResultArray();

        return [
            'total' => $total,
            'page' => $page,
            'totalPages' => ceil($total / $limit),
            'items' => $results
        ];
    }

    /**
     * 送出委託書確認
     *
     * @param array $data 包含訂單 ID 和 LOA 狀態的陣列，例如：[{"orderId": 1, "hasLOA": 0}, {"orderId": 2, "hasLOA": 1}]
     * @return bool 返回操作是否成功
     */
    public function submitLOAOrders(array $data): bool
    {
        if (empty($data)) {
            return true; // 沒有數據需要處理，視為成功
        }

        $success = true;

        foreach ($data as $item) {
            // 確保每個項目都包含 orderId 和 hasLOA
            if (!isset($item['orderId'], $item['hasLOA'])) {
                $success = false; // 標記為部分失敗
                continue;
            }

            $orderId = $item['orderId'];
            $hasLOA = (int) $item['hasLOA']; // 確保是整數，符合資料庫欄位類型

            // 假設您的訂單資料表中有一個欄位叫做 'has_loa'
            $updated = $this->update($orderId, ['o_has_LOA' => $hasLOA]);

            if (!$updated) {
                $success = false;
            }
        }

        return $success;
    }

    /**
     * 根據子帳號 ID 和股東會 ID 取得訂單
     *
     * @param int $saId 子帳號 ID
     * @param int $sgId 股東會 ID
     * @return Order|null 訂單實體或 null
     */
    public function getBySubAccountIdAndStockholderGiftId(int $saId, int $sgId): ?Order
    {
        return $this->where([
            'o_sa_Id' => $saId,
            'o_sg_Id' => $sgId
        ])->first();
    }

    /**
     * 批次設定為自行出貨
     *
     * @param array $orderIds 訂單 ID 陣列
     * @return bool 是否成功
     */
    public function batchSetSelfPickup(array $orderIds)
    {
        return $this->whereIn('o_Id', $orderIds)
            ->set('o_Status', Order::STATUS_SELF_PICKUP)
            ->update();
    }

    public function batchSetRepeatPickup(array $orderIds)
    {
        return $this->whereIn('o_Id', $orderIds)
            ->set('o_Status', Order::STATUS_REPEAT)
            ->update();
    }

    /**
     * 取得可出貨的訂單列表
     *
     * @param array $sgId 股東會 ID 陣列
     * @return array 可出貨訂單列表
     */
    public function getShippableOrdersBySGIdsAndUserId(array $sgIds, int $userId): array
    {
        return $this->builder('orders o')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->whereIn('sg.sg_Id', $sgIds)
            ->where([
                'sa.sa_u_Id' => $userId,
                'o.o_Status' => Order::STATUS_PENDING
            ])
            ->where('((sg.sg_LOA = 0) OR (sg.sg_LOA = 1 AND o.o_has_LOA = 1))')
            ->get()
            ->getResultArray();
    }

    /**
     * 取得據點的訂單需求
     *
     * @param array $pIds 產品編號陣列
     * @return array 據點需求列表
     */
    public function getLocationOrderDemands(array $pIds): array
    {
        if (empty($pIds)) {
            return [];
        }

        // 查詢據點需求統計
        $builder = $this->builder('orders o')
            ->select('
                u.u_l_Id,
                l.l_Name,
                sg.sg_StockName,
                p.p_Id,
                p.p_Name,
                COUNT(*) as qty
            ')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->join('users u', 'u.u_Id = sa.sa_u_Id')
            ->join('locations l', 'l.l_Id = u.u_l_Id')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('products p', 'p.p_sg_Id = sg.sg_Id')
            ->whereIn('p.p_Id', $pIds)
            ->where('o.o_Status', Order::STATUS_PENDING)
            ->where('((sg.sg_LOA = 0) OR (sg.sg_LOA = 1 AND o.o_has_LOA = 1))')
            ->groupBy('u.u_l_Id, l.l_Name, p.p_Id, p.p_Name')
            ->orderBy('u.u_l_Id', 'ASC')
            ->orderBy('p.p_Name', 'ASC');

        $results = $builder->get()->getResultArray();

        // 組織成所需的格式
        $locationDemands = [];

        foreach ($results as $row) {
            $locationId = $row['u_l_Id'];
            $qty = (int)$row['qty'];

            // 如果該據點還沒有記錄，建立新的據點記錄
            if (!isset($locationDemands[$locationId])) {
                $locationDemands[$locationId] = [
                    'locationName' => $row['l_Name'],
                    'demands' => []
                ];
            }

            // 新增產品需求
            $locationDemands[$locationId]['demands'][] = [
                'stockName' => $row['sg_StockName'],
                'productId' => $row['p_Id'],
                'productName' => $row['p_Name'],
                'qty' => $qty
            ];
        }

        // 轉換成陣列格式並返回
        return $locationDemands;
    }

    /**
     * 取得指定據點底下的帳號對商品的需求
     *
     * @param int $locationId 據點 ID
     * @param array $pIds 產品編號陣列 (必填)
     * @return array 據點帳號需求列表
     */
    public function getLocationAccountOrderDemands(int $locationId, array $pIds): array
    {
        if (empty($pIds)) {
            return [];
        }

        // 查詢據點帳號需求統計
        $builder = $this->builder('orders o')
            ->select('
                u.u_Id,
                u.u_Name,
                r.r_Name,
                sg.sg_StockName,
                p.p_Id,
                p.p_Name,
                COUNT(*) as qty
            ')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->join('users u', 'u.u_Id = sa.sa_u_Id')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('products p', 'p.p_sg_Id = sg.sg_Id')
            ->join('roles r', 'r.r_Id = u.u_r_Id')
            ->where('u.u_l_Id', $locationId)
            ->whereIn('p.p_Id', $pIds)
            ->where('o.o_Status', Order::STATUS_PENDING)
            ->where('((sg.sg_LOA = 0) OR (sg.sg_LOA = 1 AND o.o_has_LOA = 1))')
            ->groupBy('u.u_Id, u.u_Name, u.u_r_Id, sg.sg_StockName, p.p_Id, p.p_Name')
            ->orderBy('u.u_ParentId', 'ASC')
            ->orderBy('p.p_Name', 'ASC');

        $results = $builder->get()->getResultArray();

        // 組織成所需的格式
        $accountDemands = [];

        foreach ($results as $row) {
            $userId = $row['u_Id'];
            $qty = (int)$row['qty'];

            // 如果該帳號還沒有記錄，建立新的帳號記錄
            if (!isset($accountDemands[$userId])) {
                $accountDemands[$userId] = [
                    'u_Name' => $row['u_Name'],
                    'type' => $row['r_Name'],
                    'demands' => []
                ];
            }

            // 新增產品需求
            $accountDemands[$userId]['demands'][] = [
                'sg_StockName' => $row['sg_StockName'],
                'p_Id' => (int)$row['p_Id'],
                'p_Name' => $row['p_Name'],
                'p_qty' => $qty
            ];
        }

        // 轉換成陣列格式並返回
        return $accountDemands;
    }

    public function getShippabeleOrdersBySGIdsAndLocationId(array $sgIds, int $locationId): array
    {
        return $this->builder('orders o')
            ->select('
                o.*
            ')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->join('users u', 'u.u_Id = sa.sa_u_Id')
            ->whereIn('sg.sg_Id', $sgIds)
            ->where([
                'u.u_l_Id' => $locationId,
                'o.o_Status' => Order::STATUS_PENDING
            ])
            ->where('((sg.sg_LOA = 0) OR (sg.sg_LOA = 1 AND o.o_has_LOA = 1))')
            ->get()
            ->getResultArray();
    }

    public function getShippableOrdersBySGIdsAndGroupId(array $sgIds, int $groupId): array
    {
        return $this->builder('orders o')
            ->select('o.*')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->join('users u', 'u.u_Id = sa.sa_u_Id')
            ->whereIn('sg.sg_Id', $sgIds)
            ->where('o.o_Status', Order::STATUS_PENDING)
            ->groupStart()
            ->where('u.u_Id', $groupId)  // 群組帳號本身
            ->orWhere('u.u_ParentId', $groupId)  // 群組底下的帳號
            ->groupEnd()
            ->where('((sg.sg_LOA = 0) OR (sg.sg_LOA = 1 AND o.o_has_LOA = 1))')
            ->get()
            ->getResultArray();
    }

    public function getByShipmentId(int $shipmentId): array
    {
        return $this->builder('orders o')
            ->select('u.u_Name, sa.sa_Name, sg.sg_StockName, p.p_Name')
            ->join('sub_accounts sa', 'sa.sa_Id = o.o_sa_Id')
            ->join('users u', 'u.u_Id = sa.sa_u_Id')
            ->join('stockholder_gifts sg', 'sg.sg_Id = o.o_sg_Id')
            ->join('products p', 'p.p_sg_Id = sg.sg_Id AND p.p_Id = (SELECT MAX(p_Id) FROM products WHERE p_sg_Id = sg.sg_Id)')
            ->where('o_s_Id', $shipmentId)
            ->get()
            ->getResultArray();
    }
}
