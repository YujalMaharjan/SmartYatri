<?php
include("connect.php");
session_start();

// Ensure the required session variables are set
if (!isset($_SESSION['username']) || !isset($_SESSION['bus_id']) || !isset($_SESSION['selectedSeats'])) {
    header("Location: user.php?error=invalid_access");
    exit();
}

$selectedSeats   = $_SESSION['selectedSeats']; // Array of selected seats
$bus_id          = (int)$_SESSION['bus_id'];
$username        = $_SESSION['username'];
$totalPrice      = (float)($_SESSION['price'] ?? 0);

// Get travel date and time from session (set in selectseat.php from URL parameters)
$travel_date     = $_SESSION['travel_date']     ?? ($_SESSION['booking_date']     ?? null); // YYYY-MM-DD
$departure_time  = $_SESSION['departure_time']  ?? ($_SESSION['booking_timing']   ?? null); // HH:MM:SS

if (!is_array($selectedSeats) || count($selectedSeats) === 0) {
    header("Location: user.php?error=no_seats_selected");
    exit();
}

if (!$travel_date || !$departure_time) {
    header("Location: user.php?error=missing_date_time");
    exit();
}

// Calculate price per seat safely
$pricePerSeat = count($selectedSeats) > 0 ? ($totalPrice / count($selectedSeats)) : 0.0;

// Try to get user ID using common column names
$user_id = null;
$possible_columns = ['user_id', 'uid', 'id', 'userid']; // Common column names for user ID

foreach ($possible_columns as $column) {
    $userQuery = "SELECT $column FROM user WHERE username = ? LIMIT 1";
    $stmt = $conn->prepare($userQuery);
    if ($stmt) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $userData = $result->fetch_assoc();
            $user_id = $userData[$column];
            $stmt->close();
            break;
        }
        $stmt->close();
    }
}

// If we couldn't find the user ID, use the username directly
if ($user_id === null) {
    $user_id = $username;
}

// Determine bind type for user_id dynamically
$userParamType = is_numeric($user_id) ? 'i' : 's';
$user_id_bind = ($userParamType === 'i') ? (int)$user_id : (string)$user_id;

// Prepare insert statement (includes travel_date and departure_time)
$insertQuery = "INSERT INTO ticket (bus_id, user_id, seat, amount, travel_date, departure_time) 
                VALUES (?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($insertQuery);

if (!$stmt) {
    error_log("Prepare failed: " . $conn->error);
    header("Location: user.php?error=internal_error");
    exit();
}

$types = "i" . $userParamType . "sdss"; // bus_id, user_id, seat, amount, travel_date, departure_time

$errors = [];
foreach ($selectedSeats as $seat) {
    $seatStr = (string)$seat;
    $stmt->bind_param($types, $bus_id, $user_id_bind, $seatStr, $pricePerSeat, $travel_date, $departure_time);
    if (!$stmt->execute()) {
        // Log the error for debugging
        error_log("Error booking seat $seatStr: " . $stmt->error);
        $errors[] = $seatStr;
    }
}

$stmt->close();

if (empty($errors)) {
    // Clear temporary booking data if you like
    unset($_SESSION['selectedSeats'], $_SESSION['price'], $_SESSION['travel_date'], $_SESSION['departure_time']);

    // All seats were successfully booked
    header("Location: ViewBookedTickets.php?booking=success");
    exit();
} else {
    // Some or all seats failed to book
    $failedSeats = implode(", ", $errors);
    header("Location: user.php?error=booking_failed&failed_seats=" . urlencode($failedSeats));
    exit();
}