<?php
require_once "../../database/admin-helper.php";
require_once "../../database/database-helper.php";
require_once '../dataExport/fpdf/fpdf.php';

check_login_privileges();
$user = htmlspecialchars($_SESSION['username']);

try {
    $session_id = $_GET['session'] ?? null;
    if (!$session_id) {
        throw new Exception('Missing session ID');
    }

    $helper = new DatabaseHelper();
    $data = $helper->get_reconciliation_report_data($session_id);

    if (empty($data)) {
        throw new Exception('No data found for this session');
    }

    // Create PDF
    $pdf = new FPDF();
    $pdf->SetTitle("Reconciliation Report");
    $pdf->AddPage('L'); // Change to landscape for more space

    // Add header
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, 'Missing Items Report', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Date: ' . date('Y-m-d'), 0, 1, 'C');

    // Add note about missing items
    $pdf->SetFont('Arial', 'I', 11);
    $pdf->Cell(0, 10, 'This report contains items that were not found during reconciliation.', 0, 1);
    $pdf->Ln(5);

    // Add session info
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Session Information:', 0, 1);
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 7, 'Lab: ' . $data[0]['lab'], 0, 1);
    $pdf->Cell(0, 7, 'Started by: ' . $data[0]['started_by'] . ' on ' . $data[0]['start_time'], 0, 1);

    if ($data[0]['completed_by']) {
        $pdf->Cell(0, 7, 'Completed by: ' . $data[0]['completed_by'] . ' on ' . $data[0]['completed_time'], 0, 1);
    }
    $pdf->Cell(0, 7, 'Status: ' . ucfirst($data[0]['status']), 0, 1);

    // Table header - adjusted widths to accommodate units
    $pdf->Ln(10);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(80, 7, 'Chemical Name', 1);
    $pdf->Cell(35, 7, 'Barcode', 1);
    $pdf->Cell(40, 7, 'Quantity', 1);  // Wider for quantity + unit
    $pdf->Cell(40, 7, 'Container Size', 1);  // Added container size column
    $pdf->Cell(35, 7, 'CAS Number', 1);
    $pdf->Cell(25, 7, 'Status', 1);
    $pdf->Ln();

    // Table data
    $pdf->SetFont('Arial', '', 11);
    foreach ($data as $row) {
        if ($row['chemical_name']) { // Only show rows with chemical data
            // Format measurements with their units
            $quantity = number_format($row['quantity'], 2) . ' ' . ($row['quantity_unit'] ?? 'g');
            $bottle_size = number_format($row['bottle_size'], 2) . ' ' . ($row['bottle_size_unit'] ?? 'ml');

            $pdf->Cell(80, 7, $row['chemical_name'] ?? '', 1);
            $pdf->Cell(35, 7, $row['barcode'] ?? '', 1);
            $pdf->Cell(40, 7, $quantity, 1);  // Display quantity with unit
            $pdf->Cell(40, 7, $bottle_size, 1);
            $pdf->Cell(35, 7, $row['cas_number'] ?? '', 1);
            $pdf->Cell(25, 7, $row['status_type'] ?? 'Missing', 1);
            $pdf->Ln();
        }
    }

    // Output PDF
    $pdf->Output('Reconciliation_Report_' . $session_id . '.pdf', 'D');
} catch (Exception $e) {
    error_log("Error generating report: " . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
}
