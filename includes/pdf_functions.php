<?php
function generateResultsPDF($results, $exam_title) {
    require_once('fpdf.php');
    
    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Courier','B',16); // Using built-in Courier font
    
    // Title
    $pdf->Cell(0,10,'Exam Results: '.$exam_title,0,1,'C');
    $pdf->Ln(10);
    
    // Table header
    $pdf->SetFont('Courier','B',12);
    $pdf->Cell(60,10,'Student ID',1,0,'C');
    $pdf->Cell(80,10,'Name',1,0,'C');
    $pdf->Cell(50,10,'Score',1,1,'C');
    
    // Table data
    $pdf->SetFont('Courier','',12);
    foreach($results as $row) {
        $pdf->Cell(60,10,$row['reg_number'],1,0,'L');
        $pdf->Cell(80,10,$row['full_name'],1,0,'L');
        $pdf->Cell(50,10,number_format($row['score'],2),1,1,'R');
    }
    
    return $pdf;
}
?>