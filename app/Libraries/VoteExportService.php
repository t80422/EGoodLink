<?php

namespace App\Libraries;

use App\Models\OrderModel;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;
use Exception;

class VoteExportService
{
    /** @var OrderModel */
    protected $orderModel;

    public function __construct(
        ?OrderModel $orderModel = null
    ) {
        $this->orderModel = $orderModel ?? new OrderModel();
    }

    /**
     * 生成包含投票圖片的 Word 文件並傳輸下載
     *
     * @param int $sgId 股東會ID
     * @throws Exception
     */
    public function exportVotesToWord(int $sgId)
    {
        if ($sgId <= 0) {
            throw new Exception('未提供有效的股東會ID');
        }

        // 從模型取得投票電投單條目
        $entries = $this->orderModel->getVoteEntriesBySgId($sgId);

        if (empty($entries)) {
            throw new Exception('找不到對應的委託資料');
        }

        // 生成對應的檔名與路徑
        $fileNames = $this->generateFileNamesFromEntries($entries);
        $filePaths = $this->getExistingFilePaths($fileNames);

        log_message('info', 'filePaths: ' . json_encode($filePaths));
        if (empty($filePaths)) {
            throw new Exception('未找到任何投票圖片');
        }

        // 初始化 PHPWord
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        foreach ($filePaths as $path) {
            $section->addImage($path, [
                'width' => 600,
                'height' => 800,
                'alignment' => Jc::CENTER
            ]);
            $section->addPageBreak();
        }

        // 生成暫存檔並輸出
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $tempFile = tempnam(sys_get_temp_dir(), 'vote_') . '.docx';
        $writer->save($tempFile);

        // HTTP 標頭與下載
        header('Content-Description: File Transfer');
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="votes_' . $sgId . '.docx"');
        header('Content-Transfer-Encoding: binary');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');

        readfile($tempFile);
        unlink($tempFile);
        exit;
    }

    /**
     * 生成檔名：{meetingDate}_{stockCode}_{idCardNum}.jpg
     */
    private function generateFileName(string $meetingDate, string $stockCode, string $idCardNum): string
    {
        return sprintf('%s_%s_%s.jpg', $meetingDate, $stockCode, $idCardNum);
    }

    /**
     * 批次生成檔名陣列
     * @param array $entries 每筆 entry 包含 meetingDate, stockCode, idCardNum
     * @return string[]
     */
    private function generateFileNamesFromEntries(array $entries): array
    {
        return array_map(function ($item) {
            return $this->generateFileName(
                $item['meetingDate'],
                $item['stockCode'],
                $item['idCardNum']
            );
        }, $entries);
    }

    /**
     * 取得存在的檔案路徑列表
     * @param string[] $fileNames
     * @return string[]
     */
    private function getExistingFilePaths(array $fileNames): array
    {
        $paths = [];
        foreach ($fileNames as $name) {
            $file = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'votes' . DIRECTORY_SEPARATOR . $name;
            if (file_exists($file)) {
                $paths[] = $file;
            }
        }
        return $paths;
    }
}
