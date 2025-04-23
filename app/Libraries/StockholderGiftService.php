<?php

namespace App\Libraries;

use App\Entities\StockholderGift;
use App\Models\DocumentModel;
use App\Models\StockholderGiftsModel;
use Config\Services;
use Exception;
use App\Models\OrderModel;

class StockholderGiftService
{
    private $sgModel;
    private $docModel;
    private $docSer;
    private $msSer;
    private $productSer;
    private $orderModel;

    public function __construct(
        $sgModel = null, 
        $docModel = null, 
        $docSer = null, 
        $msSer = null, 
        $productSer = null,
        $orderModel = null
    ) {
        $this->sgModel = $sgModel ?? new StockholderGiftsModel();
        $this->docModel = $docModel ?? new DocumentModel();
        $this->docSer = $docSer ?? new DocumentService();
        $this->msSer = $msSer ?? new MOPSScraperService();
        $this->productSer = $productSer ?? new ProductService();
        $this->orderModel = $orderModel ?? new OrderModel();
    }

    /**
     * 取得股東會紀念品列表，連同相關的文件組合
     *
     * @param array $params 查詢參數
     * @return array 包含分頁資訊和格式化的股東會紀念品列表
     */
    public function getList(array $params = [],string $context): array
    {
        // 從模型取得原始列表資料
        $datas = $this->sgModel->getList($params,$context);

        // 如果沒有資料，直接返回
        if (empty($datas['items'])) {
            return $datas;
        }

        // 提取所有項目的 ID
        $allIds = array_column($datas['items'], 'id');
        
        // 新增：取得各股東會的委託人數
        $entrustCounts = $this->orderModel->getEntrustCountsByStockholderGifts($allIds);

        // 一次性獲取所有相關的文件組合
        $documentCombinations = $this->docModel->getDocCombinsBySGIds($allIds);
        
        // 對每個項目進行格式化處理，同時加入委託人數
        $formatItems = array_map(
            function(StockholderGift $item) use ($documentCombinations, $entrustCounts) {
                $row = $item->formatForList($documentCombinations);
                $row['entrustCount'] = $entrustCounts[$item->id] ?? 0;
                return $row;
            },
            $datas['items']
        );

        // 用格式化後的資料替換原始資料
        $datas['items'] = $formatItems;

        return $datas;
    }

    /**
     * 取得股東會紀念品詳細資訊
     *
     * @param int $id 股東會紀念品ID
     * @return array 股東會紀念品詳細資訊和相關文件組合
     * @throws Exception 當找不到對應ID的紀念品時
     */
    public function getDetail(int $id): array
    {
        // 查詢指定ID的股東會紀念品
        $data = $this->sgModel->find($id);

        if (!$data) {
            throw new Exception('找不到對象');
        }

        // 獲取相關的文件組合
        $allCombinations = $this->docModel->getDocCombinsBySGIds([$id]);
        
        // 格式化詳細資訊
        $result = $data->formatForDetail();
        
        // 添加文件組合資訊
        $result['documentCombinations'][] = $allCombinations[$id] ?? null;

        return $result;
    }

    /**
     * 取得股東會資訊選單
     *
     * @return array 格式化後的選單資料
     */
    public function getSGOptions(): array
    {
        // 獲取當年的股東會資訊
        $datas = $this->sgModel->getByYear(date("Y"));

        // 將每項資料格式化為選單選項格式
        return array_map(
            fn(StockholderGift $data) => $data->formatforOption(),
            $datas
        );
    }

    /**
     * 取得文件選項清單
     *
     * @return array 文件選單選項
     */
    public function getDocumentOptions(): array
    {
        return $this->docSer->getOptions();
    }

