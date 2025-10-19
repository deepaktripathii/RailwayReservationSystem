<?php
session_start();
header('Content-Type: application/json');
require_once 'db_connect.php';

// Check if admin is logged in
function checkAdminAuth() {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized access. Please login first.',
            'redirect' => 'admin_login.html'
        ]);
        exit;
    }
}

// Get all trains
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_all') {
    checkAdminAuth();
    
    $sql = "SELECT * FROM trains ORDER BY train_number ASC";
    $result = $conn->query($sql);
    
    $trains = [];
    while ($row = $result->fetch_assoc()) {
        $trains[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'trains' => $trains
    ]);
    $conn->close();
    exit;
}

// Add new train
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    checkAdminAuth();
    
    $train_number = sanitize($_POST['train_number']);
    $train_name = sanitize($_POST['train_name']);
    $source = sanitize($_POST['source']);
    $destination = sanitize($_POST['destination']);
    $departure_time = sanitize($_POST['departure_time']);
    $arrival_time = sanitize($_POST['arrival_time']);
    $total_seats = (int)$_POST['total_seats'];
    $available_seats = (int)$_POST['total_seats'];
    $class = sanitize($_POST['class']);
    $fare = (float)$_POST['fare'];

    // Validate inputs
    if (empty($train_number) || empty($train_name) || empty($source) || empty($destination)) {
        echo json_encode([
            'success' => false,
            'message' => 'All fields are required'
        ]);
        $conn->close();
        exit;
    }

    // Check if train number already exists
    $check_sql = "SELECT * FROM trains WHERE train_number = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("s", $train_number);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Train number already exists'
        ]);
        $stmt->close();
        $conn->close();
        exit;
    }

    // Insert new train
    $insert_sql = "INSERT INTO trains (train_number, train_name, source, destination, departure_time, arrival_time, total_seats, available_seats, class, fare) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($insert_sql);
    $stmt->bind_param("ssssssiisd", $train_number, $train_name, $source, $destination, $departure_time, $arrival_time, $total_seats, $available_seats, $class, $fare);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Train added successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to add train: ' . $conn->error
        ]);
    }

    $stmt->close();
    $conn->close();
    exit;
}

// Update train
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    checkAdminAuth();
    
    $id = (int)$_POST['id'];
    $train_number = sanitize($_POST['train_number']);
    $train_name = sanitize($_POST['train_name']);
    $source = sanitize($_POST['source']);
    $destination = sanitize($_POST['destination']);
    $departure_time = sanitize($_POST['departure_time']);
    $arrival_time = sanitize($_POST['arrival_time']);
    $total_seats = (int)$_POST['total_seats'];
    $class = sanitize($_POST['class']);
    $fare = (float)$_POST['fare'];

    // Validate inputs
    if (empty($train_number) || empty($train_name) || empty($source) || empty($destination)) {
        echo json_encode([
            'success' => false,
            'message' => 'All fields are required'
        ]);
        $conn->close();
        exit;
    }

    // Check if train number exists for another train
    $check_sql = "SELECT * FROM trains WHERE train_number = ? AND id != ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("si", $train_number, $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Train number already exists for another train'
        ]);
        $stmt->close();
        $conn->close();
        exit;
    }

    $update_sql = "UPDATE trains SET train_number = ?, train_name = ?, source = ?, destination = ?, departure_time = ?, arrival_time = ?, total_seats = ?, class = ?, fare = ? WHERE id = ?";
    
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssssssisdi", $train_number, $train_name, $source, $destination, $departure_time, $arrival_time, $total_seats, $class, $fare, $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Train updated successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to update train: ' . $conn->error
        ]);
    }

    $stmt->close();
    $conn->close();
    exit;
}

// Delete train
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    checkAdminAuth();
    
    $id = (int)$_POST['id'];

    // Check if there are any active bookings for this train
    $check_sql = "SELECT COUNT(*) as booking_count FROM bookings WHERE train_number = (SELECT train_number FROM trains WHERE id = ?) AND status = 'Confirmed'";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row['booking_count'] > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cannot delete train. There are active bookings for this train.'
        ]);
        $stmt->close();
        $conn->close();
        exit;
    }

    // Delete the train
    $delete_sql = "DELETE FROM trains WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Train deleted successfully'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Failed to delete train: ' . $conn->error
        ]);
    }

    $stmt->close();
    $conn->close();
    exit;
}

// Get all bookings
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_bookings') {
    checkAdminAuth();
    
    $sql = "SELECT b.*, t.train_name FROM bookings b 
            LEFT JOIN trains t ON b.train_number = t.train_number 
            ORDER BY b.booking_date DESC";
    $result = $conn->query($sql);
    
    $bookings = [];
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }
    
    echo json_encode([
        'success' => true,
        'bookings' => $bookings
    ]);
    $conn->close();
    exit;
}

// Get statistics
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_stats') {
    checkAdminAuth();
    
    // Total trains
    $trains_sql = "SELECT COUNT(*) as total FROM trains";
    $trains_result = $conn->query($trains_sql);
    $total_trains = $trains_result->fetch_assoc()['total'];
    
    // Total bookings
    $bookings_sql = "SELECT COUNT(*) as total FROM bookings";
    $bookings_result = $conn->query($bookings_sql);
    $total_bookings = $bookings_result->fetch_assoc()['total'];
    
    // Confirmed bookings
    $confirmed_sql = "SELECT COUNT(*) as total FROM bookings WHERE status = 'Confirmed'";
    $confirmed_result = $conn->query($confirmed_sql);
    $confirmed_bookings = $confirmed_result->fetch_assoc()['total'];
    
    // Cancelled bookings
    $cancelled_sql = "SELECT COUNT(*) as total FROM bookings WHERE status = 'Cancelled'";
    $cancelled_result = $conn->query($cancelled_sql);
    $cancelled_bookings = $cancelled_result->fetch_assoc()['total'];
    
    // Total revenue (only from confirmed bookings)
    $revenue_sql = "SELECT SUM(t.fare * b.seats) as total FROM bookings b 
                    JOIN trains t ON b.train_number = t.train_number 
                    WHERE b.status = 'Confirmed'";
    $revenue_result = $conn->query($revenue_sql);
    $total_revenue = $revenue_result->fetch_assoc()['total'] ?? 0;
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_trains' => $total_trains,
            'total_bookings' => $total_bookings,
            'confirmed_bookings' => $confirmed_bookings,
            'cancelled_bookings' => $cancelled_bookings,
            'total_revenue' => number_format($total_revenue, 2, '.', '')
        ]
    ]);
    $conn->close();
    exit;
}

// Logout
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
    exit;
}

// Invalid request
echo json_encode([
    'success' => false,
    'message' => 'Invalid request'
]);

$conn->close();
?>