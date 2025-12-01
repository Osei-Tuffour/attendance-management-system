<?php
ob_start();
require_once 'config/database.php';
require_once 'functions.php';
require_once 'lib/tcpdf/tcpdf.php';

class PDF extends TCPDF {
    function Header() {
        $this->SetFont('helvetica', 'B', 15);
        $this->Cell(0, 10, 'Test PDF', 0, 1, 'C');
        $this->Ln(5);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 12);

// Test simple text
$pdf->Cell(0, 10, 'Testing PDF Generation', 0, 1);
$pdf->Ln(5);

// Test HTML table
$html = '<h3>Employee Test Table</h3>';
$html .= '<table border="1" cellpadding="4" cellspacing="0" style="width:100%;">';
$html .= '<thead><tr style="background-color:#f0f0f0;"><th>Employee Name</th><th>Status</th></tr></thead><tbody>';
$html .= '<tr><td>John Doe</td><td>Present</td></tr>';
$html .= '<tr><td>Jane Smith</td><td>Absent</td></tr>';
$html .= '</tbody></table>';

$pdf->writeHTML($html, true, false, true, false, '');

$filename = 'test_simple.pdf';
ob_clean();
$pdf->Output($filename, 'D');
?>
