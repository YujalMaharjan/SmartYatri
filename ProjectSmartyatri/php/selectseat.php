<?php
include("connect.php");
session_start();

// Set timezone to Kathmandu
date_default_timezone_set('Asia/Kathmandu');

// Get parameters from URL
 $bus_id = $_GET['bus_id'] ?? '';
 $selected_date = $_GET['date'] ?? date('Y-m-d');
 $selected_timing = $_GET['time'] ?? '';
 $pickup_location = $_GET['pickup'] ?? '';
 $destination_location = $_GET['destination'] ?? '';

// Save search params in session
 $_SESSION['search_params'] = [
    'pickup' => $pickup_location,
    'destination' => $destination_location,
    'date' => $selected_date,
    'time_slot' => $selected_timing
];

// Validate bus_id
if (!$bus_id) {
    $_SESSION['error'] = "Bus ID is missing. Please select a bus first.";
    header("Location: homepage.html");
    exit();
}

 $_SESSION['bus_id'] = $bus_id;

// Fetch bus route information
 $stmt = $conn->prepare("SELECT * FROM bus_route WHERE bus_id = ? AND status='active'");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
 $stmt->bind_param("i", $bus_id);
 $stmt->execute();
 $result = $stmt->get_result();
 $bus_route = $result->fetch_assoc();
 $stmt->close();

if (!$bus_route) {
    $_SESSION['error'] = "Bus route not found or is currently inactive.";
    header("Location: homepage.html");
    exit();
}

// Fetch booked seats
 $bookedSeats = [];
if ($selected_date && $selected_timing) {
    $stmt = $conn->prepare("SELECT seat FROM ticket WHERE bus_id = ? AND travel_date = ? AND departure_time = ?");
    if ($stmt) {
        $stmt->bind_param("iss", $bus_id, $selected_date, $selected_timing);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            if (strpos($row['seat'], ',') !== false) {
                $bookedSeats = array_merge($bookedSeats, array_map('trim', explode(',', $row['seat'])));
            } else {
                $bookedSeats[] = trim($row['seat']);
            }
        }
        $stmt->close();
    }
}

 $bookingMessage = "";

// Handle seat booking and Khalti integration
if (isset($_POST['submit'])) {
    $selectedSeats = json_decode($_POST['selectedSeats'], true) ?? [];

    if (empty($selectedSeats)) {
        $bookingMessage = "Please select at least one seat.";
    } else {
        // If not logged in, redirect to login
        if (!isset($_SESSION['username'])) {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            $_SESSION['pending_booking'] = [
                'bus_id' => $bus_id,
                'date' => $selected_date,
                'time' => $selected_timing,
                'pickup' => $pickup_location,
                'destination' => $destination_location,
                'selected_seats' => implode(',', $selectedSeats)
            ];
            $_SESSION['error'] = "Please log in to continue booking.";
            header("Location: login.php");
            exit();
        }

        // Re-check booked seats
        $current_booked = [];
        $stmt = $conn->prepare("SELECT seat FROM ticket WHERE bus_id = ? AND travel_date = ? AND departure_time = ?");
        if ($stmt) {
            $stmt->bind_param("iss", $bus_id, $selected_date, $selected_timing);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                if (strpos($row['seat'], ',') !== false) {
                    $current_booked = array_merge($current_booked, array_map('trim', explode(',', $row['seat'])));
                } else {
                    $current_booked[] = trim($row['seat']);
                }
            }
            $stmt->close();
        }

        $alreadyBookedSeats = array_intersect($selectedSeats, $current_booked);
        if (!empty($alreadyBookedSeats)) {
            $bookingMessage = "The following seats are already booked: " . implode(", ", $alreadyBookedSeats);
        } else {
            // Calculate total price
            $price = $bus_route['price'] ?? 0;
            $_SESSION['selectedSeats'] = $selectedSeats;
            $_SESSION['price'] = $price * count($selectedSeats);
            $_SESSION['travel_date'] = $selected_date;
            $_SESSION['departure_time'] = $selected_timing;
            $_SESSION['pickup_location'] = $pickup_location;
            $_SESSION['destination_location'] = $destination_location;
            $_SESSION['bus_id'] = $bus_id;

            // Prepare Khalti payment request
            $khaltiData = [
                "return_url" => "http://localhost/projectsmartyatri/php/payment_response.php",
                "website_url" => "http://localhost/projectsmartyatri/",
                "amount" => $_SESSION['price'] * 100, // convert to paisa
                "purchase_order_id" => uniqid("order_"),
                "purchase_order_name" => "Bus Ticket: Seats " . implode(", ", $selectedSeats),
                "customer_info" => [
                    "name" => $_SESSION['username'],
                    // "email" => $_SESSION['email']
                ]
            ];

            // Send request to Khalti
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => "https://a.khalti.com/api/v2/epayment/initiate/",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($khaltiData),
                CURLOPT_HTTPHEADER => [
                    "Authorization: Key live_secret_key_68791341fdd94846a146f0457ff7b455",
                    "Content-Type: application/json",
                ],
            ]);

            $response = curl_exec($curl);
            curl_close($curl);
            $responseArray = json_decode($response, true);

            // Redirect to Khalti payment page
            if (isset($responseArray['payment_url'])) {
                header("Location: " . $responseArray['payment_url']);
                exit();
            } else {
                $bookingMessage = "Payment initiation failed. Please try again.";
            }
        }
    }
}

