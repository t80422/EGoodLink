<?php
/*
* Change the value of $password if you have set a password on the root userid
* Change NULL to port number to use DBMS other than the default using port 3306
*
*/

$user = 'egolink';
$password = 'egolink'; //To be completed if you have set a password to root
$database = 'e_go_link'; //To be completed to connect to a database. The database must exist.
$port = NULL; //Default must be NULL to use default port
$mysqli = new mysqli('192.168.168.17', $user, $password, $database, $port);
$mysqli->set_charset("utf8mb4"); // 設定字符集為 utf8mb4

if ($mysqli->connect_error) {
	die('Connect Error (' . $mysqli->connect_errno . ') '
		. $mysqli->connect_error);
}
echo '<p>Connection OK ' . $mysqli->host_info . '</p>';
echo '<p>Server ' . $mysqli->server_info . '</p>';
echo '<p>Initial charset: ' . $mysqli->character_set_name() . '</p>';

$row = 1;
$handle = fopen(WRITEPATH . "uploads/csv/egoodlink.csv", "r");

while (($line = fgets($handle)) != false) {
	try {
		$data = explode(",", $line); // 以逗號分割
		//	stockholder_gifts	股東會
		//	products			紀念品	

		$sg_MeetingDate = "2025/" . $data[2];
		if ($data[0] == "") {
			$data[0] = $data[3];
		}

		$search="SELECT * FROM `stockholder_gifts` WHERE `sg_StockCode` = '$data[0]' AND `sg_MeetingDate` = '$sg_MeetingDate';";
		$result = $mysqli->query($search);

		if ($result->num_rows > 0) {
			$deleteSQL = "DELETE FROM `stockholder_gifts` WHERE `sg_StockCode` = '$data[0]' AND `sg_MeetingDate` = '$sg_MeetingDate'";
			$mysqli->query($deleteSQL);
		}

		$sql = "INSERT INTO `stockholder_gifts` (`sg_Id`,`sg_StockCode`, `sg_StockName`, `sg_MeetingType`,`sg_MeetingDate`,`sg_GiftStatus`,`sg_VotingDateStart`,`sg_VotingDateEnd`) 
								  VALUES (NULL,       '$data[0]',     '$data[1]',               '$data[3]','$sg_MeetingDate','3','$data[5]','$data[6]');";
		// 執行 SQL 語句
		if ($mysqli->query($sql) === TRUE) {
			echo $mysqli->insert_id;
			$sql2 = "INSERT INTO `products` (`p_Id`,`p_sg_Id`, `p_Name`) 
								VALUES (NULL,       '$mysqli->insert_id',     '$data[4]');";
			$mysqli->query($sql2);
		} else {
			print_r($data);
			echo "錯誤：" . $sql . "<br>" . $mysqli->error;
		}	
	} catch (Exception $e) {
		continue;
	}
}
fclose($handle);
$mysqli->close();
