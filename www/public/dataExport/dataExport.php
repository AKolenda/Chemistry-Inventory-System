<?php
require_once "../../database/admin-helper.php";
check_login_privileges();
$user = htmlspecialchars($_SESSION['username']);

require_once "../../database/database-helper.php";
$helper = new DatabaseHelper();
$labs = $helper->pull_all_labs();


require_once(__DIR__ . '/fpdf/fpdf.php');
class PDF extends FPDF {
    // Adjust widths to accommodate units
    private $widths = [70, 30, 30, 25, 35, 30, 30];
    private $headers = ['Chemical Name', 'CAS#', 'Barcode', 'Quantity', 'Bottle Size', 'Room', 'Cabinet'];
    private $reportTitle;
    private $selectedLab;

    function __construct($orientation = 'P', $unit = 'mm', $size = 'A4', $title = '', $lab = '') {
        parent::__construct($orientation, $unit, $size);
        $this->reportTitle = $title;
        $this->selectedLab = $lab;
    }

    function Header() {
        // Title
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, $this->reportTitle, 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 10, 'Lab: ' . $this->selectedLab, 0, 1, 'C');
        $this->Cell(0, 10, 'Generated: ' . date('Y-m-d H:i:s'), 0, 1, 'C');
        $this->Ln(5);

