<?php

namespace App\Models;

use App\Entities\Order;
use App\Entities\StockholderGift;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;
use PhpParser\Node\Expr\FuncCall;

/**
 * 股東會資訊
 */
class StockholderGiftsModel extends Model
{
    protected $table = 'stockholder_gifts';
    protected $primaryKey = 'sg_Id';
    protected $returnType = StockholderGift::class;
    protected $allowedFields = [
        'sg_StockCode',
        'sg_StockName',
        'sg_MeetingDate',
        'sg_MeetingType',
        'sg_StockPrice',
        'sg_PriceChange',
        'sg_LastBuyDate',
        'sg_DeadlineDate',
        'sg_MarketType',
        'sg_ServiceAgent',
        'sg_Phone',
        'sg_GiftStatus',
        'sg_VotingDateStart',
        'sg_VotingDateEnd',
        'sg_UpdatedAt',
        'sg_LOA',
        'sg_data_source',
    ];

    public function getList($params = [], string $context)
    {
        $builder = $this->buildBaseQuery();

        // 篩選條件
        $builder = $this->applyFilters($builder, $params, $context);

        // 排序
        $builder->orderBy('sg_UpdatedAt', 'DESC');

        // 計算總筆數
        $total = $builder->countAllResults(false);

        // 處理分頁
        $page = empty($params['page']) ? 1 : (int)$params['page'];
        $limit = 20;
        $totalpages = ceil($total / $limit);

        if ($page > $totalpages) {
            $page = 1;
        }

        $offset = ($page - 1) * $limit;


        // 取得分頁資料
        $items = $builder->limit($limit, $offset)
            ->get()
            ->getResult($this->returnType);

        return [
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalpages,
            'items' => $items,
        ];
    }

    public function getOptions()
    {
        $options = [];

        foreach (StockholderGift::CODE_TABLES as $type => $codeTable) {
            $options[$type] = array_map(function ($code, $name) {
                return [
                    'value' => $code,
                    'label' => $name
                ];
            }, array_keys($codeTable), array_values($codeTable));
        }

        return $options;
    }

    /**
     * 檢查重複的股號
     *
     * @param string $stockCode
     * @return boolean
     */
    public function checkDuplicateStockCode(string $stockCode, string $meetingDate): bool
    {
        $date = date('Y-m-d', strtotime($meetingDate));

        return $this->where([
            'sg_StockCode' => $stockCode,
            'sg_MeetingDate' => $date
        ])
            ->countAllResults() > 0;
    }

    /**
     * 檢查重複發布時間的股號
     *
     * @param string $stockCode
     * @return boolean
     */
    public function checkDuplicateStockCodeByPubDate(string $stockCode, string $pubDate): bool
    {
        $formattedPubDate = date('Y-m-d H:i:s', strtotime($pubDate));

        return $this->where([
            'sg_StockCode' => $stockCode,
            'sg_UpdatedAt >' => $formattedPubDate
        ])
            ->countAllResults() > 0;
    }

