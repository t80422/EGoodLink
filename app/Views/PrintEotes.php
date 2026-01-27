<?php
// 從 VoteStorageService 獲取的檔案路徑陣列
$pic_data = $filePaths ?? [];  // 如果 $filePaths 未定義則使用空陣列

$tablesPerPage = 8; // 每頁顯示 8 個表格
$totalTables = count($pic_data); // 使用實際的圖片數量
$pages = ceil($totalTables / $tablesPerPage); // 計算總頁數

for ($page = 1; $page <= $pages; $page++) {
    echo "<table border='0' style='width:100%; margin-bottom:10px;'>";
    for ($i = 0; $i < $tablesPerPage; $i = $i + 2) {
        $tableNumber = (($page - 1) * $tablesPerPage) + $i;
        if ($tableNumber > $totalTables) break; // 超過總數時停止

        $imgPath1 = $pic_data[$tableNumber] ?? '';
        $imgPath2 = $pic_data[$tableNumber + 1] ?? '';
        log_message('debug',$imgPath1);
        log_message('debug',$imgPath2);
        $td_height = "265";
        $height = "260";
        echo "<tr>";
        echo "<td style='height: {$td_height}px; overflow: hidden;width:50%;'>";
        if ($imgPath1) echo "<img style='transform: scale(1.2);position: relative; top: -10px;left:25px;' height='{$height}' src='" . base_url("index.php/api/show-votes/{$imgPath1}") . "'>";
        echo "</td>";
        echo "<td style='height: {$td_height}px; overflow: hidden;width:50%;'>";
        if ($imgPath2) echo "<img style='transform: scale(1.2);position: relative; top: -10px;left:25px;' height='{$height}' src='" . base_url("index.php/api/show-votes/{$imgPath2}") . "'>";
        echo "</td></tr>";
    }
    echo "</table>";
}
