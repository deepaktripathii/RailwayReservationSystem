<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'railway_reservation');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $conn->connect_error
    ]));
}

// Set charset to utf8
$conn->set_charset("utf8");

// Function to sanitize input
function sanitize($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

// Function to generate PNR
function generatePNR() {
    return str_pad(rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
}

// Function to send booking confirmation email
function sendBookingConfirmationEmail($email, $pnr, $train, $passenger_name, $travel_date, $class, $seats, $source, $destination, $total_fare = null) {
    $subject = "Railway Booking Confirmation - PNR: " . $pnr;
    
    $message = "
    <html>
    <head>
        <title>Booking Confirmation</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .booking-details { background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0; }
            .pnr { font-size: 24px; font-weight: bold; color: #667eea; text-align: center; margin: 20px 0; }
            .footer { background: #f8f9fa; padding: 15px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>Indian Railways</h1>
            <h2>Booking Confirmation</h2>
        </div>
        
        <div class='content'>
            <p>Dear " . htmlspecialchars($passenger_name) . ",</p>
            
            <p>Your train ticket has been successfully booked! Please find the details below:</p>
            
            <div class='pnr'>PNR: " . $pnr . "</div>
            
            <div class='booking-details'>
                <h3>Journey Details</h3>
                <p><strong>Train:</strong> " . htmlspecialchars($train['train_name']) . " (" . $train['train_number'] . ")</p>
                <p><strong>Route:</strong> " . htmlspecialchars($source) . " → " . htmlspecialchars($destination) . "</p>
                <p><strong>Date:</strong> " . date('d M Y', strtotime($travel_date)) . "</p>
                <p><strong>Class:</strong> " . $class . "</p>
                <p><strong>Seats:</strong> " . $seats . "</p>
                " . ($total_fare !== null ? "<p><strong>Total Fare:</strong> ₹" . number_format((float)$total_fare, 2) . "</p>" : "") . "
                <p><strong>Departure:</strong> " . date('H:i', strtotime($train['departure_time'])) . "</p>
                <p><strong>Arrival:</strong> " . date('H:i', strtotime($train['arrival_time'])) . "</p>
            </div>
            
            <p><strong>Important Notes:</strong></p>
            <ul>
                <li>Please arrive at the station 30 minutes before departure</li>
                <li>Carry a valid ID proof</li>
                <li>Keep this PNR safe for future reference</li>
                <li>For cancellations, visit our website or contact customer service</li>
            </ul>
            
            <p>Thank you for choosing Indian Railways!</p>
        </div>
        
        <div class='footer'>
            <p>This is an automated email. Please do not reply to this email.</p>
            <p>© 2025 Indian Railways. All rights reserved.</p>
        </div>
    </body>
    </html>";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@indianrailways.com" . "\r\n";
    $headers .= "Reply-To: support@indianrailways.com" . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}
?>