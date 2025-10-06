-- Vehicle Management Log System Database Setup
-- Run this SQL script in phpMyAdmin to create the database and tables

CREATE DATABASE IF NOT EXISTS vehicle_log_system;
USE vehicle_log_system;

-- Admin table
CREATE TABLE admin (
    admin_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin123)
INSERT INTO admin (username, password, full_name, email) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@vehiclelog.com');

-- Vehicles table
CREATE TABLE vehicles (
    vehicle_id INT PRIMARY KEY AUTO_INCREMENT,
    vehicle_name VARCHAR(50) NOT NULL,
    registration_no VARCHAR(20) NOT NULL UNIQUE,
    model_year INT NOT NULL,
    fuel_type VARCHAR(20) NOT NULL,
    status VARCHAR(20) DEFAULT 'Active',
    purchase_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Drivers table
CREATE TABLE drivers (
    driver_id INT PRIMARY KEY AUTO_INCREMENT,
    driver_name VARCHAR(50) NOT NULL,
    license_no VARCHAR(30) NOT NULL UNIQUE,
    contact_no VARCHAR(15) NOT NULL,
    address TEXT,
    hire_date DATE,
    status VARCHAR(20) DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Trip logs table
CREATE TABLE trip_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    vehicle_id INT NOT NULL,
    driver_id INT NOT NULL,
    date DATE NOT NULL,
    start_km INT NOT NULL,
    end_km INT NOT NULL,
    fuel_used FLOAT DEFAULT 0,
    purpose VARCHAR(255),
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES drivers(driver_id) ON DELETE CASCADE
);

-- Maintenance table
CREATE TABLE maintenance (
    maintenance_id INT PRIMARY KEY AUTO_INCREMENT,
    vehicle_id INT NOT NULL,
    service_date DATE NOT NULL,
    description TEXT NOT NULL,
    cost FLOAT DEFAULT 0,
    service_type VARCHAR(50),
    next_service_km INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id) ON DELETE CASCADE
);

-- Sample data for testing
INSERT INTO vehicles (vehicle_name, registration_no, model_year, fuel_type, status) VALUES
('Honda City', 'TN 56 AB 1234', 2022, 'Petrol', 'Active'),
('Maruti Swift', 'TN 56 CD 5678', 2021, 'Petrol', 'Active'),
('Mahindra Bolero', 'TN 56 EF 9012', 2020, 'Diesel', 'Under Maintenance');

INSERT INTO drivers (driver_name, license_no, contact_no, address) VALUES
('Ramesh Kumar', 'TN45/2020/00987', '9876543210', 'Erode, Tamil Nadu'),
('Suresh Babu', 'TN45/2019/00654', '9876543211', 'Salem, Tamil Nadu'),
('Ganesh Raj', 'TN45/2021/00321', '9876543212', 'Coimbatore, Tamil Nadu');
