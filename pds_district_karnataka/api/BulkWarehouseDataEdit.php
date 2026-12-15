<?php
require('../util/Connection.php');
require('../structures/Warehouse.php');
require('../util/SessionFunction.php');
require('../util/Logger.php');
require('../structures/Login.php');
ini_set('max_execution_time', 3000);
require('../util/Security.php');
require ('../util/Encryption.php');
$nonceValue = 'nonce_value';

if(!SessionCheck()){
	return;
}

require('Header.php');

$mapData = [
    "District" => "district",
    "Taluka" => "taluka",
    "Name of Warehouse" => "name",
    "Warehouse ID" => "id",
    "Motorable/Non-Motorable" => "type",
    "Warehouse Type" => "warehousetype",
    "Latitude" => "latitude",
    "Longitude" => "longitude",
    "Storage" => "storage",
    "ragi" => "ragi",
    "jowar" => "jowar",
	"Active/Not-Active" => "active"
];

// Reverse mapping
$reverseMapData = array_flip($mapData);

$person = new Login;
$person->setUsername($_POST["username"]);
$Encryption = new Encryption();
$person->setPassword($Encryption->decrypt($_POST["password"], $nonceValue));

if($_SESSION['district_user']!=$person->getUsername()){
	echo "User is logged in with different username and password";
	return;
}

$query = "SELECT * FROM login WHERE username='".$person->getUsername()."'";
$result = mysqli_query($con,$query);
$row = mysqli_fetch_assoc($result);