    /**
     * 更新股東會紀念品資訊及相關文件組合
     *
     * @param int $id 股東會紀念品ID
     * @param array $data 要更新的資料
     * @param array|null $combinations 文件組合資料，若為 null 則不更新文件組合
     * @return bool 更新是否成功
     * @throws Exception 更新失敗時拋出異常
     */
    public function updateStockholderGift(int $id, array $data, ?array $combinations = null): bool
    {
        // 開始資料庫事務
        $this->sgModel->transStart();

        try {
            // 查詢股東會紀念品資料
            $sgData = $this->sgModel->find($id);

            if (!$sgData) {
                throw new Exception('找不到對象');
            }

            // 更新基本資料
            $sgData->fill($data);
            $sgData->updatedAt = date('Y-m-d H:i:s');

            // 嘗試更新股東會紀念品資料
            if (!$this->sgModel->update($id, $sgData)) {
                $errors = $this->sgModel->errors();
                throw new Exception('更新股東會資訊失敗: ' . implode(', ', $errors));
            }

            // 只有當 $combinations 不為 null 時才處理文件組合
            if ($combinations !== null) {
                // 刪除現有的文件組合
                $this->docModel->deleteCombinations($id);

                // 如果有新的組合資料，則創建新的文件組合
                if (!empty($combinations) && is_array($combinations)) {
                    $this->docModel->createCombinations($id, $combinations);
                }
            }

            // 提交事務
            $this->sgModel->transComplete();
            return true;
        } catch (Exception $e) {
            // 發生異常時回滾事務
            $this->sgModel->transRollback();
            throw $e; // 重新拋出異常，讓上層處理
        }
    }

    /**
     * 取得股東會資訊
     *
     * @return void
     */
    // public function getStockholderInfos()
    // {
    //     try {
    //         $rssItems = $this->msSer->ProcessRSSData();
    //         $result = [];
    //         $limit = 20;
    //         $count = 0;

    //         foreach ($rssItems as $item) {
    //             // 檢查該股票是否重複
    //             if ($this->sgModel->checkDuplicateStockCodeByPubDate($item['stockCode'], $item['pubDate'])) {
    //                 continue;
    //             }

    //             if ($count == $limit) {
    //                 break;
    //             }

    //             $meetingDetail = $this->msSer->fetchStockholderMeetingDetail($item['link']);
    //             $result[] = array_merge($item, $meetingDetail);

    //             $count++;
    //         }

    //         return $result;
    //     } catch (Exception $e) {
    //         throw $e;
    //     }
    // }

    public function getStockholderInfos()
    {
        try {
            ini_set('max_execution_time', '300'); //300 seconds = 5 minutes  防止腳本因長時間運行而被伺服器強行中止。

            $rssItems = $this->msSer->ProcessRSSData();

            foreach ($rssItems as $item) {
                // 過濾已抓取的資料
                if ($this->sgModel->checkDuplicateStockCodeByPubDate($item['stockCode'], $item['pubDate'])) {
                    continue;
                }

                // 取得詳細資訊
                $meetingDetail = $this->msSer->fetchStockholderMeetingDetail($item['link']);
                usleep(500000);

                $result = array_merge($item, $meetingDetail);

                // 防止抓到空資料
                if (empty($result['meetingDate'])) {
                    throw new Exception('網頁訪問抓取資料時出現錯誤');
                }

                // 檢查重複
                if ($this->sgModel->checkDuplicateStockCode($result['stockCode'], $result['meetingDate'])) {
                    continue;
                }

                $this->updateInfo($result);
            }
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function updateInfo($data)
    {
        try {
            // 找出該股票
            $stockCode = $data['stockCode'];
            $meetingDate = $data['meetingDate'];

            $stock = $this->sgModel->getByCodeAndMeetingDate($stockCode, $meetingDate);

            if (!$stock) {
                $stock = new StockholderGift();
            }

            $stock->fill((array)$data);
            $stockId = null;

            // 如果有找到就更新
            if ($stock->id) {
                $stockId = $stock->id;
                $stock->updatedAt = date('Y-m-d H:i:s');
                $this->sgModel->update($stockId, $stock);
            } else { // 沒找到就新增
                $stockId = $this->sgModel->insert($stock);
            }

            // 處理紀念品
            if ($data['giftName']) {
                $productData = [
                    'sgId' => $stockId,
                    'name' => $data['giftName']
                ];
                $userId = Services::auth()->getUser()->id;
                $product = $this->productSer->getBySgIdAndProductName($stockId, $data['giftName']);

                if (!$product) {
                    $this->productSer->createProduct($productData, null, $userId);
                }
            }
        } catch (Exception $e) {
            throw $e;
        }
    }
}