    public function getHistoricalGifts($stockCode)
    {
        $builder = $this->builder();
        $builder->select('
                stockholder_gifts.sg_Id,
                stockholder_gifts.sg_StockCode,
                stockholder_gifts.sg_StockName,
                stockholder_gifts.sg_MeetingDate,
                stockholder_gifts.sg_MeetingType,
                products.p_Name,
                products.p_Image
            ')
            ->join('products', 'products.p_sg_Id = stockholder_gifts.sg_Id', 'left')
            ->where('stockholder_gifts.sg_StockCode', $stockCode)
            ->orderBy('stockholder_gifts.sg_MeetingDate', 'DESC');

        return $builder->get()->getResultArray();
    }

    /**
     * 根據年份獲取股東會資訊
     *
     * @param int $year 年份
     * @return array 股東會資訊
     */
    public function getByYear(int $year): array
    {
        $builder = $this->builder();
        $startDate = $year . '-01-01';
        $endDate = $year . '-12-31';
        $builder->where('sg_MeetingDate >=', $startDate)
            ->where('sg_MeetingDate <=', $endDate);

        return $builder->get()->getResult($this->returnType);
    }

    /**
     * 取得每個股號的最新一筆股東會資料
     * 
     * @return array 每個股號的最新股東會資料
     */
    public function getNewestSG()
    {
        // 建立子查詢：找出每個股號的最新會議日期
        $subQuery = $this->db->table('stockholder_gifts')
            ->select('sg_StockCode, MAX(sg_MeetingDate) as max_date')
            ->groupBy('sg_StockCode');
        
        // 主查詢：JOIN 子查詢取得完整資料
        $builder = $this->builder();
        $builder->select('stockholder_gifts.*')
            ->join(
                "({$subQuery->getCompiledSelect()}) as latest",
                'stockholder_gifts.sg_StockCode = latest.sg_StockCode 
                 AND stockholder_gifts.sg_MeetingDate = latest.max_date',
                'inner'
            );
        
        return $builder->get()->getResult($this->returnType);
    }

    public function getByCodeAndMeetingDate($stockCode, $meetingDate)
    {
        return $this->where([
            'sg_StockCode' => $stockCode,
            'sg_MeetingDate' => $meetingDate
        ])->first();
    }

    /**
     * 套用篩選條件
     *
     * @param [type] $builder
     * @param [type] $params
     * @return BaseBuilder
     */
    private function applyFilters($builder, $params, string $context): BaseBuilder
    {
        // 前後台
        if ($context === 'frontend') {
            $builder->where('sg_GiftStatus !=', StockholderGift::GIFT_STATUS_NONE);
        }

        // 年度
        if (!empty($params['year'])) {
            $startDate = $params['year'] . '-01-01';
            $endDate = $params['year'] . '-12-31';
            $builder->where('sg_MeetingDate >=', $startDate)
                ->where('sg_MeetingDate <=', $endDate);
        }

        // 關鍵字
        if (!empty($params['keyword'])) {
            $builder->groupStart()
                ->like('sg_StockName', $params['keyword'])
                ->orlike('sg_StockCode', $params['keyword'])
                ->orlike('p_Name', $params['keyword'])
                ->groupEnd();
        }

        // 更新日期
        if (!empty($params['updateDateStart'])) {
            $builder->where('sg_UpdatedAt >=', $params['updateDateStart']);
        }

        if (!empty($params['updateDateEnd'])) {
            $builder->where('sg_UpdatedAt <=', $params['updateDateEnd']);
        }

        // 最後買進日
        if (!empty($params['lastBuyDateStart'])) {
            $builder->where('sg_LastBuyDate >=', $params['lastBuyDateStart']);
        }

        if (!empty($params['lastBuyDateEnd'])) {
            $builder->where('sg_LastBuyDate <=', $params['lastBuyDateEnd']);
        }

        // 代領截止日
        if (!empty($params['deadlineDateStart'])) {
            $builder->where('sg_DeadlineDate >=', $params['deadlineDateStart']);
        }

        if (!empty($params['deadlineDateEnd'])) {
            $builder->where('sg_DeadlineDate <=', $params['deadlineDateEnd']);
        }

        // 紀念品狀態
        if (!empty($params['giftStatus'])) {
            $builder->where('sg_GiftStatus', $params['giftStatus']);
        }

        // 開會性質
        if (isset($params['meetingType']) && $params['meetingType'] !== '') {
            $builder->where('sg_MeetingType', $params['meetingType']);
        }

        // 市場類別
        if (!empty($params['marketType'])) {
            $builder->where('sg_MarketType', $params['marketType']);
        }

        // 文件
        if (!empty($params['documentIds']) && is_array($params['documentIds'])) {
            $builder = $this->applyDocFilters($builder, $params['documentIds']);
        }

        return $builder;
    }

    private function applyDocFilters($builder, $docIds)
    {
        if (empty($docIds) || !is_array($docIds)) {
            return $builder;
        }

        $subQuery = $this->db->table('document_combination_details dcd')
            ->select('dc.dc_sg_Id')
            ->join('document_combinations dc', 'dc.dc_Id = dcd.dcd_dc_Id')
            ->whereIn('dcd.dcd_d_Id', $docIds)
            ->groupBy('dc.dc_sg_Id')
            ->having('COUNT(DISTINCT dcd.dcd_d_Id) = ' . count($docIds));

        return $builder->whereIn('sg_Id', $subQuery);
    }

    private function buildBaseQuery(): BaseBuilder
    {
        $builder = $this->builder();

        // 建立子查詢來獲取最新的紀念品
        $latestProduct = $this->db->table('products')
            ->select('p_sg_Id, MAX(p_Id) as latest_p_Id')
            ->groupBy('p_sg_Id');

        // 基本的 SELECT 和 JOIN
        return $builder->select('
                stockholder_gifts.*,
                p.p_Name,
                p.p_Image')
            ->join(
                "({$latestProduct->getCompiledSelect()}) as latest",
                'latest.p_sg_Id = stockholder_gifts.sg_Id',
                'left'
            )
            ->join(
                'products p',
                'p.p_sg_Id = latest.p_sg_Id AND p.p_Id = latest.latest_p_Id',
                'left'
            );
    }

    /**
     * 根據股票代碼列表獲取股東會信息
     *
     * @param array $stockCodes 股票代碼列表
     * @return array 股東會信息
     */
    public function findByStockCodes(array $stockCodes): array
    {
        if (empty($stockCodes)) {
            return [];
        }

        return $this->whereIn('sg_StockCode', $stockCodes)->findAll();
    }

    /**
     * 獲取當前日期在有效投票期間內且有發放紀念品的股東會
     * 
     * @return array 股東會列表
     */
    public function getActiveStockholderGifts(): array
    {
        $today = date('Y-m-d');
        //第一階段橘色 '1314','3543','1605','1708','3466','3324','3163','3290','1103'
        //第二階段綠色 '2102','5315','6810','6618','5202','3441','8487','6461','8249','6204','3122','1563','6578','2489','9935'
        //第三階段藍色 '4121','6799','2342','2442','1316','2241','3029','4743','1416','1417','2363',
        //				'3321','5438','6477','8271','3715','2420','6015','1584','2547','5536','6270',
        //'3027','3338','4754','6494','6532','8227','4939','5328','6416','3706','4303','6235','6657',
        //'4114','4162','2375','2337','3169','1733','2465','3363','4543','6266','1338','3035','2889',
        //'6443','1760','6151','1219','1513','1609','6231','6486','4109','8096'


        return $this->where('sg_VotingDateStart <=', $today)
            ->where('sg_VotingDateEnd >=', $today)
            ->where('sg_GiftStatus >=', 2)
            /*
			->whereIn(
                'sg_StockCode',
                [
'1201','1203','1217','1220','1225','1517','1540','1570','1591','1737',
'1786','2014','2206','2208','2355','2374','2380','2406','2460','2537',
'2734','2887','2888','2911','2929','3011','3018','3025','3041','3043','3051',
'3060','3078','3128','3230','3312','3325','3373','3390','3419','3455',
'3484','3520','3537','3546','3552','3593','3605','3607','3615','3625',
'3627','3645','3693','3711','4104','4142','4174','4513','4540','4564',
'4590','4712','4721','4804','4908','4909','4971','4976','4979','4999',
'5014','5460','5488','5521','5608','5863','5905','6138','6148','6160',
'6169','6180','6182','6186','6216','6261','6419','6426','6462','6492',
'6547','6586','6672','6727','6786','6793','6876','6885','7719','7769',
'8054','8071','8104','8358','8436','9902','9914'
                ]
            )*/
            ->findAll();
    }

    /**
     * 取得有尚未出貨委託的股東會列表
     *
     * @param array $params 額外的過濾參數
     * @return array 股東會列表，包含紀念品名稱
     */
    public function getStockWithPendingOrders($params = [])
    {
        // 首先取得基本查詢
        $latestProduct = $this->db->table('products')
            ->select('p_sg_Id, MAX(p_Id) as latest_p_Id')
            ->groupBy('p_sg_Id');

        // 重新建立查詢，只選擇我們需要的欄位
        $builder = $this->builder()
            ->select('
                stockholder_gifts.sg_Id,
                stockholder_gifts.sg_StockCode,
                stockholder_gifts.sg_StockName,
                p.p_Id,
                p.p_Name,
                p.p_qty,
            ')
            ->join(
                "({$latestProduct->getCompiledSelect()}) as latest",
                'latest.p_sg_Id = stockholder_gifts.sg_Id',
                'left'
            )
            ->join(
                'products p',
                'p.p_sg_Id = latest.p_sg_Id AND p.p_Id = latest.latest_p_Id',
                'left'
            )
            ->join('orders o', 'o.o_sg_Id = stockholder_gifts.sg_Id')
            ->where([
                'o.o_Status' => Order::STATUS_PENDING,
                'p.p_qty >' => 0,
            ]);

        // $year = date('Y');
        // $startDate = $year . '-01-01';
        // $endDate = $year . '-12-31';
        // $builder->where('sg_MeetingDate >=', $startDate)
        //     ->where('sg_MeetingDate <=', $endDate);

        $builder->groupBy('stockholder_gifts.sg_Id');

        if (!empty($params['keyword'])) {
            $builder->groupStart()
                ->like('sg_StockName', $params['keyword'])
                ->orlike('sg_StockCode', $params['keyword'])
                ->orlike('p_Name', $params['keyword'])
                ->groupEnd();
        }

        // 計算總筆數
        $total = $builder->countAllResults(false);

        // 處理分頁
        $page = empty($params['page']) ? 1 : (int)$params['page'];
        $limit =  50;
        $totalPages = ceil($total / $limit);

        if ($page > $totalPages && $totalPages > 0) {
            $page = 1;
        }

        $offset = ($page - 1) * $limit;

        // 取得分頁資料
        $items = $builder->limit($limit, $offset)
            ->get()
            ->getResult();
        return [
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'items' => $items,
        ];
    }

    public function getOrderable()
    {
        $builder = $this->builder();
        $year = date('Y');
        $startDate = $year . '-01-01';
        $endDate = $year . '-12-31';
        $today = date('Y-m-d');
        $builder->where('sg_MeetingDate >=', $startDate)
            ->where('sg_MeetingDate <=', $endDate)
            ->where('sg_deadlineDate >=', $today)
            ->where('sg_VotingDateStart <=', $today)
            ->where('sg_GiftStatus >=', 2);

        return $builder->get()->getResult($this->returnType);
    }

    public function getByProductIds(array $productIds): array
    {
        $builder = $this->builder();
        $builder->select('stockholder_gifts.*')
            ->join('products p', 'p.p_sg_Id = stockholder_gifts.sg_Id')
            ->whereIn('p.p_Id', $productIds);

        return $builder->get()->getResult();
    }
}
