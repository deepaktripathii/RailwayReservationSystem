-- Create database
CREATE DATABASE IF NOT EXISTS railway_reservation;
USE railway_reservation;

-- Create trains table
CREATE TABLE IF NOT EXISTS trains (
    id INT AUTO_INCREMENT PRIMARY KEY,
    train_number VARCHAR(10) NOT NULL UNIQUE,
    train_name VARCHAR(100) NOT NULL,
    source VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    total_seats INT NOT NULL DEFAULT 100,
    available_seats INT NOT NULL DEFAULT 100,
    class ENUM('1A', '2A', '3A', 'SL') NOT NULL,
    fare DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pnr VARCHAR(10) NOT NULL UNIQUE,
    train_number VARCHAR(10) NOT NULL,
    passenger_name VARCHAR(100) NOT NULL,
    age INT NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    phone VARCHAR(15) NOT NULL,
    email VARCHAR(100) NOT NULL,
    source VARCHAR(100) NOT NULL,
    destination VARCHAR(100) NOT NULL,
    travel_date DATE NOT NULL,
    class ENUM('1A', '2A', '3A', 'SL') NOT NULL,
    seats INT NOT NULL DEFAULT 1,
    status ENUM('Confirmed', 'Cancelled', 'Waiting') NOT NULL DEFAULT 'Confirmed',
    booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (train_number) REFERENCES trains(train_number) ON DELETE CASCADE
);

-- Create admin table (optional)
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample trains
INSERT INTO trains (train_number, train_name, source, destination, departure_time, arrival_time, total_seats, available_seats, class, fare) VALUES
('12301', 'Rajdhani Express', 'New Delhi', 'Mumbai', '16:55:00', '08:35:00', 100, 100, '1A', 3500.00),
('12302', 'Rajdhani Express', 'Mumbai', 'New Delhi', '16:40:00', '08:35:00', 100, 100, '1A', 3500.00),
('12951', 'Mumbai Rajdhani', 'New Delhi', 'Mumbai', '16:50:00', '08:25:00', 150, 150, '2A', 2200.00),
('12952', 'Mumbai Rajdhani', 'Mumbai', 'New Delhi', '17:05:00', '09:40:00', 150, 150, '2A', 2200.00),
('12009', 'Shatabdi Express', 'New Delhi', 'Lucknow', '06:00:00', '12:15:00', 120, 120, '2A', 1500.00),
('12010', 'Shatabdi Express', 'Lucknow', 'New Delhi', '15:35:00', '21:55:00', 120, 120, '2A', 1500.00),
('12430', 'Ndls Lko Ac Sf', 'New Delhi', 'Lucknow', '22:25:00', '06:05:00', 200, 200, '3A', 800.00),
('12429', 'Lko Ndls Ac Sf', 'Lucknow', 'New Delhi', '23:05:00', '07:05:00', 200, 200, '3A', 800.00),
('12869', 'Csmt Hw Sf Exp', 'Mumbai', 'Haridwar', '11:40:00', '08:25:00', 180, 180, 'SL', 450.00),
('12870', 'Hw Csmt Sf Exp', 'Haridwar', 'Mumbai', '23:45:00', '21:35:00', 180, 180, 'SL', 450.00),
('12017', 'Dehradun Shatabdi', 'New Delhi', 'Dehradun', '06:50:00', '12:35:00', 150, 150, '2A', 1200.00),
('12018', 'Dehradun Shatabdi', 'Dehradun', 'New Delhi', '17:10:00', '22:55:00', 150, 150, '2A', 1200.00),
('12423', 'Rajdhani Express', 'New Delhi', 'Dibrugarh', '10:40:00', '10:10:00', 100, 100, '1A', 4500.00),
('12424', 'Rajdhani Express', 'Dibrugarh', 'New Delhi', '12:40:00', '14:55:00', 100, 100, '1A', 4500.00),
('22691', 'Rajdhani Express', 'New Delhi', 'Bangalore', '20:00:00', '04:45:00', 120, 120, '2A', 3000.00),
('22692', 'Rajdhani Express', 'Bangalore', 'New Delhi', '20:00:00', '05:50:00', 120, 120, '2A', 3000.00),
('12627', 'Karnataka Express', 'New Delhi', 'Bangalore', '21:15:00', '06:25:00', 200, 200, '3A', 1450.00),
('12841', 'Howrah Mail', 'Kolkata', 'Chennai', '20:15:00', '15:30:00', 180, 180, '2A', 2100.00),
('12723', 'Hyderabad Express', 'Hyderabad', 'Mumbai', '18:45:00', '07:10:00', 220, 220, 'SL', 600.00),
('12903', 'Golden Temple Mail', 'Mumbai', 'Amritsar', '18:55:00', '22:35:00', 160, 160, '3A', 1200.00),
('12229', 'Lucknow Mail', 'Lucknow', 'New Delhi', '22:00:00', '06:30:00', 170, 170, '2A', 950.00),
('11077', 'Jhelum Express', 'Pune', 'Jammu Tawi', '17:20:00', '06:10:00', 190, 190, '3A', 1800.00),
('12615', 'GT Express', 'Chennai', 'New Delhi', '17:00:00', '06:30:00', 180, 180, '2A', 2200.00),
('12616', 'GT Express', 'New Delhi', 'Chennai', '18:00:00', '07:15:00', 180, 180, '2A', 2200.00),
('12137', 'Punjab Mail', 'Mumbai', 'Firozpur', '19:20:00', '05:30:00', 200, 200, 'SL', 700.00),
('12138', 'Punjab Mail', 'Firozpur', 'Mumbai', '20:40:00', '06:50:00', 200, 200, 'SL', 700.00),
('12267', 'Duronto Express', 'Mumbai', 'Ahmedabad', '23:00:00', '05:00:00', 150, 150, '3A', 1300.00),
('12268', 'Duronto Express', 'Ahmedabad', 'Mumbai', '23:45:00', '05:40:00', 150, 150, '3A', 1300.00),
('12419', 'Gomti Express', 'Lucknow', 'New Delhi', '06:00:00', '12:30:00', 160, 160, '2A', 1100.00),
('12420', 'Gomti Express', 'New Delhi', 'Lucknow', '15:00:00', '21:20:00', 160, 160, '2A', 1100.00),
('12565', 'Bihar Sampark Kranti', 'Darbhanga', 'New Delhi', '20:25:00', '14:00:00', 180, 180, '3A', 1000.00),
('12566', 'Bihar Sampark Kranti', 'New Delhi', 'Darbhanga', '20:35:00', '13:45:00', 180, 180, '3A', 1000.00);

-- Insert sample admin user (username: admin, password: admin123)
-- Password is hashed using PHP password_hash() - this is just a placeholder
INSERT INTO admin (username, password) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');


-- Create indexes for better performance
CREATE INDEX idx_train_route ON trains(source, destination);
CREATE INDEX idx_booking_pnr ON bookings(pnr);
CREATE INDEX idx_booking_status ON bookings(status);
CREATE INDEX idx_booking_travel_date ON bookings(travel_date);