// Restore preselected seats
 $preselectedSeats = [];
if (isset($_SESSION['pending_booking']) && $_SESSION['pending_booking']['bus_id'] == $bus_id) {
    $preselectedSeats = explode(',', $_SESSION['pending_booking']['selected_seats'] ?? '');
    unset($_SESSION['pending_booking']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Bus Seat Selection</title>
  <style>
    * {margin: 0; padding: 0; box-sizing: border-box;}
    body {font-family: 'Arial', sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px;}
    .container {max-width: 800px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); overflow: hidden;}
    .header {background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: white; padding: 30px; text-align: center;}
    .header h1 {font-size: 2.5rem; margin-bottom: 10px; font-weight: 300;}
    .seat-selection {padding: 30px;}
    .legend {display: flex; justify-content: center; gap: 30px; margin-bottom: 30px; flex-wrap: wrap;}
    .legend-item {display: flex; align-items: center; gap: 8px; font-weight: 500;}
    .color-box {width: 20px; height: 20px; border-radius: 4px; border: 2px solid transparent;}
    .color-box.available {background: #d1fae5; border-color: #10b981;}
    .color-box.booked {background: #dc2626; border-color: #991b1b;}
    .color-box.selected {background: #dbeafe; border-color: #3b82f6;}
    .bus-layout {display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; max-width: 400px; margin: 0 auto 30px; padding: 20px; background: #f1f5f9; border-radius: 10px; border: 2px dashed #cbd5e1;}
    .seat {width: 50px; height: 50px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 12px; cursor: pointer; transition: all 0.3s ease; border: 2px solid transparent; user-select: none; position: relative;}
    .seat.available {background: #d1fae5; border-color: #10b981; color: #065f46;}
    .seat.available:hover {background: #a7f3d0; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(16,185,129,0.3);}
    .seat.booked {background: #dc2626 !important; border-color: #991b1b !important; color: white !important; cursor: not-allowed !important; opacity: 0.9 !important; pointer-events: none !important;}
    .seat.booked::after {content: "✕"; position: absolute; font-size: 16px; color: white; font-weight: bold;}
    .seat.selected {background: #3b82f6; border-color: #1d4ed8; color: white; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(59,130,246,0.4);}
    .seat.selected:hover {background: #2563eb;}
    .booking-form {text-align: center; margin-top: 20px;}
    .proceed-btn {background: linear-gradient(135deg, #059669 0%, #047857 100%); color: white; padding: 15px 40px; border: none; border-radius: 8px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 4px 15px rgba(5,150,105,0.3);}
    .proceed-btn:hover {transform: translateY(-2px); box-shadow: 0 6px 20px rgba(5,150,105,0.4);}
    .proceed-btn:disabled {background: #9ca3af; cursor: not-allowed; transform: none; box-shadow: none;}
    .selected-info {background: #eff6ff; border: 1px solid #3b82f6; border-radius: 8px; padding: 15px; margin-bottom: 20px; text-align: center;}
    .selected-seats {font-weight: 600; color: #1e40af; margin-bottom: 5px;}
    .total-price {font-size: 1.2rem; font-weight: bold; color: #059669;}
    .error-message {background: #fef2f2; border: 1px solid #f87171; color: #dc2626; padding: 12px; border-radius: 8px; margin-top: 15px; text-align: center;}
    .back-btn {display: inline-block; background: #6b7280; color: white; padding: 10px 20px; text-decoration: none; border-radius: 6px; margin-bottom: 20px; transition: background 0.3s ease;}
    .back-btn:hover {background: #4b5563;}
    .bus-inactive-notice {background: #fff3cd; border: 1px solid #f8d7da; color: #856404; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: bold;}
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>🚌 Select Your Seats</h1>
      <p>Choose your preferred seats for a comfortable journey</p>
    </div>

    <div class="seat-selection">
      <a href="bus.php?search=1" class="back-btn">← Back to Bus Search</a>

      <div class="legend">
        <div class="legend-item"><span class="color-box available"></span>Available</div>
        <div class="legend-item"><span class="color-box booked"></span>Booked</div>
        <div class="legend-item"><span class="color-box selected"></span>Selected</div>
      </div>

      <div class="bus-layout">
        <?php
        $allSeats = ['L1','L2','R1','R2','L3','L4','R3','R4','L5','L6','R5','R6','L7','L8','R7','R8','L9','L10','R9','R10'];
        foreach ($allSeats as $seat) {
            $isBooked = in_array($seat, $bookedSeats);
            $isPreselected = in_array($seat, $preselectedSeats);
            $seatClass = $isBooked ? "booked" : ($isPreselected ? "selected" : "available");
            echo "<div class='seat " . htmlspecialchars($seatClass) . "' data-seat='" . htmlspecialchars($seat) . "'>" . htmlspecialchars($seat) . "</div>";
        }
        ?>
      </div>

      <div class="selected-info" id="selectedInfo" style="display: none;">
        <div class="selected-seats" id="selectedSeatsDisplay">No seats selected</div>
        <div class="total-price" id="totalPrice">Total: Rs0</div>
      </div>

      <form method="post" class="booking-form">
        <input type="hidden" name="selectedSeats" id="selectedSeats">
        <button type="submit" name="submit" class="proceed-btn" id="proceedBtn" disabled>
          Proceed to Payment
        </button>
      </form>

      <?php if ($bookingMessage): ?>
        <div class="error-message"><?php echo htmlspecialchars($bookingMessage); ?></div>
      <?php endif; ?>
      
      <?php if ($bus_route['status'] !== 'active'): ?>
        <div class="bus-inactive-notice">
          <i class="fas fa-exclamation-triangle"></i> This bus is currently inactive. Please select another bus.
        </div>
      <?php endif; ?>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const availableSeats = document.querySelectorAll('.seat.available, .seat.selected');
      const selectedSeatsInput = document.getElementById('selectedSeats');
      const selectedSeatsDisplay = document.getElementById('selectedSeatsDisplay');
      const totalPriceDisplay = document.getElementById('totalPrice');
      const selectedInfo = document.getElementById('selectedInfo');
      const proceedBtn = document.getElementById('proceedBtn');
      const pricePerSeat = <?php echo json_encode($bus_route['price'] ?? 0); ?>;
      const selectedSeats = [];

      const preselectedSeats = <?php echo json_encode($preselectedSeats); ?>;
      preselectedSeats.forEach(seat => { if (seat) selectedSeats.push(seat); });
      updateSelectedInfo();

      availableSeats.forEach(seat => {
        seat.addEventListener('click', function () {
          const seatNumber = this.getAttribute('data-seat');
          this.classList.toggle('selected');
          if (this.classList.contains('selected')) {
            if (!selectedSeats.includes(seatNumber)) selectedSeats.push(seatNumber);
          } else {
            const index = selectedSeats.indexOf(seatNumber);
            if (index > -1) selectedSeats.splice(index, 1);
          }
          updateSelectedInfo();
        });
      });

      function updateSelectedInfo() {
        selectedSeatsInput.value = JSON.stringify(selectedSeats);
        if (selectedSeats.length > 0) {
          selectedInfo.style.display = 'block';
          selectedSeatsDisplay.textContent = `Selected Seats: ${selectedSeats.join(', ')}`;
          totalPriceDisplay.textContent = `Total: Rs${selectedSeats.length * pricePerSeat}`;
          proceedBtn.disabled = false;
        } else {
          selectedInfo.style.display = 'none';
          proceedBtn.disabled = true;
        }
      }
    });
  </script>
</body>
</html>