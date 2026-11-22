<?php

ob_start();
ini_set('display_errors', '0');
ini_set('memory_limit', '1G');
require('../util/SessionCheck.php');
if (!isset($_SESSION['user'])) {
    exit;
}
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Check if format is specified in GET request
if (isset($_GET['format'])) {
    $format = strtolower(trim($_GET['format']));
	$district = trim($_GET['district'] ?? '');
	$isRollout = strtolower(trim($_GET['source'] ?? '')) === 'rollout';
    
    #$columns = ["scenario","from","from_state","from_id","from_name","from_district","from_lat","from_long","to","to_state","to_id","to_name","to_district","to_lat","to_long","commodity","quantity","distance","new_id_district","reason_district","new_distance_district","approve_district","approve_admin","reason_admin","new_id_admin","new_distance_admin"];
	$columns = ["scenario","from","from_state","from_id","from_name","from_district","from_block","from_lat","from_long","to","to_state","to_id","to_name","to_district","to_block","to_lat","to_long","commodity","quantity","distance","approve_district","new_id_admin","reason_admin","new_distance_admin","Remarks"];
	$columns_pdf = array_values(array_diff($columns, ['from_state', 'to_state']));
	if ($isRollout || isset($_GET['month'])) {
		$columns[] = 'status';
		$columns_pdf[] = 'status';
	}

	$query = 'SELECT id FROM optimised_table_leg1';
	$monthParam = trim($_GET['month'] ?? '');
	if ($monthParam !== '' || $isRollout) {
		$period = explode('_', $monthParam, 2);
		if (count($period) !== 2 || trim($period[0]) === '' || !ctype_digit($period[1])) {
			http_response_code(400);
			exit('Please select a month and year.');
		}
		$month = mysqli_real_escape_string($con, $period[0]);
		$year = mysqli_real_escape_string($con, $period[1]);
		$query .= " WHERE month='$month' AND year='$year'";
	}
	$query .= ' ORDER BY last_updated DESC LIMIT 1';
	$result = mysqli_query($con,$query);
	$id = mysqli_fetch_assoc($result)['id'] ?? '';
	if (!preg_match('/^[A-Za-z0-9_]+$/D', $id)) {
		http_response_code(404);
		exit('No optimised Leg 1 data is available for this download.');
	}

	$tablename = "optimiseddata_leg1_".$id;
	$conditions = [];
	if ($isRollout) {
		$conditions[] = "status='implemented' AND approve_admin='yes'";
	} elseif ($monthParam !== '') {
		$conditions[] = "approve_admin='yes'";
	}
	if ($district !== '' && strcasecmp($district, 'all') !== 0) {
		$district = mysqli_real_escape_string($con, $district);
		$conditions[] = "to_district='$district'";
	}
	$query = "SELECT * FROM `$tablename`";
	if ($conditions) {
		$query .= ' WHERE ' . implode(' AND ', $conditions);
	}
    $result = mysqli_query($con,$query);
    $numrows = mysqli_num_rows($result);
    $tableData = array();
	$tableData_pdf = array();
    $label_map = [
        'from_block' => 'from_taluka',
        'to_block' => 'to_taluka',
        'approve_district' => 'RO Accepted',
        'new_id_admin' => 'FCI Release Warehouse',
        'reason_admin' => 'Reason for not Approve',
        'new_distance_admin' => 'Distance'
    ];
    $header_csv = array_map(function($v) use ($label_map) { return isset($label_map[$v]) ? $label_map[$v] : $v; }, $columns);
    $header_pdf = array_map(function($v) use ($label_map) { return isset($label_map[$v]) ? $label_map[$v] : $v; }, $columns_pdf);
    array_push($tableData, $header_csv);
    array_push($tableData_pdf, $header_pdf);

    if($numrows>0){
        while($row = mysqli_fetch_array($result)){
			if($row['new_id_admin']!=null or $row['new_id_admin']!=""){
				$new_id = $row['new_id_admin'];
				$query_warehouse = "SELECT latitude,longitude,district FROM fci_leg1_".$id." WHERE id='$new_id'";
				$result_warehouse = mysqli_query($con,$query_warehouse);
				$numrows_warehouse = ($result_warehouse) ? mysqli_num_rows($result_warehouse) : 0;
				if($numrows_warehouse!=0){
					$row_warehouse = mysqli_fetch_assoc($result_warehouse);
					$row["from_lat"] = $row_warehouse['latitude'];
					$row["from_long"] = $row_warehouse['longitude'];
					$row["from_district"] = $row_warehouse['district'];
				} else {
					$query_warehouse2 = "SELECT latitude,longitude,district FROM warehouse_leg1_".$id." WHERE id='$new_id'";
					$result_warehouse2 = mysqli_query($con,$query_warehouse2);
					if($result_warehouse2 && mysqli_num_rows($result_warehouse2)!=0){
						$row_warehouse2 = mysqli_fetch_assoc($result_warehouse2);
						$row["from_lat"] = $row_warehouse2['latitude'];
						$row["from_long"] = $row_warehouse2['longitude'];
						$row["from_district"] = $row_warehouse2['district'];
					}
				}
				$row["from_id"] = $row['new_id_admin'];
				$row["from_name"] = $row['new_name_admin'];
				$row["distance"] = $row['new_distance_admin'];
			}
			else if(($row['new_id_district']!=null or $row['new_id_district']!="") and $row['approve_admin']=="yes" and ($row['district_change_approve'] ?? '') !== 'no'){
				$new_id = $row['new_id_district'];
				$query_warehouse = "SELECT latitude,longitude,district FROM fci_leg1_".$id." WHERE id='$new_id'";
				$result_warehouse = mysqli_query($con,$query_warehouse);
				$numrows_warehouse = ($result_warehouse) ? mysqli_num_rows($result_warehouse) : 0;
				if($numrows_warehouse!=0){
					$row_warehouse = mysqli_fetch_assoc($result_warehouse);
					$row["from_lat"] = $row_warehouse['latitude'];
					$row["from_long"] = $row_warehouse['longitude'];
					$row["from_district"] = $row_warehouse['district'];
				} else {
					$query_warehouse2 = "SELECT latitude,longitude,district FROM warehouse_leg1_".$id." WHERE id='$new_id'";
					$result_warehouse2 = mysqli_query($con,$query_warehouse2);
					if($result_warehouse2 && mysqli_num_rows($result_warehouse2)!=0){
						$row_warehouse2 = mysqli_fetch_assoc($result_warehouse2);
						$row["from_lat"] = $row_warehouse2['latitude'];
						$row["from_long"] = $row_warehouse2['longitude'];
						$row["from_district"] = $row_warehouse2['district'];
					}
				}
				$row["from_id"] = $row['new_id_district'];
				$row["from_name"] = $row['new_name_district'];
				$row["distance"] = $row['new_distance_district'];
			}
			$isImplemented = (
				isset($row["status"]) && strtolower(trim($row["status"])) === 'implemented'
			);
			$row["status"] = $isImplemented ? 'Implemented' : 'Not Implemented';
			$row['Remarks'] = ($row['reason_admin'] ?? '') !== '' ? $row['reason_admin'] : ($row['reason_district'] ?? '');
            $temp = array();
			$temp_pdf = array();
            for($i=0;$i<count($columns);$i++){
                array_push($temp,$row[$columns[$i]] ?? '');
            }
            for($i=0;$i<count($columns_pdf);$i++){
                array_push($temp_pdf,$row[$columns_pdf[$i]] ?? '');
            }
            array_push($tableData,$temp);
            array_push($tableData_pdf,$temp_pdf);
        }
    }
    
    // Filename for the downloaded file
    $filename = ($isRollout ? 'Rollout_Plan_leg1_' : 'Optimised_Data_Leg1_') . date('Y-m-d');
    ob_clean();

    // Set headers for the chosen format
    switch ($format) {
        case 'csv':
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            outputCSV($tableData);
            break;

        case 'xlsx':
            // Create a new PhpSpreadsheet object
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Set column names as the first row
            /*$columnIndex = 1;
            foreach ($columns as $columnName) {
                $sheet->setCellValueByColumnAndRow($columnIndex, 1, $columnName);
                $columnIndex++;
            }*/

            // Insert data tableData
            $rowIndex = 1;
            foreach ($tableData as $rowData) {
                $columnIndex = 1;
                foreach ($rowData as $value) {
                    $sheet->setCellValueByColumnAndRow($columnIndex, $rowIndex, $value);
                    $columnIndex++;
                }
                $rowIndex++;
            }


            $lastColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($columns));
            $sheet->getStyle('A1:' . $lastColumn . '1')->getFont()->setBold(true);
            $sheet->getStyle('A1:' . $lastColumn . count($tableData))->getAlignment()->setWrapText(true);

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
            header('Cache-Control: max-age=0');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            break;

        case 'pdf':
            require_once('fpdf/fpdf.php');
            if (!class_exists('PDF_Table')) {
                class PDF_Table extends FPDF {
                    function NbLines($w, $txt) {
                        $cw = &$this->CurrentFont['cw'];
                        if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
                        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
                        $s = str_replace("", '', (string)$txt);
                        $nb = strlen($s);
                        if ($nb > 0 && $s[$nb - 1] == "\n") $nb--;
                        $sep = -1; $i = 0; $j = 0; $l = 0; $nl = 1;
                        while ($i < $nb) {
                            $c = $s[$i];
                            if ($c == "\n") {
                                $i++; $sep = -1; $j = $i; $l = 0; $nl++; continue;
                            }
                            if ($c == ' ') $sep = $i;
                            $l += $cw[$c] ?? 0;
                            if ($l > $wmax) {
                                if ($sep == -1) {
                                    if ($i == $j) $i++;
                                } else {
                                    $i = $sep + 1;
                                }
                                $sep = -1; $j = $i; $l = 0; $nl++;
                            } else {
                                $i++;
                            }
                        }
                        return $nl;
                    }
                    function rowHeight($row, $colWidths, $lineHeight) {
                        $max = 1; $i = 0;
                        foreach ($row as $txt) {
                            $w = $colWidths[$i];
                            $lines = $this->NbLines($w, strval($txt));
                            $max = max($max, $lines);
                            $i++;
                        }
                        return $lineHeight * $max + 2;
                    }
                    function drawRow($row, $colWidths, $lineHeight, $isHeader = false) {
                        $startX = $this->GetX(); $y = $this->GetY();
                        $h = $this->rowHeight($row, $colWidths, $lineHeight);
                        $i = 0;
                        foreach ($row as $cell) {
                            $w = $colWidths[$i]; $x = $this->GetX();
                            if ($isHeader) $this->SetFillColor(215, 225, 245);
                            else $this->SetFillColor(255, 255, 255);
                            $this->Rect($x, $y, $w, $h, 'F');
                            $cellText = strval($cell);
                            $lines = $this->NbLines($w, $cellText);
                            $textHeight = $lines * $lineHeight;
                            $topPadding = max(0, ($h - $textHeight) / 2);
                            $this->SetXY($x, $y + $topPadding);
                            $this->MultiCell($w, $lineHeight, $cellText, 0, 'C');
                            $this->Rect($x, $y, $w, $h, 'D');
                            $this->SetXY($x + $w, $y);
                            $i++;
                        }
                        $this->SetXY($startX, $y + $h);
                    }
                }
            }
            $pdf = new PDF_Table('L', 'mm', 'A4');
            $pdf->SetMargins(5, 8, 5);
            $pdf->SetAutoPageBreak(false);
            $pdf->AddPage();
            $pageWidth = $pdf->GetPageWidth() - 10;
            $lineHeight = 3.2;
            
            $weights = ['from_name' => 1.5, 'to_name' => 1.5, 'reason_admin' => 1.5, 'Remarks' => 2.5];
            $colWidths = array_map(function ($column) use ($weights) { return $weights[$column] ?? 1; }, $columns_pdf);
            $totalWeight = array_sum($colWidths);
            $colWidths = array_map(function ($weight) use ($pageWidth, $totalWeight) { return $weight * $pageWidth / $totalWeight; }, $colWidths);
            
            $pdf->SetFont('Arial', 'B', 5.5);
            $pdf->drawRow($tableData_pdf[0], $colWidths, $lineHeight, true);
            $pdf->SetFont('Arial', '', 5);
            $pageHeight = $pdf->GetPageHeight();
            $bottomMargin = 10;
            for ($i = 1; $i < count($tableData_pdf); $i++) {
                $nextHeight = $pdf->rowHeight($tableData_pdf[$i], $colWidths, $lineHeight);
                if ($pdf->GetY() + $nextHeight > $pageHeight - $bottomMargin) {
                    $pdf->AddPage();
                    $pdf->SetFont('Arial', 'B', 5.5);
                    $pdf->drawRow($tableData_pdf[0], $colWidths, $lineHeight, true);
                    $pdf->SetFont('Arial', '', 5);
                }
                $pdf->drawRow($tableData_pdf[$i], $colWidths, $lineHeight);
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
            echo $pdf->Output('S');
            break;

        default:
            echo 'Error : Invalid format specified.';
            break;
    }
} else {
    echo 'Error : Please specify a format in the GET request (e.g., ?format=pdf).';
}



// Function to output CSV data
function outputCSV($data) {
    $output = fopen('php://output', 'w');
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
}

exit();
