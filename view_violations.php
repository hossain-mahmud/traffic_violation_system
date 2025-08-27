<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Get filter parameters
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

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM violations vl JOIN vehicles v ON v.id = vl.vehicle_id $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];

// Pagination
$records_per_page = 10;
$total_pages = ceil($total_records / $records_per_page);
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Main query with pagination
$sql = "SELECT vl.*, v.plate_number, v.owner_name 
        FROM violations vl 
        JOIN vehicles v ON v.id = vl.vehicle_id 
        $where_clause 
        ORDER BY vl.violation_date DESC 
        LIMIT $records_per_page OFFSET $offset";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$violations = $stmt->get_result();

// Get distinct violation types for filter
$violation_types = $conn->query("SELECT DISTINCT violation_type FROM violations ORDER BY violation_type");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Violations - Traffic Violation System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            line-height: 1.6;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .back-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .filters-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .filter-group label {
            display: block;
            margin-bottom: 0.25rem;
            color: #333;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 0.5rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 0.9rem;
        }

        .filter-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .results-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .results-header {
            padding: 1.5rem;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .results-info {
            color: #666;
            font-size: 0.9rem;
        }

        .table-container {
            overflow-x: auto;
        }

        .violations-table {
            width: 100%;
            border-collapse: collapse;
        }

        .violations-table th,
        .violations-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }

        .violations-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            white-space: nowrap;
        }

        .violations-table tbody tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            font-size: 0.8rem;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .pagination {
            padding: 1.5rem;
            background: #f8f9fa;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .pagination a,
        .pagination span {
            padding: 0.5rem 0.75rem;
            text-decoration: none;
            color: #333;
            border: 1px solid #dee2e6;
            border-radius: 3px;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background: #e9ecef;
        }

        .pagination .current {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .no-results {
            text-align: center;
            padding: 3rem;
            color: #666;
        }

        .no-results .icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .results-header {
                flex-direction: column;
                text-align: center;
            }

            .violations-table {
                font-size: 0.85rem;
            }

            .violations-table th,
            .violations-table td {
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>📋 View All Violations</h1>
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>

    <div class="container">
        <!-- Filters -->
        <div class="filters-card">
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="plate">Plate Number:</label>
                        <input type="text" id="plate" name="plate" value="<?php echo htmlspecialchars($plate_filter); ?>" placeholder="Search by plate">
                    </div>
                    
                    <div class="filter-group">
                        <label for="violation_type">Violation Type:</label>
                        <select id="violation_type" name="violation_type">
                            <option value="">All Types</option>
                            <?php while ($type_row = $violation_types->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($type_row['violation_type']); ?>" 
                                        <?php echo ($violation_type_filter == $type_row['violation_type']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type_row['violation_type']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="status">Status:</label>
                        <select id="status" name="status">
                            <option value="">All Status</option>
                            <option value="pending" <?php echo ($status_filter == 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="paid" <?php echo ($status_filter == 'paid') ? 'selected' : ''; ?>>Paid</option>
                            <option value="cancelled" <?php echo ($status_filter == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="from">From Date:</label>
                        <input type="date" id="from" name="from" value="<?php echo htmlspecialchars($from_date); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="to">To Date:</label>
                        <input type="date" id="to" name="to" value="<?php echo htmlspecialchars($to_date); ?>">
                    </div>
                </div>
                
                <div class="filter-buttons">
                    <button type="submit" class="btn btn-primary">🔍 Filter</button>
                    <a href="view_violations.php" class="btn btn-secondary">🔄 Clear</a>
                    <a href="export_csv.php?<?php echo http_build_query($_GET); ?>" class="btn btn-secondary">📊 Export CSV</a>
                </div>
            </form>
        </div>

        <!-- Results -->
        <div class="results-card">
            <div class="results-header">
                <div class="results-info">
                    Showing <?php echo min($records_per_page, $total_records - $offset); ?> of <?php echo $total_records; ?> violations
                    <?php if (!empty($plate_filter) || !empty($from_date) || !empty($status_filter) || !empty($violation_type_filter)): ?>
                        (filtered)
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($violations->num_rows > 0): ?>
                <div class="table-container">
                    <table class="violations-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $violations->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['plate_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['owner_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['violation_type']); ?></td>
                                    <td><?php echo format_currency($row['fine_amount']); ?></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($row['violation_date'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $row['status']; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="update_violation_status.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                            Update
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php
                        $query_params = $_GET;
                        
                        // Previous page
                        if ($current_page > 1):
                            $query_params['page'] = $current_page - 1;
                        ?>
                            <a href="?<?php echo http_build_query($query_params); ?>">« Previous</a>
                        <?php endif; ?>

                        <?php
                        // Page numbers
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                            $query_params['page'] = $i;
                            if ($i == $current_page):
                        ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?<?php echo http_build_query($query_params); ?>"><?php echo $i; ?></a>
                            <?php endif;
                        endfor; ?>

                        <?php
                        // Next page
                        if ($current_page < $total_pages):
                            $query_params['page'] = $current_page + 1;
                        ?>
                            <a href="?<?php echo http_build_query($query_params); ?>">Next »</a>
                        <?php endif; ?>
                        
                        <span style="margin-left: 1rem; color: #666;">
                            Page <?php echo $current_page; ?> of <?php echo $total_pages; ?>
                        </span>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-results">
                    <div class="icon">🔍</div>
                    <h3>No violations found</h3>
                    <p>No violations match your current filters. Try adjusting your search criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>