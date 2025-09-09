<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$message_type = '';
$vehicle = null;

// Get vehicle ID
$vehicle_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($vehicle_id <= 0) {
    header("Location: manage_vehicles.php");
    exit();
}

// Get vehicle data
$stmt = $conn->prepare("SELECT * FROM vehicles WHERE id = ?");
$stmt->bind_param("i", $vehicle_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage_vehicles.php");
    exit();
}

$vehicle = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $plate = strtoupper(sanitize_input($_POST['plate']));
    $owner = sanitize_input($_POST['owner']);
    $type = sanitize_input($_POST['type']);
    
    // Validate inputs
    if (empty($plate) || empty($owner) || empty($type)) {
        $message = "All fields are required!";
        $message_type = "error";
    } elseif (!validate_plate($plate)) {
        $message = "Invalid plate number format! Use format like ABC-123 or ABC123";
        $message_type = "error";
    } else {
        // Check if plate already exists for other vehicles
        $check_stmt = $conn->prepare("SELECT id FROM vehicles WHERE plate_number = ? AND id != ?");
        $check_stmt->bind_param("si", $plate, $vehicle_id);
        $check_stmt->execute();
        
        if ($check_stmt->get_result()->num_rows > 0) {
            $message = "Another vehicle with plate number '$plate' already exists!";
            $message_type = "error";
        } else {
            // Update vehicle
            $update_stmt = $conn->prepare("UPDATE vehicles SET plate_number = ?, owner_name = ?, vehicle_type = ? WHERE id = ?");
            $update_stmt->bind_param("sssi", $plate, $owner, $type, $vehicle_id);
            
            if ($update_stmt->execute()) {
                $message = "Vehicle updated successfully!";
                $message_type = "success";
                
                // Update vehicle data
                $vehicle['plate_number'] = $plate;
                $vehicle['owner_name'] = $owner;
                $vehicle['vehicle_type'] = $type;
            } else {
                $message = "Error updating vehicle: " . $conn->error;
                $message_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Vehicle - Traffic Violation System</title>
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

        .vehicle-info {
            background: #e3f2fd;
            color: #1976d2;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
            text-align: center;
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

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-group small {
            color: #666;
            font-size: 0.85rem;
            margin-top: 0.25rem;
            display: block;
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

            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>✏️ Edit Vehicle</h1>
            <a href="manage_vehicles.php" class="back-btn">← Back to Manage Vehicles</a>
        </div>
    </div>

    <div class="container">
        <div class="form-card">
            <h1>Edit Vehicle Information</h1>

            <div class="vehicle-info">
                <strong>Editing Vehicle ID:</strong> <?php echo $vehicle['id']; ?><br>
                <strong>Originally Registered:</strong> <?php echo date('M j, Y g:i A', strtotime($vehicle['created_at'])); ?>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="plate">Plate Number:</label>
                    <input type="text" id="plate" name="plate" required 
                           value="<?php echo htmlspecialchars($vehicle['plate_number']); ?>"
                           placeholder="e.g., ABC-123 or XYZ456">
                    <small>Enter plate number (letters, numbers, and hyphens allowed)</small>
                </div>

                <div class="form-group">
                    <label for="owner">Owner Name:</label>
                    <input type="text" id="owner" name="owner" required 
                           value="<?php echo htmlspecialchars($vehicle['owner_name']); ?>"
                           placeholder="e.g., John Doe">
                    <small>Full name of the vehicle owner</small>
                </div>

                <div class="form-group">
                    <label for="type">Vehicle Type:</label>
                    <select id="type" name="type" required>
                        <option value="">Select vehicle type</option>
                        <option value="Car" <?php echo ($vehicle['vehicle_type'] == 'Car') ? 'selected' : ''; ?>>Car</option>
                        <option value="Motorcycle" <?php echo ($vehicle['vehicle_type'] == 'Motorcycle') ? 'selected' : ''; ?>>Motorcycle</option>
                        <option value="Truck" <?php echo ($vehicle['vehicle_type'] == 'Truck') ? 'selected' : ''; ?>>Truck</option>
                        <option value="Van" <?php echo ($vehicle['vehicle_type'] == 'Van') ? 'selected' : ''; ?>>Van</option>
                        <option value="Bus" <?php echo ($vehicle['vehicle_type'] == 'Bus') ? 'selected' : ''; ?>>Bus</option>
                        <option value="Tricycle" <?php echo ($vehicle['vehicle_type'] == 'Tricycle') ? 'selected' : ''; ?>>Tricycle</option>
                        <option value="Jeepney" <?php echo ($vehicle['vehicle_type'] == 'Jeepney') ? 'selected' : ''; ?>>Jeepney</option>
                        <option value="Other" <?php echo ($vehicle['vehicle_type'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                    <small>Select the type of vehicle</small>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Update Vehicle</button>
                    <a href="manage_vehicles.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
