<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pnr = sanitize($_POST['pnr']);
    $phone = sanitize($_POST['phone']);

    // Check if booking exists
    $sql = "SELECT * FROM bookings WHERE pnr = ? AND phone = ? AND status != 'Cancelled'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $pnr, $phone);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Booking not found or already cancelled'
        ]);
        exit;
    }

    $booking = $result->fetch_assoc();

    // Compute original total fare from trains table (fare * seats)
    $fare_sql = "SELECT fare FROM trains WHERE train_number = ?";
    $fare_stmt = $conn->prepare($fare_sql);
    $fare_stmt->bind_param("s", $booking['train_number']);
    $fare_stmt->execute();
    $fare_result = $fare_stmt->get_result();
    $base_fare = 0.0;
    if ($fare_row = $fare_result->fetch_assoc()) {
        $base_fare = (float)$fare_row['fare'];
    }
    $original_total = round($base_fare * (int)$booking['seats'], 2);

    // Simple cancellation policy: 20% deduction
    $deduction_rate = 0.20;
    $refund_amount = max(0, round($original_total * (1 - $deduction_rate), 2));

    // Update booking status to cancelled
    $update_sql = "UPDATE bookings SET status = 'Cancelled' WHERE pnr = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("s", $pnr);

    if ($update_stmt->execute()) {
        // Return seats to train
        $seats_sql = "UPDATE trains SET available_seats = available_seats + ? WHERE train_number = ?";
        $seats_stmt = $conn->prepare($seats_sql);
        $seats_stmt->bind_param("is", $booking['seats'], $booking['train_number']);
        $seats_stmt->execute();

        echo json_encode([
            'success' => true,
            'message' => 'Ticket cancelled successfully',
            'refund_amount' => $refund_amount,
            'deduction_rate' => $deduction_rate,
            'original_total' => $original_total
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Cancellation failed'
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