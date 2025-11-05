<?php
session_start();
include('connect.php');
// Fetch unique pickup and destination locations
$locations = [];
$pickup_query = "SELECT DISTINCT pickup_location FROM bus_route";
$pickup_result = mysqli_query($conn, $pickup_query);
while ($row = mysqli_fetch_assoc($pickup_result)) {
  $locations[] = $row['pickup_location'];
}
$destination_query = "SELECT DISTINCT destination_location FROM bus_route";
$destination_result = mysqli_query($conn, $destination_query);
while ($row = mysqli_fetch_assoc($destination_result)) {
  $locations[] = $row['destination_location'];
}
$locations = array_unique($locations);
sort($locations);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>SmartYatri - Bus Booking Platform</title>
  <link rel="stylesheet" href="../css/homepage.css" />
  <style>
    .error-container {
      background-color: #ffebee;
      border-left: 4px solid #f44336;
      padding: 12px 15px;
      margin-top: 15px;
      border-radius: 4px;
      display: none;
      color: #d32f2f;
      font-weight: 500;
    }
    .error-container.show {
      display: block;
    }
    .booking-form {
      position: relative;
    }
    
    /* Hero section background styles */
    .hero {
      position: relative;
      background-image: url('../photos/mountain.jpg');
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      background-attachment: fixed;
      min-height: 100vh;
      display: flex;
      align-items: center;
    }
    
    /* Overlay to improve text readability */
    .hero::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.5);
      z-index: 1;
    }
    
    /* Ensure content appears above the overlay */
    .hero .container {
      position: relative;
      z-index: 2;
    }
    
    /* Adjust text color for better contrast */
    .hero-content h1, .hero-content p {
      color: #ffffff;
      text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.7);
    }
    
    /* Highlight color for contrast */
    .hero-content .highlight {
      color: #4a6fdc;
      text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.7);
    }
    
    /* Form background for better visibility */
    .booking-form {
      background: rgba(255, 255, 255, 0.9);
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    }
    
    /* Form input adjustments for better visibility */
    .form-input {
      background-color: rgba(255, 255, 255, 0.9);
    }
    
    /* Button adjustments */
    .search-btn {
      background-color: #4a6fdc;
      color: white;
      border: none;
      padding: 12px 20px;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
      transition: background-color 0.3s;
    }
    
    .search-btn:hover {
      background-color: #3a5fc9;
    }
    
    /* Swap button styling */
    #swap {
      background-color: rgba(255, 255, 255, 0.2);
      color: white;
      border: 1px solid rgba(255, 255, 255, 0.5);
    }
    
    #swap:hover {
      background-color: rgba(255, 255, 255, 0.3);
    }
  </style>
