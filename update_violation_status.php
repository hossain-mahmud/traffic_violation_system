<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$message_type = '';
$violation = null;

// Get violation ID
$violation_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($violation_id <= 0) {
    header("Location: view_violations.php");
    exit();
}

// Get violation data with vehicle info
$stmt = $conn->prepare("
    SELECT vl.*, v.plate_number, v.owner_name, v.vehicle_type 
    FROM violations vl 
    JOIN vehicles v ON v.id = vl.vehicle_id 
    WHERE vl.id = ?
");
$stmt->bind_param("i", $violation_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: view_violations.php");
    exit();
}

$violation = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_status = sanitize_input($_POST['status']);
    $notes = sanitize_input($_POST['notes'] ?? '');
    
    if (empty($new_status) || !in_array($new_status, ['pending', 'paid', 'cancelled'])) {
        $message = "Please select a valid status!";
        $message_type = "error";
    } else {
        // Update violation status
        $update_stmt = $conn->prepare("UPDATE violations SET status = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_status, $violation_id);
        
        if ($update_stmt->execute()) {
            $message = "Violation status updated successfully!";
            $message_type = "success";
            
            // Update violation data
            $violation['status'] = $new_status;
        } else {
            $message = "Error updating violation status: " . $conn->error;
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Violation Status - Traffic Violation System</title>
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
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .form-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-card h1 {
            color: #333;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .violation-details {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border-left: 4px solid #667eea;
        }

        .violation-details h3 {
            color: #333;
            margin-bottom: 1rem;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .detail-label {
            font-weight: 500;
            color: #666;
        }

        .detail-value {
            font-weight: 600;
            color: #333;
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

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }

        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-group small {
            color: #666;
            font-size: 0.85rem;
            margin-top: 0.25rem;
            display: block;
        }

        .status-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .status-option {
            padding: 1rem;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }

        .status-option:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }

        .status-option.selected {
            border-color: #667eea;
            background: #667eea;
            color: white;
        }

        .status-option input[type="radio"] {
            display: none;
        }

        .status-option .icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            display: block;
        }

        .status-option .title {
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .status-option .description {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }

            .status-options {
                grid-template-columns: 1fr;
            }

            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>📋 Update Violation Status</h1>
            <a href="view_violations.php" class="back-btn">← Back to Violations</a>
        </div>
    </div>

    <div class="container">
        <div class="form-card">
            <h1>Update Violation Status</h1>

            <!-- Violation Details -->
            <div class="violation-details">
                <h3>Violation Details</h3>
                <div class="detail-grid">
                    <div class="detail-item">
                        <span class="detail-label">Violation ID:</span>
                        <span class="detail-value">#<?php echo $violation['id']; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Plate Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($violation['plate_number']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Owner:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($violation['owner_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Vehicle Type:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($violation['vehicle_type']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Violation Type:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($violation['violation_type']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Fine Amount:</span>
                        <span class="detail-value"><?php echo format_currency($violation['fine_amount']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Current Status:</span>
                        <span class="detail-value">
                            <span class="status-badge status-<?php echo $violation['status']; ?>">
                                <?php echo ucfirst($violation['status']); ?>
                            </span>
                        </span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Date:</span>
                        <span class="detail-value"><?php echo date('M j, Y g:i A', strtotime($violation['violation_date'])); ?></span>
                    </div>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Select New Status:</label>
                    <div class="status-options">
                        <label class="status-option <?php echo ($violation['status'] == 'pending') ? 'selected' : ''; ?>">
                            <input type="radio" name="status" value="pending" <?php echo ($violation['status'] == 'pending') ? 'checked' : ''; ?>>
                            <span class="icon">⏳</span>
                            <div class="title">Pending</div>
                            <div class="description">Awaiting payment</div>
                        </label>
                        
                        <label class="status-option <?php echo ($violation['status'] == 'paid') ? 'selected' : ''; ?>">
                            <input type="radio" name="status" value="paid" <?php echo ($violation['status'] == 'paid') ? 'checked' : ''; ?>>
                            <span class="icon">✅</span>
                            <div class="title">Paid</div>
                            <div class="description">Fine has been paid</div>
                        </label>
                        
                        <label class="status-option <?php echo ($violation['status'] == 'cancelled') ? 'selected' : ''; ?>">
                            <input type="radio" name="status" value="cancelled" <?php echo ($violation['status'] == 'cancelled') ? 'checked' : ''; ?>>
                            <span class="icon">❌</span>
                            <div class="title">Cancelled</div>
                            <div class="description">Violation cancelled</div>
                        </label>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Update Status</button>
                    <a href="view_violations.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Handle status option selection
        document.querySelectorAll('.status-option').forEach(option => {
            option.addEventListener('click', function() {
                // Remove selected class from all options
                document.querySelectorAll('.status-option').forEach(opt => opt.classList.remove('selected'));
                
                // Add selected class to clicked option
                this.classList.add('selected');
                
                // Check the radio button
                this.querySelector('input[type="radio"]').checked = true;
            });
        });
    </script>
</body>
</html>
