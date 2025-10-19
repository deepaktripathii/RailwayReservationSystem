<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pnr = sanitize($_POST['pnr']);

    // Get booking details with train information
    $sql = "SELECT b.*, t.train_name, t.departure_time, t.arrival_time
            FROM bookings b 
            LEFT JOIN trains t ON b.train_number = t.train_number 
            WHERE b.pnr = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $pnr);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $booking = $result->fetch_assoc();
        echo json_encode([
            'success' => true,
            'booking' => $booking
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No booking found with this PNR'
        ]);
    }

    $stmt->close();
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
}

$conn->close();
?>