</head>
<body>
  <!-- Navigation Header -->
  <nav class="nav-header">
    <div class="nav-main">
      <div class="container">
        <div class="nav-main-content">
          <a href="/" class="nav-logo">
            <div class="nav-logo-icon">🚌</div>
            <span>Smartyatri</span>
          </a>
          <ul class="nav-menu">
            <li><a href="#tours">Tours</a></li>
            <li><a href="#reservation">Reservation</a></li>
            <li><a href="#blogs">Blogs</a></li>
            <li><a href="#faq">FAQ</a></li>
            <li><a href="#contact">Contact Us</a></li>
          </ul>
          <div class="nav-actions">
            <a href="login.php" class="nav-btn">🔐 Log In</a>
            <a href="register.php" class="nav-btn primary">➕ Sign Up</a>
          </div>
        </div>
      </div>
    </div>
  </nav>
  
  <!-- Hero Section -->
  <section class="hero">
    <div class="container">
      <div class="hero-content">
        <h1>Journey Through <span class="highlight">Nepal</span><br/> With Comfort & Safety</h1>
        <p>Book your bus tickets easily and travel across the beautiful landscapes of Nepal</p>
        
        <!-- Booking Form -->
        <form class="booking-form" method="POST" action="bus.php" id="bookingForm">
          <div class="form-grid">
            <!-- Pickup -->
            <div class="form-group">
              <label for="pickup">From</label>
              <div style="position: relative;">
                <span class="input-icon">📍</span>
                <select id="pickup" name="pickup" class="form-input" required>
                  <option value="" disabled selected>Select pickup</option>
                  <?php foreach ($locations as $location): ?>
                    <option value="<?= htmlspecialchars($location) ?>"><?= htmlspecialchars($location) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <!-- Destination -->
            <div class="form-group">
              <label for="destination">To</label>
              <div style="position: relative;">
                <span class="input-icon">📍</span>
                <select id="destination" name="destination" class="form-input" required>
                  <option value="" disabled selected>Select destination</option>
                  <?php foreach ($locations as $location): ?>
                    <option value="<?= htmlspecialchars($location) ?>"><?= htmlspecialchars($location) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <!-- Travel Date -->
            <div class="form-group">
              <label for="date">📅 Travel Date</label>
              <input type="date" id="date" name="date" class="form-input" min="<?= date('Y-m-d') ?>" required />
            </div>
            <!-- Search Button -->
            <div class="form-group">
              <button type="submit" class="search-btn">
                🔍 Search Buses
              </button>
            </div>
          </div>
          <!-- Error Message Container -->
          <div id="error-container" class="error-container">
            Pickup and destination locations cannot be the same. Please select different locations.
          </div>
          <!-- Swap Button -->
          <div style="margin-top: 10px; text-align: center;">
            <button type="button" class="search-btn" id="swap">⇄ Swap</button>
          </div>
        </form>
      </div>
    </div>
  </section>
  
  <!-- Features Section -->
  <section class="features">
    <div class="container">
      <div class="section-title">
        <h2>Why Choose Us?</h2>
        <p>Experience the best bus travel service in Nepal</p>
      </div>
      <div class="features-grid">
        <div class="feature-card">
          <div class="feature-icon">🛡️</div>
          <h3>Safe & Secure</h3>
          <p>Licensed drivers and well-maintained buses ensure your safety throughout the journey.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon">⏰</div>
          <h3>On-Time Service</h3>
          <p>Punctual departures and arrivals with real-time tracking of your bus location.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon">💳</div>
          <h3>Easy Booking</h3>
          <p>Book your tickets online with multiple payment options and instant confirmation.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon">❤️</div>
          <h3>Comfort First</h3>
          <p>Air-conditioned buses with comfortable seating and onboard amenities.</p>
        </div>
      </div>
    </div>
  </section>
  
  <!-- Stats Section -->
  <section class="stats">
    <div class="container">
      <div class="stats-grid">
        <div class="stat-item">
          <h3>50,000+</h3>
          <p>Happy Customers</p>
        </div>
        <div class="stat-item">
          <h3>100+</h3>
          <p>Bus Routes</p>
        </div>
        <div class="stat-item">
          <h3>500+</h3>
          <p>Daily Trips</p>
        </div>
        <div class="stat-item">
          <h3>24/7</h3>
          <p>Customer Support</p>
        </div>
      </div>
    </div>
  </section>
  
  <!-- Footer -->
  <footer class="footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-section">
          <h3>Nepal Bus Service</h3>
          <p>Your trusted partner for comfortable and safe bus travel across Nepal.</p>
          <div class="stars">
            <span class="star">★</span>
            <span class="star">★</span>
            <span class="star">★</span>
            <span class="star">★</span>
            <span class="star">★</span>
          </div>
        </div>
        <div class="footer-section">
          <h4>Quick Links</h4>
          <ul>
            <li><a href="#book">Book Tickets</a></li>
            <li><a href="#track">Track Bus</a></li>
            <li><a href="#cancel">Cancel Booking</a></li>
            <li><a href="#routes">Routes</a></li>
          </ul>
        </div>
        <div class="footer-section">
          <h4>Support</h4>
          <ul>
            <li><a href="#help">Help Center</a></li>
            <li><a href="#terms">Terms & Conditions</a></li>
            <li><a href="#privacy">Privacy Policy</a></li>
            <li><a href="#refund">Refund Policy</a></li>
          </ul>
        </div>
        <div class="footer-section">
          <h4>Contact Us</h4>
          <div class="contact-item"><span>📞</span><span>+977-1-4567890</span></div>
          <div class="contact-item"><span>✉️</span><span>info@smartYatri.com</span></div>
          <div class="contact-item"><span>📍</span><span>Kathmandu, Nepal</span></div>
        </div>
      </div>
      <div class="footer-bottom">
        <p>&copy; 2025 SmartYatri. All rights reserved.</p>
      </div>
    </div>
  </footer>
  
  <!-- JS for Swap Button and Form Validation -->
  <script>
    document.getElementById('swap').addEventListener('click', function () {
      const pickup = document.getElementById('pickup');
      const destination = document.getElementById('destination');
      const temp = pickup.value;
      pickup.value = destination.value;
      destination.value = temp;
      
      // Hide error message when swapping
      document.getElementById('error-container').classList.remove('show');
    });
    
    // Form validation to prevent same pickup and destination
    document.getElementById('bookingForm').addEventListener('submit', function(event) {
      const pickup = document.getElementById('pickup').value;
      const destination = document.getElementById('destination').value;
      const errorContainer = document.getElementById('error-container');
      
      if (pickup === destination) {
        event.preventDefault(); // Prevent form submission
        errorContainer.classList.add('show'); // Show error message
        
        // Scroll to error message
        errorContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } else {
        errorContainer.classList.remove('show'); // Hide error message if it was previously shown
      }
    });
    
    // Hide error message when user changes the form
    document.getElementById('pickup').addEventListener('change', function() {
      document.getElementById('error-container').classList.remove('show');
    });
    
    document.getElementById('destination').addEventListener('change', function() {
      document.getElementById('error-container').classList.remove('show');
    });
    
    document.getElementById('date').addEventListener('change', function() {
      document.getElementById('error-container').classList.remove('show');
    });
  </script>
</body>
</html>