$dbHashedPassword = $row['password'];
if(password_verify($person->getPassword(), $dbHashedPassword)){
$districts = [];
$query = "SELECT name FROM districts WHERE 1";
$result = mysqli_query($con,$query);
$numrows = mysqli_num_rows($result);
if($numrows>0){
	while($row=mysqli_fetch_assoc($result)){
		if(strtolower($row["name"])==strtolower($_SESSION["district_district"])){
			array_push($districts,$row["name"]);
		}
	}
}

function formatName($name) {
	$name = preg_replace('/[^a-zA-Z0-9_ ]/', '', $name);
    $name = ucwords(strtolower($name));
    return trim($name);
}

function isValidCoordinate($value, $coordinateType) {
    // Check if the value is a number and not a string
    if (!is_numeric($value)) {
        return false;
    }
	
    // Convert the value to a float
    $coordinate = floatval($value);

    // Check if it's latitude or longitude and validate within the range
    switch ($coordinateType) {
        case 'latitude':
            return ($coordinate >= -90 && $coordinate <= 90);
        case 'longitude':
            return ($coordinate >= -180 && $coordinate <= 180);
        default:
            return false;
    }
}

function isStringNumber($stringValue) {
    return is_numeric($stringValue) && floatval($stringValue) >= 0;
}


// Filter the excel data 
function filterData(&$str){ 
    $str = str_replace("\t", "", $str);
}

$redirect = 1;

try{
	//if (isset($_POST["submit"])){
		$fileName = $_FILES["file"]["tmp_name"];
		if ($_FILES["file"]["size"] > 0) {
			$file = fopen($fileName, "r");
			$i = 0;
			$district = -1;
			$taluka = -1;
			$name = -1;
			$id = -1;
			$warehousetype = -1;
			$type = -1;
			$latitude = -1;
			$longitude = -1;
			$storage = -1;
			$ragi = -1;
			$jowar = -1;
			$active = -1;
			while (($column = fgetcsv($file, 10000, ",", '"', "")) !== FALSE) {
				if($i>0){
					if($district<0 or $taluka<0 or $name<0 or $id<0 or $type<0 or $storage<0 or $latitude<0 or $longitude<0 or $warehousetype<0 or $active<0 or $ragi<0 or $jowar<0){
						echo "Error : You have modified Template Header, please check";
						exit();
					}
				if(!is_numeric($column[$latitude]) || floatval($column[$latitude]) <= 0 || floatval($column[$latitude]) > 45){
					echo "Error : Check Latitude value (must be greater than 0 and less than or equal to 45): ".$column[$latitude];
					echo "</br>";
					$redirect = 0;
				}
				if(!is_numeric($column[$longitude]) || floatval($column[$longitude]) < 65 || floatval($column[$longitude]) >= 100){
					echo "Error : Check Longitude value (must be greater than or equal to 65 and less than 100): ".$column[$longitude];
					echo "</br>";
					$redirect = 0;
				}
				if(!isStringNumber($column[$storage])){
					echo "Error : Check Storage Value: ".$column[$storage]." (must be 0 or above)";
					echo "</br>";
					$redirect = 0;
				}
				if(!isStringNumber($column[$ragi])){
					echo "Error : Check ragi Value: ".$column[$ragi]." (must be 0 or above)";
					echo "</br>";
					$redirect = 0;
				}
				if(!isStringNumber($column[$jowar])){
					echo "Error : Check jowar Value: ".$column[$jowar]." (must be 0 or above)";
					echo "</br>";
					$redirect = 0;
				}
				$upperDistricts = array_map('strtoupper', $districts);
				if(!in_array(strtoupper(trim($column[$district])), $upperDistricts)){
					echo "Error : Check District Name: ".$column[$district];
					echo "</br>";
					$redirect = 0;
				}
				if(!($column[$active]==0 || $column[$active]==1)){
					echo "Error : Check value of active/inactive column: ".$column[$active];
					echo "</br>";
					$redirect = 0;
				}
				if (!preg_match('/^[A-Za-z0-9]+$/', $column[$id])) {
					echo "Error : Warehouse ID must contain only letters and numbers with no spaces or special characters. Invalid ID found: ".$column[$id];
					echo "</br>";
					$redirect = 0;
				}
				if (!isset($column[$taluka]) || !preg_match('/^[A-Za-z0-9 ]+$/', trim($column[$taluka]))) {
					echo "Error : Check Taluka value (only letters, numbers, and spaces allowed, no special characters): " . ($column[$taluka] ?? 'Missing');
					echo "</br>";
					$redirect = 0;
				}
					$Warehouse = new Warehouse;
					filterData($column[$district]);
					filterData($column[$taluka]);
					filterData($column[$latitude]);
					filterData($column[$longitude]);
					filterData($column[$name]);
					filterData($column[$id]);
					filterData($column[$type]);
					filterData($column[$storage]);
					filterData($column[$ragi]);
					filterData($column[$jowar]);
					filterData($column[$warehousetype]);
					filterData($column[$active]);
					$Warehouse->setDistrict(strtoupper(trim($column[$district])));
					$Warehouse->setTaluka(ucwords(strtolower($column[$taluka])));
					$Warehouse->setLatitude($column[$latitude]);
					$Warehouse->setLongitude($column[$longitude]);
					$Warehouse->setName($column[$name]);
					$Warehouse->setId($column[$id]);
					$Warehouse->setType($column[$type]);
					$Warehouse->setStorage($column[$storage]);
					$Warehouse->setragi($column[$ragi]);
					$Warehouse->setjowar($column[$jowar]);
					$Warehouse->setWarehousetype($column[$warehousetype]);
					$isActive = (isset($column[$active]) && $column[$active] == 1) ? '1' : '0';
					$vLat = is_numeric($column[$latitude]) ? (float)$column[$latitude] : 0;
					$vLng = is_numeric($column[$longitude]) ? (float)$column[$longitude] : 0;
					$vStorage = is_numeric($column[$storage]) ? (float)$column[$storage] : -1;
					if (!($vLat > 0 && $vLat < 40 && $vLng > 65 && $vLng < 100 && $vStorage >= 0)) {
						$isActive = '0';
					}
					$Warehouse->setActive($isActive);
					$query_check = $Warehouse->checkEdit($Warehouse);
					$query_result = mysqli_query($con, $query_check);
					$numrows = mysqli_num_rows($query_result);
					if($numrows==0){
						echo "Error : in loading data as Warehouse id doesn't exist : ".$column[$id];
						echo "</br>";
						$redirect = 0;
					}
				}
				else{
					for($j=0;$j<count($column);$j++){
						switch($column[$j]){
							case $reverseMapData["district"]:
								$district = $j;
								break;
							case $reverseMapData["taluka"]:
								$taluka = $j;
								break;
							case $reverseMapData["latitude"]:
								$latitude = $j;
								break;
							case $reverseMapData["longitude"]:
								$longitude = $j;
								break;
							case $reverseMapData["name"]:
								$name = $j;
								break;
							case $reverseMapData["id"]:
								$id = $j;
								break;
							case $reverseMapData["type"]:
								$type = $j;
								break;
							case $reverseMapData["storage"]:
								$storage = $j;
								break;
						case $reverseMapData["ragi"]:
							$ragi = $j;
							break;
						case $reverseMapData["jowar"]:
							$jowar = $j;
								break;
							case $reverseMapData["warehousetype"]:
								$warehousetype = $j;
								break;
							case $reverseMapData["active"]:
								$active = $j;
								break;
						}
					}
				}
				$i = $i+1;
			}
		}
	//}
	//else{
	//	echo "Error Please Select .csv file";
	//	exit();
	//}
}
catch(Exception $e){
	echo "Error : Please check data in .csv file";
	exit();
}

if($redirect==0){
	exit();
}

try{
	//if (isset($_POST["submit"])){
		$fileName = $_FILES["file"]["tmp_name"];
		if ($_FILES["file"]["size"] > 0) {
			$file = fopen($fileName, "r");
			$i = 0;
			$district = -1;
			$taluka = -1;
			$name = -1;
			$id = -1;
			$warehousetype = -1;
			$type = -1;
			$latitude = -1;
			$longitude = -1;
			$storage = -1;
			$ragi = -1;
			$jowar = -1;
			$active = -1;
			while (($column = fgetcsv($file, 10000, ",", '"', "")) !== FALSE) {
				if($i>0){
					$Warehouse = new Warehouse;
					filterData($column[$district]);
					filterData($column[$taluka]);
					filterData($column[$latitude]);
					filterData($column[$longitude]);
					filterData($column[$name]);
					filterData($column[$id]);
					filterData($column[$type]);
					filterData($column[$storage]);
					filterData($column[$ragi]);
					filterData($column[$jowar]);
					filterData($column[$warehousetype]);
					filterData($column[$active]);
					$Warehouse->setDistrict(strtoupper(trim($column[$district])));
					$Warehouse->setTaluka($column[$taluka]);
					$Warehouse->setLatitude($column[$latitude]);
					$Warehouse->setLongitude($column[$longitude]);
					$Warehouse->setName($column[$name]);
					$Warehouse->setId($column[$id]);
					$Warehouse->setType($column[$type]);
					$Warehouse->setStorage($column[$storage]);
					$Warehouse->setragi($column[$ragi]);
					$Warehouse->setjowar($column[$jowar]);
					$Warehouse->setWarehousetype($column[$warehousetype]);
					$isActive = (isset($column[$active]) && $column[$active] == 1) ? '1' : '0';
					$vLat = is_numeric($column[$latitude]) ? (float)$column[$latitude] : 0;
					$vLng = is_numeric($column[$longitude]) ? (float)$column[$longitude] : 0;
					$vStorage = is_numeric($column[$storage]) ? (float)$column[$storage] : -1;
					if (!($vLat > 0 && $vLat < 40 && $vLng > 65 && $vLng < 100 && $vStorage >= 0)) {
						$isActive = '0';
					}
					$Warehouse->setActive($isActive);
					if (!isset($column[$taluka]) || !preg_match('/^[A-Za-z0-9 ]+$/', trim($column[$taluka]))) {
						echo "Error : Row " . ($i + 1) . " - Taluka must contain only letters, numbers, and spaces with no special characters</br>";
						$redirect = 0;
					}
					$query_check = $Warehouse->checkEdit($Warehouse);
					$query_result = mysqli_query($con, $query_check);
					$numrows = mysqli_num_rows($query_result);
					if($numrows==0){
						echo "Error : in loading data as Warehouse id doesn't exist : ".$column[$id];
						echo "</br>";
						$redirect = 0;
					}
					writeLog("User ->" ." Warehouse Edit -> ". $_SESSION['district_user'] . "| " . $Warehouse->getName());
					$query_update = $Warehouse->updateEdit($Warehouse);
					mysqli_query($con, $query_update);
				}
				else{
					for($j=0;$j<count($column);$j++){
						switch($column[$j]){
							case $reverseMapData["district"]:
								$district = $j;
								break;
							case $reverseMapData["taluka"]:
								$taluka = $j;
								break;
							case $reverseMapData["latitude"]:
								$latitude = $j;
								break;
							case $reverseMapData["longitude"]:
								$longitude = $j;
								break;
							case $reverseMapData["name"]:
								$name = $j;
								break;
							case $reverseMapData["id"]:
								$id = $j;
								break;
							case $reverseMapData["type"]:
								$type = $j;
								break;
							case $reverseMapData["storage"]:
								$storage = $j;
								break;
						case $reverseMapData["ragi"]:
							$ragi = $j;
							break;
						case $reverseMapData["jowar"]:
							$jowar = $j;
								break;
							case $reverseMapData["warehousetype"]:
								$warehousetype = $j;
								break;
							case $reverseMapData["active"]:
								$active = $j;
								break;
						}
					}
				}
				$i = $i+1;
			}
			if($redirect==1){
				echo "<script>window.location.href = '../Warehouse.php';</script>";
			}
		}
	//}
	//else{
	//	echo "Error Please Select .csv file";
	//}
}
catch(Exception $e){
	echo "Error : Please check data in  .csv file";
}
} 
else{
    echo "Error : Password or Username is incorrect";
}
?>
<?php require('Fullui.php');  ?>