<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$message_type = '';

// Handle delete action
if (isset($_POST['delete_vehicle'])) {
    $vehicle_id = intval($_POST['vehicle_id']);
    
    // Check if vehicle has violations
    $check_violations = $conn->prepare("SELECT COUNT(*) as count FROM violations WHERE vehicle_id = ?");
    $check_violations->bind_param("i", $vehicle_id);
    $check_violations->execute();
    $violation_count = $check_violations->get_result()->fetch_assoc()['count'];
    
    if ($violation_count > 0) {
        $message = "Cannot delete vehicle. It has $violation_count violation(s) recorded.";
        $message_type = "error";
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM vehicles WHERE id = ?");
        $delete_stmt->bind_param("i", $vehicle_id);
        
        if ($delete_stmt->execute()) {
            $message = "Vehicle deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting vehicle: " . $conn->error;
            $message_type = "error";
        }
    }
}

// Get search parameter
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

// Build query with search
$where_clause = '';
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_clause = "WHERE plate_number LIKE ? OR owner_name LIKE ? OR vehicle_type LIKE ?";
    $search_param = '%' . $search . '%';
    $params = [$search_param, $search_param, $search_param];
    $param_types = 'sss';
}

// Pagination
$records_per_page = 15;
$current_page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($current_page - 1) * $records_per_page;

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM vehicles $where_clause";
$count_stmt = $conn->prepare($count_sql);
if (!empty($params)) {
    $count_stmt->bind_param($param_types, ...$params);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_records / $records_per_page);

// Main query
$sql = "SELECT v.*, 
        (SELECT COUNT(*) FROM violations WHERE vehicle_id = v.id) as violation_count,
        (SELECT SUM(fine_amount) FROM violations WHERE vehicle_id = v.id) as total_fines
        FROM vehicles v 
        $where_clause 
        ORDER BY v.created_at DESC 
        LIMIT $records_per_page OFFSET $offset";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$vehicles = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Vehicles - Traffic Violation System</title>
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

        .search-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .search-form {
            display: flex;
            gap: 1rem;
            align-items: end;
        }

        .search-input {
            flex: 1;
        }

        .search-input label {
            display: block;
            margin-bottom: 0.25rem;
            color: #333;
            font-weight: 500;
        }

        .search-input input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 1rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-size: 1rem;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .message {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-weight: 500;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .vehicles-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .vehicles-header {
            padding: 1.5rem;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .table-container {
            overflow-x: auto;
        }

        .vehicles-table {
            width: 100%;
            border-collapse: collapse;
        }

        .vehicles-table th,
        .vehicles-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }

        .vehicles-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            white-space: nowrap;
        }

        .vehicles-table tbody tr:hover {
            background: #f8f9fa;
        }

        .actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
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

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }

        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 2rem;
            border-radius: 10px;
            max-width: 400px;
            text-align: center;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            justify-content: center;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .search-form {
                flex-direction: column;
                align-items: stretch;
            }

            .vehicles-header {
                flex-direction: column;
                text-align: center;
            }

            .vehicles-table {
                font-size: 0.85rem;
            }

            .vehicles-table th,
            .vehicles-table td {
                padding: 0.5rem;
            }

            .actions {
                flex-direction: column;
                gap: 0.25rem;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>🔧 Manage Vehicles</h1>
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>

    <div class="container">
        <!-- Search -->
        <div class="search-card">
            <form method="GET" class="search-form">
                <div class="search-input">
                    <label for="search">Search Vehicles:</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           placeholder="Search by plate number, owner name, or vehicle type">
                </div>
                <button type="submit" class="btn btn-primary">🔍 Search</button>
                <a href="manage_vehicles.php" class="btn btn-secondary">🔄 Clear</a>
                <a href="add_vehicle.php" class="btn btn-success">➕ Add Vehicle</a>
            </form>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Results -->
        <div class="vehicles-card">
            <div class="vehicles-header">
                <div>
                    Showing <?php echo min($records_per_page, $total_records - $offset); ?> of <?php echo $total_records; ?> vehicles
                    <?php if (!empty($search)): ?>
                        (filtered)
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($vehicles->num_rows > 0): ?>
                <div class="table-container">
                    <table class="vehicles-table">
                        <thead>
                            <tr>
                                <th>Plate Number</th>
                                <th>Owner Name</th>
                                <th>Vehicle Type</th>
                                <th>Violations</th>
                                <th>Total Fines</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $vehicles->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['plate_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['owner_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['vehicle_type']); ?></td>
                                    <td><?php echo intval($row['violation_count']); ?></td>
                                    <td><?php echo $row['total_fines'] ? format_currency($row['total_fines']) : '₱0.00'; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <div class="actions">
                                            <a href="edit_vehicle.php?id=<?php echo $row['id']; ?>" 
                                               class="btn btn-primary btn-sm">Edit</a>
                                            <?php if ($row['violation_count'] == 0): ?>
                                                <button type="button" class="btn btn-danger btn-sm" 
                                                        onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['plate_number']); ?>')">
                                                    Delete
                                                </button>
                                            <?php endif; ?>
                                            <a href="view_violations.php?plate=<?php echo urlencode($row['plate_number']); ?>" 
                                               class="btn btn-secondary btn-sm">Violations</a>
                                        </div>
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
                        
                        if ($current_page > 1):
                            $query_params['page'] = $current_page - 1;
                        ?>
                            <a href="?<?php echo http_build_query($query_params); ?>">« Previous</a>
                        <?php endif; ?>

                        <?php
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
                    <div class="icon">🚗</div>
                    <h3>No vehicles found</h3>
                    <p>No vehicles match your search criteria.</p>
                    <a href="add_vehicle.php" class="btn btn-success" style="margin-top: 1rem;">Add First Vehicle</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Delete</h3>
            <p>Are you sure you want to delete vehicle <strong id="vehiclePlate"></strong>?</p>
            <p><em>This action cannot be undone.</em></p>
            <div class="modal-buttons">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="vehicle_id" id="deleteVehicleId">
                    <button type="submit" name="delete_vehicle" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function confirmDelete(vehicleId, plateNumber) {
            document.getElementById('deleteVehicleId').value = vehicleId;
            document.getElementById('vehiclePlate').textContent = plateNumber;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>