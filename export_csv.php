<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Get filter parameters from URL (same as view_violations.php)
$plate_filter = isset($_GET['plate']) ? sanitize_input($_GET['plate']) : '';
$from_date = isset($_GET['from']) ? $_GET['from'] : '';
$to_date = isset($_GET['to']) ? $_GET['to'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$violation_type_filter = isset($_GET['violation_type']) ? $_GET['violation_type'] : '';

// Build WHERE clause
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($plate_filter)) {
    $where_conditions[] = "v.plate_number LIKE ?";
    $params[] = '%' . $plate_filter . '%';
    $param_types .= 's';
}

if (!empty($from_date) && !empty($to_date)) {
    $where_conditions[] = "vl.violation_date BETWEEN ? AND ?";
    $params[] = $from_date . ' 00:00:00';
    $params[] = $to_date . ' 23:59:59';
    $param_types .= 'ss';
}

if (!empty($status_filter)) {
    $where_conditions[] = "vl.status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

if (!empty($violation_type_filter)) {
    $where_conditions[] = "vl.violation_type = ?";
    $params[] = $violation_type_filter;
    $param_types .= 's';
}

$where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);

// Set headers for CSV download
$filename = 'traffic_violations_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, must-revalidate');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for proper Excel encoding
fwrite($output, "\xEF\xBB\xBF");

// CSV headers
$headers = [
    'Violation ID',
    'Plate Number', 
    'Owner Name',
    'Vehicle Type',
    'Violation Type', 
    'Fine Amount',
    'Status',
    'Violation Date',
    'Days Since Violation'
];

fputcsv($output, $headers);

// Query to get data
$sql = "SELECT vl.id, v.plate_number, v.owner_name, v.vehicle_type, 
               vl.violation_type, vl.fine_amount, vl.status, vl.violation_date,
               DATEDIFF(NOW(), vl.violation_date) as days_since
        FROM violations vl 
        JOIN vehicles v ON v.id = vl.vehicle_id 
        $where_clause 
        ORDER BY vl.violation_date DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Output data rows
while ($row = $result->fetch_assoc()) {
    $csv_row = [
        $row['id'],
        $row['plate_number'],
        $row['owner_name'],
        $row['vehicle_type'],
        $row['violation_type'],
        number_format($row['fine_amount'], 2),
        ucfirst($row['status']),
        date('Y-m-d H:i:s', strtotime($row['violation_date'])),
        $row['days_since']
    ];
    
    fputcsv($output, $csv_row);
}

// Add summary row
fputcsv($output, []); // Empty row
fputcsv($output, ['SUMMARY']);
fputcsv($output, ['Total Records', $result->num_rows]);

// Get summary statistics
$summary_sql = "SELECT 
                COUNT(*) as total_violations,
                COUNT(DISTINCT vehicle_id) as unique_vehicles,
                SUM(fine_amount) as total_fines,
                AVG(fine_amount) as avg_fine,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_count,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count
                FROM violations vl 
                JOIN vehicles v ON v.id = vl.vehicle_id 
                $where_clause";

$summary_stmt = $conn->prepare($summary_sql);
if (!empty($params)) {
    $summary_stmt->bind_param($param_types, ...$params);
}
$summary_stmt->execute();
$summary = $summary_stmt->get_result()->fetch_assoc();

fputcsv($output, ['Total Violations', $summary['total_violations']]);
fputcsv($output, ['Unique Vehicles', $summary['unique_vehicles']]);
fputcsv($output, ['Total Fines', number_format($summary['total_fines'], 2)]);
fputcsv($output, ['Average Fine', number_format($summary['avg_fine'], 2)]);
fputcsv($output, ['Pending Violations', $summary['pending_count']]);
fputcsv($output, ['Paid Violations', $summary['paid_count']]);
fputcsv($output, ['Cancelled Violations', $summary['cancelled_count']]);

// Add export information
fputcsv($output, []);
fputcsv($output, ['EXPORT INFORMATION']);
fputcsv($output, ['Exported By', $_SESSION['username']]);
fputcsv($output, ['Export Date', date('Y-m-d H:i:s')]);
fputcsv($output, ['System', 'Traffic Violation Management System']);

// Add filter information if any filters were applied
if (!empty($plate_filter) || !empty($from_date) || !empty($status_filter) || !empty($violation_type_filter)) {
    fputcsv($output, []);
    fputcsv($output, ['APPLIED FILTERS']);
    
    if (!empty($plate_filter)) {
        fputcsv($output, ['Plate Filter', $plate_filter]);
    }
    if (!empty($from_date) && !empty($to_date)) {
        fputcsv($output, ['Date Range', "$from_date to $to_date"]);
    }
    if (!empty($status_filter)) {
        fputcsv($output, ['Status Filter', ucfirst($status_filter)]);
    }
    if (!empty($violation_type_filter)) {
        fputcsv($output, ['Violation Type Filter', $violation_type_filter]);
    }
}

fclose($output);
exit();
?>