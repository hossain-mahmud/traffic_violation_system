<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $plate = strtoupper(sanitize_input($_POST['plate']));
    $violation_type = sanitize_input($_POST['violation']);
    $fine = floatval($_POST['fine']);
    
    // Validate inputs
    if (empty($plate) || empty($violation_type) || $fine <= 0) {
        $message = "All fields are required and fine amount must be greater than 0!";
        $message_type = "error";
    } else {
        // Check if vehicle exists
        $stmt = $conn->prepare("SELECT id, owner_name FROM vehicles WHERE plate_number = ?");
        $stmt->bind_param("s", $plate);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $message = "Vehicle with plate number '$plate' not found! Please register the vehicle first.";
            $message_type = "error";
        } else {
            $vehicle = $result->fetch_assoc();
            $vehicle_id = $vehicle['id'];
            
            // Insert violation
            $stmt = $conn->prepare("INSERT INTO violations (vehicle_id, violation_type, fine_amount) VALUES (?, ?, ?)");
            $stmt->bind_param("isd", $vehicle_id, $violation_type, $fine);
            
            if ($stmt->execute()) {
                $message = "Violation recorded successfully for vehicle '$plate'!";
                $message_type = "success";
                
                // Clear form data
                $_POST = array();
            } else {
                $message = "Error recording violation: " . $conn->error;
                $message_type = "error";
            }
        }
    }
}

// Get list of vehicles for autocomplete/suggestions
$vehicles_query = $conn->query("SELECT plate_number, owner_name FROM vehicles ORDER BY plate_number");
$vehicles = [];
while ($row = $vehicles_query->fetch_assoc()) {
    $vehicles[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Violation - Traffic Violation System</title>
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
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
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

        .suggestions {
            position: relative;
        }

        .suggestions-list {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 5px 5px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }

        .suggestion-item {
            padding: 0.75rem;
            cursor: pointer;
            border-bottom: 1px solid #eee;
        }

        .suggestion-item:hover {
            background: #f0f0f0;
        }

        .quick-amounts {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }

        .amount-btn {
            background: #e9ecef;
            color: #495057;
            border: none;
            padding: 0.25rem 0.5rem;
            border-radius: 3px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: background 0.3s;
        }

        .amount-btn:hover {
            background: #dee2e6;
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

            .quick-amounts {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>⚠️ Record Traffic Violation</h1>
            <a href="dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
    </div>

    <div class="container">
        <div class="form-card">
            <h1>Violation Record Form</h1>

            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="plate">Vehicle Plate Number:</label>
                    <div class="suggestions">
                        <input type="text" id="plate" name="plate" required 
                               value="<?php echo isset($_POST['plate']) ? htmlspecialchars($_POST['plate']) : ''; ?>"
                               placeholder="Enter plate number"
                               autocomplete="off">
                        <div class="suggestions-list" id="suggestions"></div>
                    </div>
                    <small>Start typing to see registered vehicles</small>
                </div>

                <div class="form-group">
                    <label for="violation">Violation Type:</label>
                    <select id="violation" name="violation" required>
                        <option value="">Select violation type</option>
                        <option value="Speeding" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'Speeding') ? 'selected' : ''; ?>>Speeding</option>
                        <option value="Illegal Parking" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'Illegal Parking') ? 'selected' : ''; ?>>Illegal Parking</option>
                        <option value="No Helmet" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'No Helmet') ? 'selected' : ''; ?>>No Helmet (Motorcycle)</option>
                        <option value="Red Light Violation" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'Red Light Violation') ? 'selected' : ''; ?>>Red Light Violation</option>
                        <option value="Overloading" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'Overloading') ? 'selected' : ''; ?>>Overloading</option>
                        <option value="No License" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'No License') ? 'selected' : ''; ?>>No License</option>
                        <option value="No Registration" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'No Registration') ? 'selected' : ''; ?>>No Registration</option>
                        <option value="Reckless Driving" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'Reckless Driving') ? 'selected' : ''; ?>>Reckless Driving</option>
                        <option value="Drunk Driving" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'Drunk Driving') ? 'selected' : ''; ?>>Drunk Driving</option>
                        <option value="Other" <?php echo (isset($_POST['violation']) && $_POST['violation'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                    <small>Select the type of traffic violation</small>
                </div>

                <div class="form-group">
                    <label for="fine">Fine Amount (৳):</label>
                    <input type="number" id="fine" name="fine" required step="0.01" min="0" 
                           value="<?php echo isset($_POST['fine']) ? htmlspecialchars($_POST['fine']) : ''; ?>"
                           placeholder="0.00">
                    <div class="quick-amounts">
                        <button type="button" class="amount-btn" onclick="setAmount(200)">৳ 200</button>
                        <button type="button" class="amount-btn" onclick="setAmount(300)">৳ 300</button>
                        <button type="button" class="amount-btn" onclick="setAmount(500)">৳ 500</button>
                        <button type="button" class="amount-btn" onclick="setAmount(1000)">৳ 1,000</button>
                        <button type="button" class="amount-btn" onclick="setAmount(1500)">৳ 1,500</button>
                        <button type="button" class="amount-btn" onclick="setAmount(2000)">৳ 2,000</button>
                    </div>
                    <small>Enter the fine amount or click quick amount buttons</small>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">Record Violation</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Vehicle data for autocomplete
        const vehicles = <?php echo json_encode($vehicles); ?>;
        
        const plateInput = document.getElementById('plate');
        const suggestionsList = document.getElementById('suggestions');

        plateInput.addEventListener('input', function() {
            const query = this.value.toUpperCase();
            
            if (query.length < 2) {
                suggestionsList.style.display = 'none';
                return;
            }

            const matches = vehicles.filter(vehicle => 
                vehicle.plate_number.includes(query) || 
                vehicle.owner_name.toUpperCase().includes(query)
            );

            if (matches.length > 0) {
                suggestionsList.innerHTML = '';
                matches.forEach(vehicle => {
                    const div = document.createElement('div');
                    div.className = 'suggestion-item';
                    div.innerHTML = `<strong>${vehicle.plate_number}</strong> - ${vehicle.owner_name}`;
                    div.addEventListener('click', function() {
                        plateInput.value = vehicle.plate_number;
                        suggestionsList.style.display = 'none';
                    });
                    suggestionsList.appendChild(div);
                });
                suggestionsList.style.display = 'block';
            } else {
                suggestionsList.style.display = 'none';
            }
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!plateInput.contains(e.target) && !suggestionsList.contains(e.target)) {
                suggestionsList.style.display = 'none';
            }
        });

        // Quick amount buttons
        function setAmount(amount) {
            document.getElementById('fine').value = amount;
        }
    </script>
</body>
</html>