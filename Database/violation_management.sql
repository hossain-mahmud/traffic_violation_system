-- Create the database
CREATE DATABASE IF NOT EXISTS traffic_system;
USE traffic_system;

-- Create vehicles table
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plate_number VARCHAR(20) UNIQUE NOT NULL,
    owner_name VARCHAR(100) NOT NULL,
    vehicle_type VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create violations table
CREATE TABLE violations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT NOT NULL,
    violation_type VARCHAR(100) NOT NULL,
    fine_amount DECIMAL(10,2) NOT NULL,
    violation_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'paid', 'cancelled') DEFAULT 'pending',
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
);

-- Insert a default admin user (username: admin, password: admin123)
INSERT INTO users (username, password) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert sample data for testing
INSERT INTO vehicles (plate_number, owner_name, vehicle_type) VALUES
('ABC-123', 'John Doe', 'Car'),
('XYZ-456', 'Jane Smith', 'Motorcycle'),
('DEF-789', 'Bob Johnson', 'Truck');

INSERT INTO violations (vehicle_id, violation_type, fine_amount) VALUES
(1, 'Speeding', 500.00),
(1, 'Illegal Parking', 200.00),
(2, 'No Helmet', 300.00),
(3, 'Overloading', 1000.00);