<?php
session_start();
include('connect.php');
// Redirect to homepage if not logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: homepage.php");
    exit();
}
// Handle logout
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: homepage.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>SmartYatri - Bus Booking Platform</title>
  <link rel="stylesheet" href="../css/user.css"/>
  <style>
    /* Custom styles for greeting positioned on the left */
    .hero-section {
      position: relative;
      min-height: 70vh;
      display: flex;
      align-items: left;
    }
    
    .hero-background {
      width: 100%;
      display: flex;
      align-items: center;
    }
    
    .greeting-container {
      /* position: absolute; */
      left: 0;
      top: 50%;
      /* transform: translateY(-50%); */
      z-index: 10;
      padding: 30px;
      /* max-width: 500px; */
    }
    
    .greeting-text {
      font-size: 28px;
      font-weight: 600;
      color: white;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    
    .greeting-icon {
      font-size: 36px;
    }
    
    .user-welcome {
      color: rgba(255, 255, 255, 0.9);
      font-size: 18px;
      margin-left: 46px;
    }
    
    .booking-form-wrapper {
      margin-left: auto;
      width: 100%;
      max-width: 800px;
      z-index: 5;
    }
    
    /* Adjustments for responsive design */
    @media (max-width: 768px) {
      .greeting-container {
        position: static;
        transform: none;
        max-width: 100%;
        margin-bottom: 20px;
        text-align: center;
      }
      
      .greeting-text {
        justify-content: center;
      }
      
      .user-welcome {
        margin-left: 0;
      }
      
      .booking-form-wrapper {
        margin-left: 0;
      }
    }
  </style>
</head>
<body>
  <!-- Top Header -->
  <div class="top-header">
    <div class="container">
      <div class="contact-info">
        <span>📞 01-5970796</span>
        <span>📞 01-4115951</span>
        <span>✉️ info@smartyatri.com</span>
      </div>
      <div class="user-actions">
        <a href="#">🎫 Manage Tickets</a>
        <a href="edit_profile.php">👤</a>
        <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true): ?> 
          <form method="POST" style="display:inline;">
            <button type="submit" name="logout">🚪 Log Out</button>
          </form>
        <?php else: ?> 
          <a href="login.php">🔐 Log In</a>
          <a href="register.php">📝 Sign Up</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  
  <!-- Header -->
  <header class="main-header">
    <div class="container">
      <div class="logo">
        <div class="logo-icon">🚌</div>
        <div class="logo-text">
          <h1>SmartYatri</h1>
          <p>✓ Trusted Ticketing Platform</p>
        </div>
      </div>
      <nav class="navigation">
        <a href="#" class="nav-link">Tours</a>
        <a href="#" class="nav-link">Reservation</a>
        <a href="#" class="nav-link">FAQ</a>
        <a href="contact.php" class="nav-link">Contact Us</a>
        <a href="ViewBookedTickets.php" class="nav-link">View Booked Tickets</a>
      </nav>
    </div>
  </header>
  
  <!-- Hero Section with Greeting on the Left -->
  <section class="hero-section">
    <div class="hero-background">
      <div class="container">
        <!-- User Greeting Section (Positioned on the Left) -->
        <div class="greeting-container">
          <div class="greeting-text">
            <span class="greeting-icon" id="greeting-icon">🌅</span>
            <span id="greeting-message">Good Morning</span>, 
            <span id="username"><?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'User'; ?></span>!
          </div>
          <div class="user-welcome">Welcome back to SmartYatri. Ready for your next journey?</div>
        </div>
        
        <!-- Booking Form Wrapper -->
        <div class="booking-form-wrapper">
          <?php
          // Fetch unique pickup and destination locations
          $locations = [];
          $pickup_query = "SELECT DISTINCT pickup_location FROM bus_route ORDER BY pickup_location ASC";
          $pickup_result = mysqli_query($conn, $pickup_query);
          while ($row = mysqli_fetch_assoc($pickup_result)) {
              $locations[] = $row['pickup_location'];
          }
          $destination_query = "SELECT DISTINCT destination_location FROM bus_route ORDER BY destination_location ASC";
          $destination_result = mysqli_query($conn, $destination_query);
          while ($row = mysqli_fetch_assoc($destination_result)) {
              $locations[] = $row['destination_location'];
          }
          $locations = array_unique($locations);
          sort($locations);
          ?>
          <form class="booking-form" method="POST" action="bus.php">
            <div class="form-row">
              <div class="form-group">
                <label>🚌 Start your adventure at?</label>
                <select name="pickup" id="pickup" class="form-input" required>
                  <option value="" disabled selected>Select pickup location</option>
                  <?php foreach ($locations as $location): ?>
                    <option value="<?= htmlspecialchars($location) ?>"><?= htmlspecialchars($location) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="swap-button">
                <button type="button" class="swap-btn" id="swap">⇄</button>
              </div>
              <div class="form-group">
                <label>📍 Your destination awaits at?</label>
                <select name="destination" id="destination" class="form-input" required>
                  <option value="" disabled selected>Select destination</option>
                  <?php foreach ($locations as $location): ?>
                    <option value="<?= htmlspecialchars($location) ?>"><?= htmlspecialchars($location) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label>📅 Travel Date</label>
                <input type="date" class="form-input" name="date" id="date" min="<?= date('Y-m-d') ?>" required>
              </div>
            </div>
            <div class="calendar-section">
              <button type="submit" class="search-button">Search</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>
  
  <script>
    document.getElementById('swap').addEventListener('click', function () {
      const pickup = document.getElementById('pickup');
      const destination = document.getElementById('destination');
      const temp = pickup.value;
      pickup.value = destination.value;
      destination.value = temp;
    });
    
    // JavaScript for Greeting
    function greetUser() {
      const greetingIcon = document.getElementById("greeting-icon");
      const greetingMessage = document.getElementById("greeting-message");
      const currentTime = new Date();
      const hours = currentTime.getHours();
      
      if (hours >= 5 && hours < 12) {
        greetingMessage.textContent = "Good Morning";
        greetingIcon.textContent = "🌅";
      } else if (hours >= 12 && hours < 17) {
        greetingMessage.textContent = "Good Afternoon";
        greetingIcon.textContent = "☀️";
      } else if (hours >= 17 && hours < 21) {
        greetingMessage.textContent = "Good Evening";
        greetingIcon.textContent = "🌇";
      } else {
        greetingMessage.textContent = "Good Night";
        greetingIcon.textContent = "🌙";
      }
    }
    
    // Call the function when the page loads
    window.onload = greetUser;
  </script>
</body>
</html>