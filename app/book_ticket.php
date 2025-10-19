<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug: Log received data
    error_log("Booking attempt - Train: " . $_POST['train_number'] . ", Class: " . $_POST['class']);
    
    // Sanitize and validate inputs
    $train_number = sanitize($_POST['train_number']);
    $travel_date = sanitize($_POST['travel_date']);
    $source = sanitize($_POST['source']);
    $destination = sanitize($_POST['destination']);
    $class = sanitize($_POST['class']);
    $seats = (int)$_POST['seats'];
    $passenger_name = sanitize($_POST['passenger_name']);
    // Age/Gender may be aggregated for multiple passengers; keep optional for backend
    $age = isset($_POST['age']) ? (int)$_POST['age'] : 18; // default sensible age
    $gender = isset($_POST['gender']) ? sanitize($_POST['gender']) : 'Other';
    $booking_type = isset($_POST['booking_type']) ? sanitize($_POST['booking_type']) : 'CONFIRMED';
    $phone = sanitize($_POST['phone']);
    $email = sanitize($_POST['email']);

    // Check if train exists and has available seats
    $check_sql = "SELECT * FROM trains WHERE train_number = ? AND class = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ss", $train_number, $class);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Train not found with the specified number and class'
        ]);
        exit;
    }

    $train = $result->fetch_assoc();

    if ($train['available_seats'] < $seats) {
        if ($booking_type === 'WAITLIST') {
            // Allow waitlist booking with status 'Waiting'
            $status = 'Waiting';
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Not enough seats available'
            ]);
            exit;
        }
    } else {
        $status = 'Confirmed';
    }

    // Compute fare (base fare per seat from trains table * seats)
    $base_fare = isset($train['fare']) ? (float)$train['fare'] : 0.0;
    $total_fare = round($base_fare * max(1, $seats), 2);

    // Generate PNR
    $pnr = generatePNR();
    $booking_date = date('Y-m-d H:i:s');

    // Insert booking
    $insert_sql = "INSERT INTO bookings (pnr, train_number, passenger_name, age, gender, phone, email, source, destination, travel_date, class, seats, status, booking_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($insert_sql);
    // Types: s pnr, s train_number, s passenger_name, i age, s gender, s phone, s email,
    // s source, s destination, s travel_date, s class, i seats, s status, s booking_date
    $stmt->bind_param("sssisssssssiss", $pnr, $train_number, $passenger_name, $age, $gender, $phone, $email, $source, $destination, $travel_date, $class, $seats, $status, $booking_date);

    if ($stmt->execute()) {
        // Update available seats only if confirmed booking
        if ($status === 'Confirmed') {
            $new_seats = $train['available_seats'] - $seats;
            $update_sql = "UPDATE trains SET available_seats = ? WHERE train_number = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("is", $new_seats, $train_number);
            $update_stmt->execute();
        }

        // Send email notification with fare
        $email_sent = sendBookingConfirmationEmail($email, $pnr, $train, $passenger_name, $travel_date, $class, $seats, $source, $destination, $total_fare);

        echo json_encode([
            'success' => true,
            'pnr' => $pnr,
            'message' => ($status === 'Confirmed' ? 'Booking successful' : 'Added to waitlist') . ($email_sent ? ' and confirmation email sent' : ''),
            'status' => $status,
            'email_sent' => $email_sent,
            'total_fare' => $total_fare
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Booking failed: ' . $conn->error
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