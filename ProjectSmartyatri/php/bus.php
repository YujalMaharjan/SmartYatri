<?php
session_start();
include('connect.php');

// Set timezone to Kathmandu
date_default_timezone_set('Asia/Kathmandu');

// Initialize variables
 $pickup = $_POST['pickup'] ?? $_GET['pickup'] ?? '';
 $destination = $_POST['destination'] ?? $_GET['destination'] ?? '';
 $date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
 $time_slot = $_POST['time_slot'] ?? $_GET['time_slot'] ?? '';
 $error_message = '';
 $bus_data = [];
 $locations = [];
 $time_slots = [];

// Auto-search after login or when returning from another page
if (!empty($_SESSION['search_params']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $pickup = $_SESSION['search_params']['pickup'] ?? '';
    $destination = $_SESSION['search_params']['destination'] ?? '';
    $date = $_SESSION['search_params']['date'] ?? '';
    // For auto-search, we want to show all buses, so set time_slot to empty
    $time_slot = '';
    
    if ($pickup && $destination && $pickup !== $destination) {
        // Update session to reflect that we are now showing all buses (without time_slot filter)
        $_SESSION['search_params'] = [
            'pickup' => $pickup,
            'destination' => $destination,
            'date' => $date,
            'time_slot' => $time_slot
        ];
        
        // Build query with time filtering for today
        if ($date == date('Y-m-d')) {
            $current_time = date('H:i:s');
            $query = "SELECT * FROM bus_route WHERE pickup_location=? AND destination_location=? AND departure_time > ? AND status='active' ORDER BY departure_time";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("sss", $pickup, $destination, $current_time);
        } else {
            $query = "SELECT * FROM bus_route WHERE pickup_location=? AND destination_location=? AND status='active' ORDER BY departure_time";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ss", $pickup, $destination);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $bus_data[] = $row;
        }
        $stmt->close();
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Store search parameters in session for potential redirect after login
    $_SESSION['search_params'] = [
        'pickup' => $pickup,
        'destination' => $destination,
        'date' => $date,
        'time_slot' => $time_slot
    ];
    // Validate pickup and destination are different
    if ($pickup === $destination) {
        $error_message = "Pickup and destination locations cannot be the same. Please select different locations.";
    } else {
        // Build query with time filtering for today
        if ($date == date('Y-m-d')) {
            $current_time = date('H:i:s');
            if ($time_slot) {
                $query = "SELECT * FROM bus_route WHERE pickup_location=? AND destination_location=? AND departure_time=? AND departure_time > ? AND status='active' ORDER BY departure_time";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ssss", $pickup, $destination, $time_slot, $current_time);
            } else {
                $query = "SELECT * FROM bus_route WHERE pickup_location=? AND destination_location=? AND departure_time > ? AND status='active' ORDER BY departure_time";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("sss", $pickup, $destination, $current_time);
            }
        } else {
            if ($time_slot) {
                $query = "SELECT * FROM bus_route WHERE pickup_location=? AND destination_location=? AND departure_time=? AND status='active' ORDER BY departure_time";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("sss", $pickup, $destination, $time_slot);
            } else {
                $query = "SELECT * FROM bus_route WHERE pickup_location=? AND destination_location=? AND status='active' ORDER BY departure_time";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ss", $pickup, $destination);
            }
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $bus_data[] = $row;
        }
        $stmt->close();
    }
}

// Get all unique locations
 $p_query = "SELECT DISTINCT pickup_location FROM bus_route WHERE status='active'";
 $p_result = mysqli_query($conn, $p_query);
while ($row = mysqli_fetch_assoc($p_result)) {
    $locations[] = $row['pickup_location'];
}
 $d_query = "SELECT DISTINCT destination_location FROM bus_route WHERE status='active'";
 $d_result = mysqli_query($conn, $d_query);
while ($row = mysqli_fetch_assoc($d_result)) {
    $locations[] = $row['destination_location'];
}
 $locations = array_unique($locations);
sort($locations);

// Get available time slots if route is selected (from bus_route)
if ($pickup && $destination && $pickup !== $destination) {
    $time_query = "SELECT DISTINCT departure_time FROM bus_route WHERE pickup_location=? AND destination_location=? AND status='active' ORDER BY departure_time";
    $time_stmt = $conn->prepare($time_query);
    $time_stmt->bind_param("ss", $pickup, $destination);
    $time_stmt->execute();
    $time_result = $time_stmt->get_result();
    while ($row = $time_result->fetch_assoc()) {
        if (!empty($row['departure_time'])) {
            $time_slots[] = $row['departure_time'];
        }
    }
    $time_stmt->close();
    
    // Filter out past times if date is today
    if ($date == date('Y-m-d')) {
        $current_time = date('H:i:s');
        $time_slots = array_filter($time_slots, function($time) use ($current_time) {
            return $time > $current_time;
        });
        $time_slots = array_values($time_slots);
    }
}

// Build route -> times map for JS (no AJAX)
 $route_times_map = [];
 $mapSql = "SELECT pickup_location, destination_location, departure_time 
          FROM bus_route 
          WHERE departure_time IS NOT NULL AND departure_time <> '' AND status='active'";
 $mapRes = $conn->query($mapSql);
if ($mapRes) {
    while ($r = $mapRes->fetch_assoc()) {
        $key = $r['pickup_location'] . '||' . $r['destination_location'];
        if (!isset($route_times_map[$key])) $route_times_map[$key] = [];
        $route_times_map[$key][] = $r['departure_time'];
    }
    foreach ($route_times_map as $k => $arr) {
        $arr = array_unique($arr);
        sort($arr);
        $route_times_map[$k] = array_values($arr);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>🚌 SmartYatri - Bus Booking</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="../css/bus.css" />
</head>
<body>
  <!-- Top Header -->
  <div class="top-header">
    <div class="container">
      <div class="contact-info">
        <span><i class="fas fa-phone"></i> 01-5970796</span>
        <span><i class="fas fa-phone"></i> 01-4115951</span>
        <span><i class="fas fa-envelope"></i> info@smartyatri.com</span>
      </div>
      <div class="user-actions">
        <a href="viewBookedTickets.php"><i class="fas fa-ticket-alt"></i> Manage Tickets</a>
        <a href="edit_profile.php"><i class="fas fa-user"></i></a>
        <?php if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true): ?> 
          <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Log Out</a> 
        <?php else: ?> 
          <a href="login.php"><i class="fas fa-lock"></i> Log In</a>
          <a href="register.php"><i class="fas fa-user-plus"></i> Sign Up</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
  
  <!-- Main Header -->
  <header class="main-header">
    <div class="container">
      <div class="logo">
        <div class="logo-icon"><i class="fas fa-bus"></i></div>
        <div class="logo-text">
          <h1><a href="user.php"> SmartYatri </h1>
          <p><i class="fas fa-check-circle"></i> Trusted Ticketing Platform</p>
        </div>
      </div>
      <nav class="navigation">
        <a href="#" class="nav-link"><i class="fas fa-map-marked-alt"></i> Tours</a>
        <a href="#" class="nav-link"><i class="fas fa-clipboard-list"></i> Reservation</a>
        <a href="#" class="nav-link"><i class="fas fa-question-circle"></i> FAQ</a>
        <a href="contact.php" class="nav-link"><i class="fas fa-envelope"></i> Contact Us</a>
      </nav>
    </div>
  </header>
  
  <!-- Hero Section with Search Form -->
  <section class="hero-section">
    <div class="container">
      <form class="booking-form" method="POST" action="" id="busForm">
        <h2 class="form-title">Find Your Perfect Journey</h2>
        <div class="form-row">
          <div class="form-group">
            <label><i class="fas fa-map-marker-alt"></i> From</label>
            <select name="pickup" id="pickup" class="form-input" required>
              <option value="" disabled selected>Select pickup location</option>
              <?php foreach ($locations as $loc): ?>
                <option value="<?= htmlspecialchars($loc) ?>" <?= $pickup == $loc ? 'selected' : '' ?>>
                  <?= htmlspecialchars($loc) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="swap-button">
            <button type="button" class="swap-btn" id="swap"><i class="fas fa-exchange-alt"></i></button>
          </div>
          
          <div class="form-group">
            <label><i class="fas fa-map-marker-alt"></i> To</label>
            <select name="destination" id="destination" class="form-input" required>
              <option value="" disabled selected>Select destination</option>
              <?php foreach ($locations as $loc): ?>
                <option value="<?= htmlspecialchars($loc) ?>" <?= $destination == $loc ? 'selected' : '' ?>>
                  <?= htmlspecialchars($loc) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="form-group">
            <label><i class="fas fa-calendar-alt"></i> Travel Date</label>
            <input type="date" name="date" id="date" class="form-input" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($date) ?>" required>
          </div>
          
          <div class="form-group" style="position: relative;">
            <label><i class="fas fa-clock"></i> Departure Time</label>
            <select name="time_slot" id="time_slot" class="form-input">
              <option value="" selected>All available times</option>
              <?php if (!empty($time_slots)): ?>
                <?php foreach ($time_slots as $time): ?>
                  <option value="<?= htmlspecialchars($time) ?>" <?= $time_slot == $time ? 'selected' : '' ?>>
                    <?= date('h:i A', strtotime($time)) ?>
                  </option>
                <?php endforeach; ?>
              <?php endif; ?>
            </select>
          </div>
        </div>
        
        <button type="submit" class="search-button"><i class="fas fa-search"></i> Search Buses</button>
      </form>
    </div>
  </section>
  
  <!-- Results Section -->
  <section class="results-section">
    <div class="container">
      <h2 class="section-title">Available Buses</h2>
      
      <?php if (!empty($_SESSION['search_params']) && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
        <div class="login-redirect-message">
          <i class="fas fa-info-circle"></i>
          <p>Welcome back! Here are the search results from your previous search.</p>
        </div>
      <?php endif; ?>
      
      <?php if (!empty($error_message)): ?>
        <div class="error-container">
          <i class="fas fa-exclamation-circle"></i>
          <p class="error-message"><?= htmlspecialchars($error_message) ?></p>
        </div>
      <?php endif; ?>
      
      <div class="loading" id="loading" style="display:none;">
        <div class="loading-spinner"></div>
        <p>Searching for buses...</p>
      </div>
      
      <div id="bus-results-container">
        <?php 
        // Filter buses for today's date before displaying
        $filtered_bus_data = [];
        if (!empty($bus_data)) {
            if ($date == date('Y-m-d')) {
                // Get current timestamp
                $current_timestamp = time();
                
                foreach ($bus_data as $bus) {
                    // Skip if departure time is empty
                    if (empty($bus['departure_time'])) {
                        continue;
                    }
                    
                    // Create timestamp for bus departure time
                    $bus_timestamp = strtotime($date . ' ' . $bus['departure_time']);
                    
                    // Only include buses with departure time in the future
                    if ($bus_timestamp > $current_timestamp) {
                        $filtered_bus_data[] = $bus;
                    }
                }
            } else {
                // For other dates, include all buses
                $filtered_bus_data = $bus_data;
            }
        }
        
        // Build rating summary for the buses shown
        $rating_summary = [];
        if (!empty($filtered_bus_data)) {
            $busIds = [];
            foreach ($filtered_bus_data as $b) { $busIds[] = (int)$b['bus_id']; }
            $busIds = array_values(array_unique(array_filter($busIds)));
            if (!empty($busIds)) {
                $idList = implode(',', array_map('intval', $busIds));
                $sql = "SELECT bus_id, ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS rating_count FROM rating WHERE bus_id IN ($idList) GROUP BY bus_id";
                $res = @$conn->query($sql);
                if ($res) {
                    while ($row = $res->fetch_assoc()) {
                        $rating_summary[(int)$row['bus_id']] = [
                            'avg' => (float)$row['avg_rating'],
                            'count' => (int)$row['rating_count']
                        ];
                    }
                }
            }
        }

        if (!empty($filtered_bus_data)):
        ?>
          <?php foreach ($filtered_bus_data as $bus): ?>
          <div class="bus-card">
            <!-- Left Side - Bus Shift and Time -->
            <div class="bus-time-shift">
              <div class="bus-shift">
                <?php 
                $hour = date('H', strtotime($bus['departure_time'] ?? '12:00:00'));
                echo ($hour >= 21 || $hour < 5) ? "Night Shift" : "Day Shift";
                ?>
              </div>
              <div class="bus-departure-time">
                <?= isset($bus['departure_time']) ? date('h:i', strtotime($bus['departure_time'])) : 'All' ?>
              </div>
              <div class="time-period">
                <?= isset($bus['departure_time']) ? date('A', strtotime($bus['departure_time'])) : 'Times' ?>
              </div>
            </div>
            
            <!-- Middle Section - Route and Details -->
            <div class="bus-details">
              <div>
                <div class="bus-route">
                  <i class="fas fa-route"></i> 
                  <?= htmlspecialchars($bus['pickup_location']) ?> → 
                  <?= htmlspecialchars($bus['destination_location']) ?>
                </div>
                <div class="bus-info">
                  <?php 
                  $r = $rating_summary[$bus['bus_id']] ?? null; 
                  if ($r): ?>
                  <div class="bus-rating">
                    <i class="fas fa-star" style="color:#f4c430;"></i>
                    <?= htmlspecialchars(number_format($r['avg'],1)) ?>
                    (<?= htmlspecialchars($r['count']) ?>)
                  </div>
                  <?php endif; ?>
                  <div class="bus-price">
                    <i class="fas fa-money-bill-wave"></i> 
                    Rs. <?= htmlspecialchars($bus['price']) ?>
                  </div>
                  <div class="bus-type">
                    <i class="fas fa-bus"></i> 
                    <?= htmlspecialchars($bus['bus_type']) ?>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Right Side - View Button -->
            <div class="bus-action">
              <a class="btn-view" href="selectseat.php?bus_id=<?= htmlspecialchars($bus['bus_id']) ?>&time=<?= htmlspecialchars($bus['departure_time'] ?? '') ?>&date=<?= htmlspecialchars($date) ?>&pickup=<?= htmlspecialchars($pickup) ?>&destination=<?= htmlspecialchars($destination) ?>">
                View Seats <i class="fas fa-arrow-right"></i>
              </a>
            </div>
          </div>
          <?php endforeach; ?>
        <?php elseif (($_SERVER['REQUEST_METHOD'] === 'POST' || (!empty($_SESSION['search_params']) && $_SERVER['REQUEST_METHOD'] !== 'POST')) && $pickup && $destination && $date && empty($error_message)): ?>
          <div class="no-bus-message">
            <div class="no-bus-icon"><i class="fas fa-bus"></i></div>
            <p>No buses available for the selected route and date.</p>
            <p>Please try a different date or route.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>
  
  <!-- Footer -->
  <footer class="footer">
    <div class="container">
      <p>&copy; 2024, All Rights Reserved, Designed by: <b>SmartYatri</b></p>
    </div>
  </footer>
  
  <script>
    // Precomputed route -> times map (from PHP)
    const ROUTE_TIMES = <?php echo json_encode($route_times_map); ?>;
    document.addEventListener('DOMContentLoaded', function() {
      const pickupSelect = document.getElementById('pickup');
      const destinationSelect = document.getElementById('destination');
      const timeSlotSelect = document.getElementById('time_slot');
      const dateInput = document.getElementById('date');
      const swapButton = document.getElementById('swap');
      const busForm = document.getElementById('busForm');
      
      function resetTimeSlot() {
        while (timeSlotSelect.options.length > 1) {
          timeSlotSelect.remove(1);
        }
        timeSlotSelect.value = '';
      }
      
      // Update time slots without AJAX (uses ROUTE_TIMES map)
      function updateTimeSlots() {
        const pickup = pickupSelect.value;
        const destination = destinationSelect.value;
        const selectedDate = dateInput.value;
        
        resetTimeSlot();
        if (!pickup || !destination || pickup === destination) return;
        
        const key = `${pickup}||${destination}`;
        let times = ROUTE_TIMES[key] || [];
        
        // If the selected date is today, filter out past times
        if (selectedDate) {
          const today = new Date();
          const todayString = today.toISOString().split('T')[0]; // YYYY-MM-DD
          
          if (selectedDate === todayString) {
            // Get current time including seconds
            const now = new Date();
            const currentHours = now.getHours();
            const currentMinutes = now.getMinutes();
            const currentSeconds = now.getSeconds();
            
            // Convert to total seconds for accurate comparison
            const currentTimeInSeconds = currentHours * 3600 + currentMinutes * 60 + currentSeconds;
            
            times = times.filter(timeStr => {
              // Parse time string (HH:MM:SS)
              const [hours, minutes, seconds = '0'] = timeStr.split(':').map(Number);
              const timeInSeconds = hours * 3600 + minutes * 60 + seconds;
              
              // Only show times that are in the future
              return timeInSeconds > currentTimeInSeconds;
            });
          }
        }
        
        if (times.length === 0) {
          const option = document.createElement('option');
          option.value = '';
          option.textContent = 'No times available';
          option.disabled = true;
          timeSlotSelect.appendChild(option);
          return;
        }
        
        // Keep "All available times" as first option
        times.forEach(time => {
          const option = document.createElement('option');
          option.value = time;
          option.textContent = new Date(`1970-01-01T${time}`).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
          timeSlotSelect.appendChild(option);
        });
      }
      
      function constructSeatSelectionUrl(busId, time, date, pickup, destination) {
        const params = new URLSearchParams({
          bus_id: busId,
          time: time || '',
          date: date || '',
          pickup: pickup || '',
          destination: destination || ''
        });
        return `selectseat.php?${params.toString()}`;
      }
      
      // Update all "View Seats" links to include current form data
      function updateViewSeatsLinks() {
        const currentDate = dateInput.value;
        const currentPickup = pickupSelect.value;
        const currentDestination = destinationSelect.value;
        const currentTime = timeSlotSelect.value;
        const viewButtons = document.querySelectorAll('.btn-view');
        
        viewButtons.forEach(button => {
          const url = new URL(button.href, window.location.origin);
          const busId = url.searchParams.get('bus_id');
          // Use selected time from dropdown, or original time from href
          const timeToUse = currentTime || url.searchParams.get('time');
          button.href = constructSeatSelectionUrl(busId, timeToUse, currentDate, currentPickup, currentDestination);
        });
      }
      
      // Swap button click event - FIXED
      swapButton.addEventListener('click', function() {
        const pickupValue = pickupSelect.value;
        const destinationValue = destinationSelect.value;
        if (pickupValue && destinationValue && pickupValue !== destinationValue) {
          // Swap the values in the form
          pickupSelect.value = destinationValue;
          destinationSelect.value = pickupValue;
          // Reset time slot
          timeSlotSelect.value = '';
          // Submit the form
          busForm.submit();
        } else {
          // Just swap the values in the dropdowns without form submission
          pickupSelect.value = destinationValue;
          destinationSelect.value = pickupValue;
          
          updateTimeSlots();
          updateViewSeatsLinks();
        }
      });
      
      // Event listeners for form changes
      pickupSelect.addEventListener('change', function() {
        updateTimeSlots();
        updateViewSeatsLinks();
      });
      
      destinationSelect.addEventListener('change', function() {
        updateTimeSlots();
        updateViewSeatsLinks();
      });
      
      timeSlotSelect.addEventListener('change', function() {
        updateViewSeatsLinks();
      });
      
      dateInput.addEventListener('change', function() {
        updateTimeSlots();
        updateViewSeatsLinks();
      });
      
      // Initialize time slots on page load if locations are pre-selected
      const initialPickup = pickupSelect.value;
      const initialDestination = destinationSelect.value;
      if (initialPickup && initialDestination && initialPickup !== initialDestination) {
        updateTimeSlots();
      }
      
      // Initialize all links
      updateViewSeatsLinks();
      
      // Hide loading animation on load
      const loadingEl = document.getElementById('loading');
      if (loadingEl) loadingEl.style.display = 'none';
      const resultsEl = document.getElementById('bus-results-container');
      if (resultsEl) resultsEl.style.display = 'block';
    });
  </script>
</body>
</html>