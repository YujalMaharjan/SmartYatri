<?php
session_start();
include("connect.php");

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Get parameters from URL
 $bus_id = $_GET['bus_id'] ?? '';
 $date = $_GET['date'] ?? '';
 $time = $_GET['time'] ?? '';
 $pickup = $_GET['pickup'] ?? '';
 $destination = $_GET['destination'] ?? '';
 $seats = $_GET['seats'] ?? '';

// Validate parameters
if (empty($bus_id) || empty($date) || empty($time) || empty($pickup) || empty($destination) || empty($seats)) {
    $_SESSION['error'] = "Invalid booking details.";
    header("Location: user.php");
    exit();
}

// Get bus details
 $bus_query = "SELECT * FROM bus_route WHERE bus_id = ?";
 $stmt = $conn->prepare($bus_query);
 $stmt->bind_param("i", $bus_id);
 $stmt->execute();
 $result = $stmt->get_result();
 $bus = $result->fetch_assoc();
 $stmt->close();

if (!$bus) {
    $_SESSION['error'] = "Bus details not found.";
    header("Location: user.php");
    exit();
}

// Get ticket details
 $ticket_query = "SELECT * FROM ticket WHERE bus_id = ? AND travel_date = ? AND departure_time = ? AND user_id = ?";
 $stmt = $conn->prepare($ticket_query);
 $stmt->bind_param("issi", $bus_id, $date, $time, $_SESSION['user_id']);
 $stmt->execute();
 $result = $stmt->get_result();
 $tickets = $result->fetch_all(MYSQLI_ASSOC);
 $stmt->close();

if (empty($tickets)) {
    $_SESSION['error'] = "Ticket details not found.";
    header("Location: user.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Booking Confirmation - SmartYatri</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    body {
      font-family: 'Arial', sans-serif;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      padding: 20px;
      margin: 0;
    }
    .container {
      max-width: 800px;
      margin: 40px auto;
      padding: 30px;
      background-color: #fff;
      border-radius: 15px;
      box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }
    .confirmation-header {
      text-align: center;
      margin-bottom: 30px;
    }
    .confirmation-header h1 {
      color: #4CAF50;
      margin-bottom: 10px;
      font-size: 2.5rem;
    }
    .confirmation-header p {
      color: #666;
      font-size: 18px;
    }
    .ticket-container {
      background-color: #f8f9fa;
      padding: 20px;
      border-radius: 10px;
      margin-bottom: 30px;
      border: 2px dashed #4CAF50;
    }
    .ticket-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 1px solid #eee;
    }
    .ticket-id {
      font-size: 20px;
      font-weight: bold;
      color: #333;
    }
    .ticket-status {
      background-color: #4CAF50;
      color: white;
      padding: 5px 15px;
      border-radius: 20px;
      font-size: 14px;
    }
    .ticket-details {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 15px;
    }
    .detail-item {
      display: flex;
      flex-direction: column;
    }
    .detail-label {
      font-size: 14px;
      color: #666;
      margin-bottom: 5px;
    }
    .detail-value {
      font-size: 16px;
      font-weight: bold;
      color: #333;
    }
    .actions {
      text-align: center;
      margin-top: 30px;
    }
    .btn {
      display: inline-block;
      padding: 12px 24px;
      background-color: #4CAF50;
      color: white;
      text-decoration: none;
      border-radius: 4px;
      font-size: 16px;
      margin: 0 10px;
      transition: background-color 0.3s;
    }
    .btn:hover {
      background-color: #45a049;
    }
    .btn-secondary {
      background-color: #2196F3;
    }
    .btn-secondary:hover {
      background-color: #0b7dda;
    }
    .success-icon {
      font-size: 48px;
      color: #4CAF50;
      text-align: center;
      margin-bottom: 20px;
    }
    .qr-code {
      text-align: center;
      margin: 20px 0;
    }
    .qr-code img {
      max-width: 150px;
      border: 1px solid #eee;
      padding: 10px;
      border-radius: 8px;
    }
    @media print {
      .no-print {
        display: none;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="confirmation-header">
      <div class="success-icon">
        <i class="fas fa-check-circle"></i>
      </div>
      <h1>Booking Confirmed!</h1>
      <p>Your ticket has been successfully booked.</p>
    </div>
    
    <?php foreach ($tickets as $ticket): ?>
    <div class="ticket-container">
      <div class="ticket-header">
        <div class="ticket-id">Ticket #<?= htmlspecialchars($ticket['ticket_id']) ?></div>
        <div class="ticket-status">Paid</div>
      </div>
      
      <div class="ticket-details">
        <div class="detail-item">
          <span class="detail-label">Route</span>
          <span class="detail-value"><?= htmlspecialchars($ticket['pickup_location'] ?? $pickup) ?> to <?= htmlspecialchars($ticket['destination_location'] ?? $destination) ?></span>
        </div>
        
        <div class="detail-item">
          <span class="detail-label">Date</span>
          <span class="detail-value"><?= htmlspecialchars($ticket['travel_date']) ?></span>
        </div>
        
        <div class="detail-item">
          <span class="detail-label">Time</span>
          <span class="detail-value"><?= date('h:i A', strtotime($ticket['departure_time'])) ?></span>
        </div>
        
        <div class="detail-item">
          <span class="detail-label">Bus Type</span>
          <span class="detail-value"><?= htmlspecialchars($bus['bus_type']) ?></span>
        </div>
        
        <div class="detail-item">
          <span class="detail-label">Seat Number</span>
          <span class="detail-value"><?= htmlspecialchars($ticket['seat']) ?></span>
        </div>
        
        <div class="detail-item">
          <span class="detail-label">Price</span>
          <span class="detail-value">Rs. <?= htmlspecialchars($ticket['amount']) ?></span>
        </div>
        
        <div class="detail-item">
          <span class="detail-label">Booking Date</span>
          <span class="detail-value"><?= date('d M Y, h:i A', strtotime($ticket['booking_date'])) ?></span>
        </div>
        
        <div class="detail-item">
          <span class="detail-label">Transaction ID</span>
          <span class="detail-value"><?= htmlspecialchars($ticket['transaction_id'] ?? 'N/A') ?></span>
        </div>
      </div>
      
      <div class="qr-code">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?= urlencode($ticket['ticket_id']) ?>" alt="Ticket QR Code">
      </div>
    </div>
    <?php endforeach; ?>
    
    <div class="actions no-print">
      <a href="javascript:window.print()" class="btn">
        <i class="fas fa-print"></i> Print Ticket
      </a>
      <a href="viewBookedTickets.php" class="btn btn-secondary">
        <i class="fas fa-list"></i> View All Tickets
      </a>
    </div>
  </div>
</body>
</html>