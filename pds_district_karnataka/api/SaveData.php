<?php
require('../util/Connection.php');
require('../util/SessionCheck.php');
require('../util/Logger.php');

require('Header.php');

set_time_limit(300); // Set to 300 seconds (5 minutes), or 0 for no limit


// Check timer expiry
$queryTimer = "SELECT * FROM timer WHERE 1";
$resultTimer = mysqli_query($con, $queryTimer);
while($rowTimer = mysqli_fetch_array($resultTimer)) {
	$dateTimer = $rowTimer['deadline_date'];
	$timeTimer = $rowTimer['deadline_time'];
	$targetTimestamp = strtotime($dateTimer . " " . $timeTimer);
	if($targetTimestamp && time() >= $targetTimestamp) {
		if(isset($_POST['ajax'])) {
			echo "time_expired";
		} else {
			echo "<script>alert('Time is expired. Changes cannot be saved.'); window.location.href='../Home.php';</script>";
		}
		exit;
	}
}

$query = "SELECT * FROM optimised_table ORDER BY last_updated DESC LIMIT 1";
$result = mysqli_query($con,$query);
$response = array();
$id = "";
while($row = mysqli_fetch_array($result))
{
	$id= $row["id"];
}


$tablename = "optimiseddata_".$id;
$warehouse_table = "warehouse_6reogl7dcwzaje";

foreach ($_POST as $key => $value) {
	if (substr($key, -11) === '_iddistance' or substr($key, -9) === '_idreason' or $value===""){
		continue;
	}
	// Skip the ajax flag itself if it iterates
	if ($key === 'ajax') continue;

	$parts = explode("_", $key,3);
	if(count($parts) < 3) continue; // Safety check

	$fromid = $parts[0];
	$toid = $parts[1];
	$commodity = $parts[2];
	$toid = str_replace('_', '.', $toid);
	$commodity = str_replace('_', '.', $commodity);
	$commodity = str_replace('.bool', '', $commodity);
	$commodity = str_replace('_bool', '', $commodity);
	
	if($value=="yes"){
		$query = "UPDATE " . $tablename . " SET approve_district='yes' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
		writeLog("district User ->" ." Save Data | approve district change yes ->". $_SESSION['district_user'] . "| " . $fromid . " - " . $toid . " - " . $commodity);
	}
	else if($value=="no"){
		$query = "UPDATE " . $tablename . " SET approve_district='', new_id_district='' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
		$filteredPost = $_POST;
		unset($filteredPost['username'], $filteredPost['password']);
		writeLog("district User ->" ." Save Data | approve district change no ->". $_SESSION['district_user'] . "| " . $fromid . " - " . $toid . " - " . $commodity);
	}
	else{
		$value_escaped = mysqli_real_escape_string($con, $value);
		$district_escaped = mysqli_real_escape_string($con, trim($_SESSION['district_district']));
		$query_name = "SELECT name FROM `".$warehouse_table."` " .
			"WHERE id='".$value_escaped."' " .
			"AND LOWER(TRIM(district)) = LOWER('".$district_escaped."') " .
			"AND active='1' LIMIT 1";
		$result_name = mysqli_query($con,$query_name);
		$row_name = mysqli_fetch_assoc($result_name);
		$name = isset($row_name['name']) ? $row_name['name'] : '';
		
		// Access related fields safely
		$reason = isset($_POST[$key."_idreason"]) ? $_POST[$key."_idreason"] : '';
		$distance = isset($_POST[$key."_iddistance"]) ? $_POST[$key."_iddistance"] : '';

		if ($distance !== '' && !preg_match('/^\d+(\.\d+)?$/', trim($distance))) {
			if(isset($_POST['ajax'])){
				echo "error: Invalid distance";
			} else {
				echo "<script>alert('Invalid distance value: must be a positive integer or float.'); window.history.back();</script>";
			}
			exit;
		}

		$query = "UPDATE " . $tablename . " SET new_id_district='$value', new_name_district='$name', approve_district='yes', new_distance_district='$distance', reason_district='$reason' WHERE from_id='$fromid' AND to_id='$toid' AND commodity='$commodity'";
		
		writeLog("User ->" ." Save Data | district user change id ->". $_SESSION['district_user'] . "| " . $fromid . " - " . $toid .  " - " . $commodity . "| " . $value);
		
	}
	mysqli_query($con,$query);
}
mysqli_close($con);

if(isset($_POST['ajax'])){
	echo "success";
} else {
	echo "<script>window.location.href = '../Home.php';</script>";
}
?>
<?php require('Fullui.php');  ?>
