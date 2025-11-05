<?php
include("connect.php");
session_start();

// Debug: Log session data
error_log("Session data in payment_response: " . print_r($_SESSION, true));

/* ✅ Function to verify Khalti payment */
function verifyKhaltiPayment($pidx) {
    $url = "https://a.khalti.com/api/v2/epayment/lookup/";
    $payload = json_encode(["pidx" => $pidx]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Key live_secret_key_68791341fdd94846a146f0457ff7b455",
            "Content-Type: application/json",
        ],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
    ]);

    $response = curl_exec($ch);
    curl_close($ch);
    return json_decode($response, true);
}

/* ✅ Get payment info from URL */
 $pidx = $_GET['pidx'] ?? '';
 $purchase_order_id = $_GET['purchase_order_id'] ?? '';
 $transaction_id = $_GET['transaction_id'] ?? '';

if (empty($pidx)) {
    die("❌ Invalid payment response (Missing pidx).");
}

/* ✅ Verify payment with Khalti */
 $verifyResponse = verifyKhaltiPayment($pidx);

if ($verifyResponse && isset($verifyResponse['status']) && $verifyResponse['status'] === 'Completed') {
    
    // ✅ Get booking details from session (as used in selectseat.php)
    $bus_id = $_SESSION['bus_id'] ?? '';
    $selectedSeats = $_SESSION['selectedSeats'] ?? [];
    $price = $_SESSION['price'] ?? 0;
    $travel_date = $_SESSION['travel_date'] ?? '';
    $departure_time = $_SESSION['departure_time'] ?? '';
    $username = $_SESSION['username'] ?? ''; // Changed from user_id to username
    $pickup_location = $_SESSION['pickup_location'] ?? '';
    $destination_location = $_SESSION['destination_location'] ?? '';

    // Debug: Log individual session variables
    error_log("bus_id: $bus_id");
    error_log("selectedSeats: " . print_r($selectedSeats, true));
    error_log("price: $price");
    error_log("travel_date: $travel_date");
    error_log("username: $username"); // Changed from user_id

    // Check if we have the essential data
    if (empty($bus_id) || empty($selectedSeats) || empty($travel_date) || empty($username)) {
        die("❌ Missing booking information in session");
    }

    // Get user_id from username
    $stmt = $conn->prepare("SELECT user_id FROM user WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        die("❌ User not found");
    }

    $user_id = $user['user_id'];

    // Calculate price per seat
    $pricePerSeat = count($selectedSeats) > 0 ? ($price / count($selectedSeats)) : 0.0;

    // Check which columns exist in ticket table
    $columns = [];
    $result = $conn->query("SHOW COLUMNS FROM ticket");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
        $result->free();
    }

    $hasDepartureTime = in_array('departure_time', $columns);
    $hasPickup = in_array('pickup_location', $columns);
    $hasDestination = in_array('destination_location', $columns);

    // Build INSERT query dynamically
    $fields = ['bus_id', 'user_id', 'seat', 'amount', 'travel_date'];
    $placeholders = ['?', '?', '?', '?', '?'];
    $types = 'iisds';

    if ($hasDepartureTime && !empty($departure_time)) {
        $fields[] = 'departure_time';
        $placeholders[] = '?';
        $types .= 's';
    }
    if ($hasPickup && !empty($pickup_location)) {
        $fields[] = 'pickup_location';
        $placeholders[] = '?';
        $types .= 's';
    }
    if ($hasDestination && !empty($destination_location)) {
        $fields[] = 'destination_location';
        $placeholders[] = '?';
        $types .= 's';
    }

    $sql = "INSERT INTO ticket (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        die("❌ Database error: " . $conn->error);
    }

    $successCount = 0;
    $failedSeats = [];

    foreach ($selectedSeats as $seat) {
        $seat = trim($seat);
        $params = [$bus_id, $user_id, $seat, $pricePerSeat, $travel_date];
        
        if ($hasDepartureTime && !empty($departure_time)) $params[] = $departure_time;
        if ($hasPickup && !empty($pickup_location)) $params[] = $pickup_location;
        if ($hasDestination && !empty($destination_location)) $params[] = $destination_location;

        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            $successCount++;
        } else {
            $failedSeats[] = $seat;
            error_log("Failed to insert seat $seat: " . $stmt->error);
        }
    }
    $stmt->close();

    if (empty($failedSeats)) {
        $message = "🎉 Payment Successful! $successCount seat(s) booked successfully.";
        $success = true;
    } else {
        $message = "⚠️ Partial success. Failed seats: " . implode(", ", $failedSeats) . " | Succeeded: $successCount";
        $success = false;
    }

    // Store for display
    $bus_id_display = $bus_id;
    $travel_date_display = $travel_date;
    $departure_time_display = $departure_time;
    $pickup_location_display = $pickup_location;
    $destination_location_display = $destination_location;
    $seats_display = implode(',', $selectedSeats);

} else {
    $statusText = $verifyResponse['status'] ?? 'Unknown';
    $message = "❌ Payment verification failed. Status: " . $statusText;
    $success = false;
    
    $bus_id_display = '';
    $travel_date_display = '';
    $departure_time_display = '';
    $pickup_location_display = '';
    $destination_location_display = '';
    $seats_display = '';
}

/* ✅ Clear only booking-related session data */
unset($_SESSION['selectedSeats'], $_SESSION['price'], $_SESSION['bus_id']);
unset($_SESSION['travel_date'], $_SESSION['departure_time']);
unset($_SESSION['pickup_location'], $_SESSION['destination_location']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Payment Status</title>
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      margin: 0;
      padding: 20px;
    }
    .box {
      background: #fff;
      color: #333;
      padding: 40px;
      border-radius: 15px;
      box-shadow: 0 15px 35px rgba(0,0,0,0.2);
      text-align: center;
      max-width: 500px;
      width: 100%;
    }
    .success { color: #16a34a; font-size: 3rem; }
    .fail { color: #dc2626; font-size: 3rem; }
    h2 { margin: 15px 0; font-weight: 600; }
    p { font-size: 1.1rem; margin-bottom: 20px; line-height: 1.6; }
    a {
      display: inline-block;
      padding: 12px 25px;
      background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
      color: white;
      text-decoration: none;
      border-radius: 8px;
      font-weight: 600;
      transition: all 0.3s ease;
      margin: 5px;
    }
    a:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(79,70,229,0.4); }
  </style>
</head>
<body>
  <div class="box">
    <div class="<?php echo ($success ?? false) ? 'success' : 'fail'; ?>">
      <?php echo ($success ?? false) ? '✔️' : '❌'; ?>
    </div>
    <h2><?php echo ($success ?? false) ? 'Payment Successful' : 'Payment Failed'; ?></h2>
    <p><?php echo htmlspecialchars($message ?? 'Unknown error occurred'); ?></p>
    <?php if ($success ?? false): ?>
      <a href="booking_confirmation.php?bus_id=<?= urlencode($bus_id_display) ?>&date=<?= urlencode($travel_date_display) ?>&time=<?= urlencode($departure_time_display) ?>&pickup=<?= urlencode($pickup_location_display) ?>&destination=<?= urlencode($destination_location_display) ?>&seats=<?= urlencode($seats_display) ?>">View Booking Details</a>
      <br><br>
      <a href="user.php">Go to Dashboard</a>
    <?php else: ?>
      <a href="bus.php">Try Again</a>
    <?php endif; ?>
  </div>
</body>
</html>