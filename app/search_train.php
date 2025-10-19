<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $source = sanitize($_POST['source']);
    $destination = sanitize($_POST['destination']);
    $travel_date = sanitize($_POST['travel_date']);
    $class = isset($_POST['class']) ? sanitize($_POST['class']) : '';

    // Build query
    $sql = "SELECT * FROM trains WHERE source = ? AND destination = ?";
    $params = [$source, $destination];
    $types = "ss";

    if (!empty($class)) {
        $sql .= " AND class = ?";
        $params[] = $class;
        $types .= "s";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $trains = [];
    while ($row = $result->fetch_assoc()) {
        $trains[] = $row;
    }

    if (count($trains) > 0) {
        echo json_encode([
            'success' => true,
            'trains' => $trains
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No trains found for the selected route'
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