        // Column Headers
        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(230, 230, 230);
        for ($i = 0; $i < count($this->headers); $i++) {
            $this->Cell($this->widths[$i], 10, $this->headers[$i], 1, 0, 'C', true);
        }
        $this->Ln();
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }

    function NbLines($w, $txt) {
        // Computes the number of lines a MultiCell of width w will take
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0)
            $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n")
            $nb--;
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if ($c == ' ')
                $sep = $i;
            $l += $cw[$c] ?? 1000;
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j)
                        $i++;
                } else
                    $i = $sep + 1;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else
                $i++;
        }
        return $nl;
    }
}

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $selectedLab = $_POST['lab'];
    $exportType = $_POST['export_type'];

    // Get chemicals data
    if ($selectedLab === "All") {
        $chemicals = $helper->pull_all_chemicals();
    } else {
        $chemicals = $helper->pull_chemicals_by_lab($selectedLab);
    }

    if ($exportType === 'pdf') {


        $title = 'Chemical Inventory Report';
        $pdf = new PDF('L', 'mm', 'A4', $title, $selectedLab);
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();
        $pdf->SetFont('Arial', '', 10);

        foreach ($chemicals as $chemical) {
            // Get current position
            $x = $pdf->GetX();
            $y = $pdf->GetY();

            // Check if we need a new page
            if ($y > $pdf->GetPageHeight() - 30) {
                $pdf->AddPage();
                $x = $pdf->GetX();
                $y = $pdf->GetY();
            }

            // Calculate the maximum height needed for the chemical name
            $pdf->SetFont('Arial', '', 10);
            $chemical_name = $chemical['chemical_name'];
            $name_lines = $pdf->NbLines(70, $chemical_name);
            $line_height = 6;
            $total_height = $name_lines * $line_height;

            // Chemical name cell with word wrap
            $pdf->MultiCell(70, $line_height, $chemical_name, 1);
            $pdf->SetXY($x + 70, $y);

            // Format quantity and bottle size with their units
            $quantity = $chemical['quantity'] . ' ' . ($chemical['quantity_unit'] ?? 'g');
            $bottle_size = $chemical['bottle_size'] . ' ' . ($chemical['bottle_size_unit'] ?? 'ml');

            // Other columns with matching height
            $pdf->Cell(30, $total_height, $chemical['cas_number'], 1, 0, 'C');
            $pdf->Cell(30, $total_height, $chemical['barcode'], 1, 0, 'C');
            $pdf->Cell(25, $total_height, $quantity, 1, 0, 'C');
            $pdf->Cell(35, $total_height, $bottle_size, 1, 0, 'C');
            $pdf->Cell(30, $total_height, $chemical['room'], 1, 0, 'C');
            $pdf->Cell(30, $total_height, $chemical['cabinet'], 1, 0, 'C');
            $pdf->Ln($total_height);
        }

        $pdf->Output('D', 'chemical_inventory.pdf');
    } elseif ($exportType === 'sql') {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="full_database_backup.sql"');

        $output = fopen('php://output', 'w');
        $dbInfo = $helper->get_database_info();

        // Write SQL header with timestamp and version info
        fwrite($output, "-- Chemical Inventory Full Database Export\n");
        fwrite($output, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
        fwrite($output, "-- Server version: " . $dbInfo['version'] . "\n");
        fwrite($output, "-- Driver: " . $dbInfo['driver'] . "\n\n");

        // Disable foreign key checks at the start
        fwrite($output, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = $helper->get_all_tables();
        $dump = $helper->get_full_database_dump();

        foreach ($dump as $table => $data) {
            fwrite($output, "\n--\n-- Table structure for table `$table`\n--\n\n");
            fwrite($output, "DROP TABLE IF EXISTS `$table`;\n");
            fwrite($output, $data['create'] . ";\n\n");

            if (!empty($data['data'])) {
                fwrite($output, "--\n-- Dumping data for table `$table`\n--\n\n");

                // Get column names from first row
                $columns = array_keys($data['data'][0]);
                fwrite($output, "INSERT INTO `$table` (`" . implode('`, `', $columns) . "`) VALUES\n");

                $rowCount = count($data['data']);
                foreach ($data['data'] as $i => $row) {
                    $values = array_map(function ($value) {
                        if ($value === null) return 'NULL';
                        return "'" . addslashes($value) . "'";
                    }, $row);

                    fwrite($output, "(" . implode(', ', $values) . ")");
                    fwrite($output, ($i < $rowCount - 1) ? ",\n" : ";\n\n");
                }
            }
        }

        // Re-enable foreign key checks at the end
        fwrite($output, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($output);
    } else {
        // Excel/CSV export
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="chemical_inventory.csv"');
        $output = fopen('php://output', 'w');

        // Write header with timestamp
        fputcsv($output, ['Chemical Inventory Export']);
        fputcsv($output, ['Generated: ' . date('Y-m-d H:i:s')]);
        fputcsv($output, []); // Empty line for spacing

        // Active Chemicals Section
        fputcsv($output, ['ACTIVE CHEMICALS']);
        $headers = [
            'Chemical Name',
            'CAS#',
            'Barcode',
            'Quantity',
            'Quantity Unit',
            'Bottle Size',
            'Bottle Size Unit',
            'SDS Link',
            'Date Added',
            'Last Modified',
            'Room',
            'Cabinet'
        ];

        fputcsv($output, $headers);

        // Get active chemicals data
        $chemicals = $helper->get_chemicals_for_export($selectedLab);
        foreach ($chemicals as $chemical) {
            $row = [
                $chemical['chemical_name'],
                $chemical['cas_number'],
                $chemical['barcode'],
                $chemical['quantity'],
                $chemical['quantity_unit'],
                $chemical['bottle_size'],
                $chemical['bottle_size_unit'],
                $chemical['sds_link'],
                $chemical['date_added'],
                $chemical['last_modified'],
                $chemical['room'],
                $chemical['cabinet']
            ];
            fputcsv($output, $row);
        }

        // Add spacing between sections
        fputcsv($output, []);
        fputcsv($output, []);

        // Missing Items Section
        fputcsv($output, ['MISSING ITEMS']);
        $missing_headers = [
            'Chemical Name',
            'CAS#',
            'Barcode',
            'Quantity Missing',
            'Quantity Unit',
            'Bottle Size',
            'Bottle Size Unit',
            'Reported By',
            'Reported Date',
            'Room',
            'Cabinet'
        ];
        fputcsv($output, $missing_headers);

        // Get missing items
        $missing_items = $helper->get_export_table_data('missing');
        foreach ($missing_items as $item) {
            $row = [
                $item['chemical_name'],
                $item['cas_number'],
                $item['barcode'],
                $item['quantity_missing'],
                $item['quantity_unit'],
                $item['bottle_size'],
                $item['bottle_size_unit'],
                $item['reported_by'],
                $item['reported_date'],
                $item['room'] ?? 'Unknown',
                $item['cabinet'] ?? 'Unknown'
            ];
            fputcsv($output, $row);
        }

        // Add spacing before reconciliation section if there are active reconciliations
        $active_reconciliation = $helper->get_active_reconciliation();
        if ($active_reconciliation) {
            fputcsv($output, []);
            fputcsv($output, []);
            fputcsv($output, ['ACTIVE RECONCILIATION']);
            fputcsv($output, ['Lab: ' . $active_reconciliation['lab']]);
            fputcsv($output, ['Started By: ' . $active_reconciliation['reconciled_by']]);
            fputcsv($output, ['Start Date: ' . $active_reconciliation['start_date']]);
            fputcsv($output, []);

            $recon_headers = [
                'Chemical Name',
                'CAS#',
                'Barcode',
                'Quantity',
                'Quantity Unit',
                'Bottle Size',
                'Bottle Size Unit',
                'Cabinet'
            ];
            fputcsv($output, $recon_headers);

            // Get reconciliation items
            $recon_items = $helper->get_reconciliation_items($active_reconciliation['lab']);
            foreach ($recon_items as $item) {
                $row = [
                    $item['chemical_name'],
                    $item['cas_number'],
                    $item['barcode'],
                    $item['quantity'],
                    $item['quantity_unit'],
                    $item['bottle_size'],
                    $item['bottle_size_unit'],
                    $item['cabinet']
                ];
                fputcsv($output, $row);
            }
        }

        fclose($output);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Data</title>
    <link href="../css/output.css" rel="stylesheet">
</head>

<body class="bg-gray-50 dark:bg-gray-900">
    <?php include '../navbar.php'; ?>

    <div class="max-w-4xl mx-auto px-3 sm:px-4 py-4 sm:py-8">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 md:p-8 border border-gray-100 dark:border-gray-700">
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-4 sm:mb-6">Export Chemical Data</h1>

            <form method="POST" class="space-y-6 sm:space-y-8">
                <!-- Lab Selection -->
                <div class="space-y-2">
                    <label for="lab" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Select Lab to Export</label>
                    <select id="lab" name="lab" required
                        class="w-full px-3 sm:px-4 py-2 sm:py-3 rounded-lg border border-gray-300 dark:border-gray-600 
                               bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-sm sm:text-base
                               focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                        <option value="" disabled selected>Select Lab</option>
                        <option value="All">All Labs</option>
                        <?php foreach ($labs as $lab): ?>
                            <option value="<?= htmlspecialchars($lab['room']) ?>">
                                <?= htmlspecialchars($lab['room']) ?> | <?= htmlspecialchars($lab['cabinet']) ?> | <?= htmlspecialchars($lab['shelf']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Export Format -->
                <div class="space-y-3 sm:space-y-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Export Format</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">
                        <!-- PDF Option -->
                        <label class="relative flex flex-col bg-white dark:bg-gray-700 p-3 sm:p-4 border border-gray-200 dark:border-gray-600 rounded-lg cursor-pointer hover:border-indigo-500 dark:hover:border-indigo-400 transition-colors">
                            <input type="radio" id="pdf" name="export_type" value="pdf" required
                                class="absolute top-3 right-3 h-4 w-4 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            <span class="font-medium text-gray-900 dark:text-white mb-1 text-sm sm:text-base">PDF Document</span>
                            <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">.PDF format</span>
                        </label>

                        <!-- CSV Option -->
                        <label class="relative flex flex-col bg-white dark:bg-gray-700 p-3 sm:p-4 border border-gray-200 dark:border-gray-600 rounded-lg cursor-pointer hover:border-indigo-500 dark:hover:border-indigo-400 transition-colors">
                            <input type="radio" id="excel" name="export_type" value="excel"
                                class="absolute top-3 right-3 h-4 w-4 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            <span class="font-medium text-gray-900 dark:text-white mb-1 text-sm sm:text-base">Complete CSV</span>
                            <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">All Tables Included</span>
                        </label>

                        <!-- SQL Option -->
                        <label class="relative flex flex-col bg-white dark:bg-gray-700 p-3 sm:p-4 border border-gray-200 dark:border-gray-600 rounded-lg cursor-pointer hover:border-indigo-500 dark:hover:border-indigo-400 transition-colors">
                            <input type="radio" id="sql" name="export_type" value="sql"
                                class="absolute top-3 right-3 h-4 w-4 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            <span class="font-medium text-gray-900 dark:text-white mb-1 text-sm sm:text-base">SQL Export</span>
                            <span class="text-xs sm:text-sm text-red-600 dark:text-red-400">Database Admins Only</span>
                        </label>
                    </div>
                </div>

                <!-- SQL Warning Message -->
                <div id="sql-warning" class="hidden bg-yellow-50 dark:bg-yellow-900 border-l-4 border-yellow-400 p-3 sm:p-4 rounded-md">
                    <div class="flex flex-col sm:flex-row gap-2 sm:gap-0">
                        <div class="flex-shrink-0 flex justify-center sm:justify-start">
                            <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-0 sm:ml-3">
                            <h3 class="text-sm font-medium text-yellow-800 dark:text-yellow-200 text-center sm:text-left">Database Administrator Warning</h3>
                            <div class="mt-2 text-xs sm:text-sm text-yellow-700 dark:text-yellow-300">
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>This will export the entire database structure and contents</li>
                                    <li>Intended for database migration purposes only</li>
                                    <li class="text-xs italic mt-2">Note: This export will not modify or delete any server data</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit"
                    class="w-full bg-indigo-600 text-white px-4 sm:px-6 py-3 rounded-lg hover:bg-indigo-700 
                           focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 
                           transition-all duration-200 ease-in-out transform hover:-translate-y-0.5 cursor-pointer
                           text-sm sm:text-base font-medium
                           dark:bg-indigo-500 dark:hover:bg-indigo-600">
                    Generate Export
                </button>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('input[name="export_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const warningDiv = document.getElementById('sql-warning');
                warningDiv.style.display = this.value === 'sql' ? 'block' : 'none';
            });
        });

        // Make the entire label area clickable for better touch experience
        document.querySelectorAll('label').forEach(label => {
            label.addEventListener('click', function(e) {
                // Don't handle clicks on the radio button itself (let the default behavior work)
                if (e.target.tagName !== 'INPUT') {
                    const radio = this.querySelector('input[type="radio"]');
                    if (radio) {
                        radio.checked = true;
                        radio.dispatchEvent(new Event('change'));
                    }
                }
            });
        });
    </script>
</body>

</html>