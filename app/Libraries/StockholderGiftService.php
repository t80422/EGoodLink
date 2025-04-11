<?php

namespace App\Libraries;

use App\Entities\StockholderGift;
use App\Models\DocumentModel;
use App\Models\StockholderGiftsModel;
use Config\Services;
use Exception;

class StockholderGiftService
{
    private $sgModel;
    private $docModel;
    private $docSer;
    private $msSer;
    private $productSer;

    public function __construct()
    {
        $this->sgModel = new StockholderGiftsModel();
        $this->docModel = new DocumentModel();
        $this->docSer = new DocumentService();
        $this->msSer = new MOPSScraperService();
        $this->productSer = new ProductService();
    }

    public function getList(array $params = [])
    {
        $datas = $this->sgModel->getList($params);

        if (empty($datas['items'])) {
            return $datas;
        }

        $allIds = array_column($datas['items'], 'id');
        $documentCombinations = $this->docModel->getDocCombinsBySGIds($allIds);
        $formatItems = array_map(
            fn(StockholderGift $item) => $item->formatForList($documentCombinations),
            $datas['items']
        );

        $datas['items'] = $formatItems;

        return $datas;
    }

    public function getDetail(int $id): array
    {
        $data = $this->sgModel->find($id);

        if (!$data) {
            throw new Exception('找不到對象');
        }

        $allCombinations = $this->docModel->getDocCombinsBySGIds([$id]);
        $result = $data->formatForDetail();
        $result['documentCombinations'][] = $allCombinations[$id] ?? null;

        return $result;
    }

    /**
     * 取得股東會資訊選單
     *
     * @return array
     */
    public function getSGOptions(): array
    {
        $datas = $this->sgModel->getByYear(date("Y"));

        return array_map(function (StockholderGift $data) {
            return $data->formatforOption();
        }, $datas);
    }

    public function getDocumentOptions(): array
    {
        return $this->docSer->getOptions();
    }

    public function updateStockholderGift(int $id, array $data, ?array $combinations = null): bool
    {
        $this->sgModel->transStart();

        try {
            $sgData = $this->sgModel->find($id);

            if (!$sgData) {
                throw new Exception('找不到對象');
            }

            $sgData->fill($data);
            $sgData->updatedAt = date('Y-m-d H:i:s');

            if (!$this->sgModel->update($id, $sgData)) {
                $errors = $this->sgModel->errors();
                throw new Exception('更新股東會資訊失敗: ' . implode(', ', $errors));
            }

            // 如果提供了文件組合資料，則處理文件組合
            if ($combinations !== null) {
                // 刪除舊的文件組合
                $this->docModel->deleteCombinations($id);

                // 如果有新的組合，創建它們
                if (!empty($combinations) && is_array($combinations)) {
                    $this->docModel->createCombinations($id, $combinations);
                }
            }

            $this->sgModel->transComplete();
            return true;
        } catch (Exception $e) {
            $this->sgModel->transRollback();
            throw $e;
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
