<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Get statistics
$total_vehicles = $conn->query("SELECT COUNT(*) as count FROM vehicles")->fetch_assoc()['count'];
$total_violations = $conn->query("SELECT COUNT(*) as count FROM violations")->fetch_assoc()['count'];
$total_fines = $conn->query("SELECT SUM(fine_amount) as total FROM violations")->fetch_assoc()['total'] ?? 0;
$pending_violations = $conn->query("SELECT COUNT(*) as count FROM violations WHERE status = 'pending'")->fetch_assoc()['count'];

// Get recent violations
$recent_violations = $conn->query("
    SELECT v.plate_number, vl.violation_type, vl.fine_amount, vl.violation_date 
    FROM violations vl 
    JOIN vehicles v ON v.id = vl.vehicle_id 
    ORDER BY vl.violation_date DESC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Traffic Violation System</title>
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
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo h1 {
            font-size: 1.5rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 0.5rem 1rem;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
        }

        .stat-card .icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .stat-card .number {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 0.5rem;
        }

        .stat-card .label {
            color: #666;
            font-size: 0.9rem;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }

        .nav-card, .recent-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1.5rem;
        }

        .nav-card h2, .recent-card h2 {
            margin-bottom: 1.5rem;
            color: #333;
        }

        .nav-menu {
            list-style: none;
        }

        .nav-menu li {
            margin-bottom: 0.5rem;
        }

        .nav-menu a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem;
            text-decoration: none;
            color: #333;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .nav-menu a:hover {
            background: #f0f0f0;
            transform: translateX(5px);
        }

        .nav-menu .icon {
            font-size: 1.2rem;
        }

        .recent-table {
            width: 100%;
            border-collapse: collapse;
        }

        .recent-table th,
        .recent-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .recent-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .recent-table tr:hover {
            background: #f8f9fa;
        }

        @media (max-width: 768px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
            
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">
                <h1>🚦 Traffic Violation System</h1>
            </div>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">🚗</div>
                <div class="number"><?php echo $total_vehicles; ?></div>
                <div class="label">Total Vehicles</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">⚠️</div>
                <div class="number"><?php echo $total_violations; ?></div>
                <div class="label">Total Violations</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">💰</div>
                <div class="number"><?php echo format_currency($total_fines); ?></div>
                <div class="label">Total Fines</div>
            </div>
            
            <div class="stat-card">
                <div class="icon">⏳</div>
                <div class="number"><?php echo $pending_violations; ?></div>
                <div class="label">Pending Violations</div>
            </div>
        </div>

        <div class="main-grid">
            <div class="nav-card">
                <h2>Quick Actions</h2>
                <ul class="nav-menu">
                    <li>
                        <a href="add_vehicle.php">
                            <span class="icon">➕</span>
                            <span>Add New Vehicle</span>
                        </a>
                    </li>
                    <li>
                        <a href="add_violation.php">
                            <span class="icon">📝</span>
                            <span>Record Violation</span>
                        </a>
                    </li>
                    <li>
                        <a href="view_violations.php">
                            <span class="icon">👁️</span>
                            <span>View All Violations</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_vehicles.php">
                            <span class="icon">🔧</span>
                            <span>Manage Vehicles</span>
                        </a>
                    </li>
                    <li>
                        <a href="export_csv.php">
                            <span class="icon">📊</span>
                            <span>Export Data (CSV)</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="recent-card">
                <h2>Recent Violations</h2>
                <table class="recent-table">
                    <thead>
                        <tr>
                            <th>Plate Number</th>
                            <th>Violation Type</th>
                            <th>Fine Amount</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_violations->num_rows > 0): ?>
                            <?php while($row = $recent_violations->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['plate_number']); ?></td>
                                    <td><?php echo htmlspecialchars($row['violation_type']); ?></td>
                                    <td><?php echo format_currency($row['fine_amount']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($row['violation_date'])); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #666;">No violations recorded yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>