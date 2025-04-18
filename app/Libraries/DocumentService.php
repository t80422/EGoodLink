<?php

namespace App\Libraries;

use App\Models\DocumentModel;
use App\Models\SubAccountModel;
use App\Entities\Document;

class DocumentService
{
    private $docModel;
    private $saModel;

    private const DOCUMENT_FIELD_MAPPING = [
        6 => 'idCard',         // 身份證
        7 => 'drivingLicense', // 駕照
        8 => 'hic',           // 健保卡
        9 => 'hrt',           // 戶籍謄本
        10 => 'hc',            // 戶口名簿
        13 => ''
    ];

    public function __construct()
    {
        $this->docModel = new DocumentModel();
        $this->saModel = new SubAccountModel();
    }

    /**
     * 取得所有文件選項列表，供前端下拉或表單選擇。
     *
     * @return array 每筆 Document 轉換後的選項陣列，包含 value 與 label
     */
    public function getOptions(): array
    {
        $datas = $this->docModel->findAll();

        return array_map(function (Document $data) {
            return $data->formatForOption();
        }, $datas);
    }

    /**
     * 取得子帳號在各文件組合中的完成狀態。
     *
     * @param int $saId 子帳號 ID
     * @param int $sgId 股東會 ID
     * @return array 回傳所有組合的文件狀態，每組含 docName 與 has
     */
    public function getDocCombinationStatuses(int $saId, int $sgId): array
    {
        // 取得子帳號資料
        $subAcc = $this->saModel->find($saId);

        if (!$subAcc) {
            return [];
        }

        $subArr   = $subAcc->toArray();

        // 取得該股東會的所有文件組合
        $combins  = $this->docModel->getDocCombinsBySGIds([$sgId])[$sgId] ?? [];

        $results = [];

        foreach ($combins as $comb) {
            $statuses = [];

            foreach ($comb['documentIds'] as $index => $docId) {
                // 檢查該文件是否已完成
                $field = self::DOCUMENT_FIELD_MAPPING[$docId] ?? null;
                $has   = $field && isset($subArr[$field]) && $subArr[$field] === '1';
                
                // 取文件名稱
                $docName = $comb['documents'][$index] ?? "未知文件({$docId})";
                $statuses[] = ['docName' => $docName, 'has' => $has];
            }

            $results[] = $statuses;
        }
        return $results;
    }
}
