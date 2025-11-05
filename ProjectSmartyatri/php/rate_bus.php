<?php
session_start();
include('connect.php');

header('Content-Type: application/json');

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not authenticated']);
    exit;
}

$username = $_SESSION['username'];

// Resolve user_id from username
$user_id = null;
if ($stmt = $conn->prepare("SELECT user_id FROM user WHERE username = ? LIMIT 1")) {
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $user_id = (int)$row['user_id'];
    }
    $stmt->close();
}
if (!$user_id) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'User not found']);
    exit;
}

$bus_id = isset($_POST['bus_id']) ? (int)$_POST['bus_id'] : 0;
$travel_date = $_POST['travel_date'] ?? '';
$departure_time = $_POST['departure_time'] ?? '';
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$comment = trim($_POST['comment'] ?? '');

if ($bus_id <= 0 || !$travel_date || !$departure_time || $rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid input']);
    exit;
}

// Ensure rating table exists (id, user_id, bus_id, travel_date, departure_time, rating, comment, created_at, updated_at)
$conn->query("CREATE TABLE IF NOT EXISTS rating (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bus_id INT NOT NULL,
    travel_date DATE NOT NULL,
    departure_time TIME NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_trip (user_id, bus_id, travel_date, departure_time),
    INDEX idx_bus (bus_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB");

if ($conn->errno) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to ensure rating table']);
    exit;
}

// Verify that the user has a ticket for this bus/date/time (and that the trip is in the past)
$hasTicket = false;
if ($stmt = $conn->prepare("SELECT 1 FROM ticket WHERE user_id = ? AND bus_id = ? AND travel_date = ? AND departure_time = ? LIMIT 1")) {
    $stmt->bind_param('iiss', $user_id, $bus_id, $travel_date, $departure_time);
    $stmt->execute();
    $stmt->store_result();
    $hasTicket = $stmt->num_rows > 0;
    $stmt->close();
}
if (!$hasTicket) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'No matching ticket']);
    exit;
}

// Only allow rating after departure time has passed
$nowDate = date('Y-m-d');
$nowTime = date('H:i:s');
if (!($travel_date < $nowDate || ($travel_date === $nowDate && $departure_time <= $nowTime))) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Trip not completed yet']);
    exit;
}

// Upsert rating
if ($stmt = $conn->prepare("INSERT INTO rating (user_id, bus_id, travel_date, departure_time, rating, comment)
    VALUES (?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)")) {
    $stmt->bind_param('iissis', $user_id, $bus_id, $travel_date, $departure_time, $rating, $comment);
    if ($stmt->execute()) {
        echo json_encode(['ok' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Database error']);
    }
    $stmt->close();
} else {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to prepare statement']);
}
