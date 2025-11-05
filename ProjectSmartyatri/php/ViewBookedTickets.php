<?php
include("connect.php");
session_start();
if (!isset($_SESSION["username"])) {
    header("location:login.php");
}
 $username = $_SESSION["username"];

// Get user_id from database using username
 $stmt = $conn->prepare("SELECT user_id FROM user WHERE username = ?");
 $stmt->bind_param("s", $username);
 $stmt->execute();
 $result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Error: User not found.");
}
 $user = $result->fetch_assoc();
 $user_id = $user['user_id'];
 $stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/view.css">
    <title>Booked Tickets</title>
    <style>
        .route-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 30px;
            transition: transform 0.3s ease;
        }
        .route-card:hover {
            transform: translateY(-5px);
        }
        .route-header {
            display: flex;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .route-image {
            width: 80px;
            height: 80px;
            margin-right: 20px;
        }
        .route-info {
            flex-grow: 1;
        }
        .route-info h2 {
            margin: 0 0 10px 0;
            color: #0f3460;
        }
        .route-info label {
            display: block;
            margin: 5px 0;
            font-size: 16px;
            color: #333;
        }
        .route-info .label-title {
            font-weight: bold;
            color: #0f3460;
        }
        .bus-id {
            background-color: #e3f2fd;
            padding: 5px 10px;
            border-radius: 15px;
            display: inline-block;
            margin: 5px 0;
            font-weight: bold;
            color: #1565c0;
        }
        .seats-container {
            margin-top: 20px;
        }
        .seats-container h3 {
            margin-bottom: 15px;
            color: #0f3460;
        }
        .seat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border: 1px solid #eee;
            border-radius: 8px;
            margin-bottom: 10px;
            background-color: #f9f9f9;
        }
        .seat-info {
            display: flex;
            align-items: center;
        }
        .seat-number {
            background-color: #075cc3;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            margin-right: 15px;
            font-weight: bold;
        }
        .seat-price {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        .cancel-btn {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .cancel-btn:hover {
            background-color: #c82333;
        }
        .cancel-btn:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }
        .no-tickets {
            text-align: center;
            padding: 40px;
            font-size: 18px;
            color: #666;
        }
        .error-message {
            color: #dc3545;
            text-align: center;
            padding: 15px;
            background-color: #f8d7da;
            border-radius: 5px;
            margin: 20px 0;
        }
        .expired-notice {
            color: #6c757d;
            font-style: italic;
            font-size: 14px;
        }
        .rating-box {
            margin-top: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .stars {
            display: inline-flex;
            direction: ltr;
            cursor: pointer;
        }
        .star {
            font-size: 20px;
            color: #ffd166;
            margin-right: 2px;
        }
        .star.inactive {
            color: #ddd;
        }
        .rate-btn {
            background-color: #28a745;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
        }
        .rate-btn[disabled] { opacity: .7; cursor: not-allowed; }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Header Section -->
        <div class="header">
            <div class="logo">
                <a href="homepage.php">SmartYatri</a>
            </div>
        </div>
        <!-- Navigation Bar -->
        <div class="nav">
            <div class="nav1">
                <h1>Booked Tickets</h1>
            </div>
            <div class="nav2">
                <ul>
                    <li><a href="user.php">User Panel</a></li>
                    <li><a class="logout_button" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
        <!-- Main Content -->
        <div class="container">
            <h1>Your Booked Tickets</h1>
            <div class="grid">
                <?php
                // Get current date and time for comparison
                $currentDate = date('Y-m-d');
                $currentTime = date('H:i:s');
                
                // Query using actual ticket table columns
                $query = "
       
SELECT 
    t.id AS ticket_id, 
    t.bus_id, 
    br.pickup_location, 
    br.destination_location, 
    t.amount, 
    t.seat, 
    t.travel_date,
    t.departure_time
FROM ticket t
JOIN bus_route br ON t.bus_id = br.bus_id
WHERE t.user_id = ?
ORDER BY t.travel_date DESC, t.bus_id, t.seat";

                
                // Prepare the query
                if ($stmt = mysqli_prepare($conn, $query)) {
                    // Bind parameters
                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    // Execute the query
                    mysqli_stmt_execute($stmt);
                    // Get result
                    $result = mysqli_stmt_get_result($stmt);
                    
                    if ($result) {
                        if (mysqli_num_rows($result) > 0) {
                            // Group tickets by route and date
                            $groupedTickets = [];
                            while ($row = mysqli_fetch_assoc($result)) {
                                $routeKey = $row['bus_id'] . '|' . $row['travel_date'];
                                
                                if (!isset($groupedTickets[$routeKey])) {
                                    // Handle travel date
                                    $travelDate = $row['travel_date'];
                                    if (empty($travelDate) || $travelDate == '0000-00-00' || $travelDate == '1970-01-01') {
                                        $travelDate = date('F j, Y');
                                    } else {
                                        $travelDate = date('F j, Y', strtotime($travelDate));
                                    }
                                    
                                    // Handle departure time
                                    $departureTime = '';
                                    if (!empty($row['departure_time']) && $row['departure_time'] != '00:00:00') {
                                        $departureTime = date('h:i A', strtotime($row['departure_time']));
                                    }
                                    
                                    // Check if ticket is cancellable (future date)
                                    $isCancellable = true;
                                    $ticketDate = $row['travel_date'];
                                    
                                    if ($ticketDate < $currentDate) {
                                        // Date is in the past
                                        $isCancellable = false;
                                    } elseif ($ticketDate == $currentDate && !empty($row['departure_time'])) {
                                        // Today's ticket - check if departure time has passed
                                        if ($row['departure_time'] <= $currentTime) {
                                            $isCancellable = false;
                                        }
                                    }
                                    
                                    $groupedTickets[$routeKey] = [
                                        'bus_id' => $row['bus_id'],
                                        'pickup_location' => $row['pickup_location'],
                                        'destination_location' => $row['destination_location'],
                                        'travel_date' => $travelDate,
                                        'departure_time' => $departureTime,
                                        'travel_date_raw' => $row['travel_date'],
                                        'departure_time_raw' => $row['departure_time'],
                                        'is_cancellable' => $isCancellable,
                                        'seats' => []
                                    ];
                                }
                                
                                $groupedTickets[$routeKey]['seats'][] = [
                                    'ticket_id' => $row['ticket_id'],
                                    'seat' => $row['seat'],
                                    'amount' => $row['amount']
                                ];
                            }
                            
                            // Display grouped tickets
                            foreach ($groupedTickets as $route) {
                                ?>
                                <div class="route-card">
                                    <div class="route-header">
                                        <img src="../photos/buslogopfp.png" alt="busphoto" class="route-image">
                                        <div class="route-info">
                                            <div class="bus-id">Bus ID: <?php echo htmlspecialchars($route['bus_id']); ?></div>
                                            <label><span class="label-title">Pickup:</span> <?php echo htmlspecialchars($route['pickup_location']); ?></label>
                                            <label><span class="label-title">Destination:</span> <?php echo htmlspecialchars($route['destination_location']); ?></label>
                                            <label><span class="label-title">Travel Date:</span> <?php echo $route['travel_date']; ?></label>
                                            <?php if ($route['departure_time']): ?>
                                            <label><span class="label-title">Departure Time:</span> <?php echo $route['departure_time']; ?></label>
                                            <?php endif; ?>
                                            <?php
                                            // Determine if rating is allowed (completed trips only)
                                            $canRate = !$route['is_cancellable'];
                                            $existingRating = null;
                                            if ($canRate) {
                                                if ($rst = $conn->prepare("SELECT rating, comment FROM rating WHERE user_id = ? AND bus_id = ? AND travel_date = ? AND departure_time = ? LIMIT 1")) {
                                                    $rst->bind_param('iiss', $user_id, $route['bus_id'], $route['travel_date_raw'], $route['departure_time_raw']);
                                                    $rst->execute();
                                                    $rres = $rst->get_result();
                                                    if ($rrow = $rres->fetch_assoc()) {
                                                        $existingRating = $rrow;
                                                    }
                                                    $rst->close();
                                                }
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    
                                    <div class="seats-container">
                                        <h3>Booked Seats</h3>
                                        <?php foreach ($route['seats'] as $seat): ?>
                                        <div class="seat-item">
                                            <div class="seat-info">
                                                <div class="seat-number"><?php echo htmlspecialchars($seat['seat']); ?></div>
                                                <div class="seat-price">Rs <?php echo htmlspecialchars($seat['amount']); ?></div>
                                            </div>
                                            <?php if ($route['is_cancellable']): ?>
                                                <form method="post" action="CancelBooking.php">
                                                    <input type="hidden" name="bus_id" value="<?php echo htmlspecialchars($route['bus_id']); ?>">
                                                    <input type="hidden" name="seat" value="<?php echo htmlspecialchars($seat['seat']); ?>">
                                                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                                                    <button type="submit" class="cancel-btn">Cancel Seat</button>
                                                </form>
                                            <?php else: ?>
                                                <button class="cancel-btn" disabled>Expired</button>
                                                <div class="expired-notice">Cannot cancel past tickets</div>
                                            <?php endif; ?>
                                        </div>
                                        <?php endforeach; ?>
                                        <?php if ($canRate): ?>
                                            <div class="rating-box">
                                                <div class="stars" data-initial="<?php echo $existingRating ? (int)$existingRating['rating'] : 0; ?>">
                                                    <span class="star" data-value="1">★</span>
                                                    <span class="star" data-value="2">★</span>
                                                    <span class="star" data-value="3">★</span>
                                                    <span class="star" data-value="4">★</span>
                                                    <span class="star" data-value="5">★</span>
                                                </div>
                                                <input type="hidden" class="rating-input" value="<?php echo $existingRating ? (int)$existingRating['rating'] : 0; ?>">
                                                <input type="text" class="rating-comment" placeholder="Optional comment" maxlength="500" value="<?php echo $existingRating ? htmlspecialchars($existingRating['comment']) : ''; ?>">
                                                <button class="rate-btn" data-bus="<?php echo (int)$route['bus_id']; ?>" data-date="<?php echo htmlspecialchars($route['travel_date_raw']); ?>" data-time="<?php echo htmlspecialchars($route['departure_time_raw']); ?>"><?php echo $existingRating ? 'Update Rating' : 'Submit Rating'; ?></button>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php
                            }
                        } else {
                            echo "<div class='no-tickets'>No tickets found</div>";
                        }
                    } else {
                        echo "<div class='error-message'>Error fetching data: " . mysqli_error($conn) . "</div>";
                    }
                    // Close the prepared statement
                    mysqli_stmt_close($stmt); 
                }
                ?>
            </div>
        </div>
        <div class="clear"></div>
        <!-- Footer Section -->
        <div class="footer" style="margin-top: 0px;">
            <p>&copy; 2025, All Rights Reserved,<br>Designed by: <b>SmartYatri</b></p>
        </div>
    </div>
</body>
</html>
<script>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.stars').forEach(starBox => {
    const hidden = starBox.parentElement.querySelector('.rating-input');
    function paint(val){
      starBox.querySelectorAll('.star').forEach(st => {
        const v = parseInt(st.getAttribute('data-value'));
        st.classList.toggle('inactive', v > val);
      });
    }
    const initial = parseInt(starBox.getAttribute('data-initial')||'0');
    paint(initial);
    starBox.addEventListener('click', (e)=>{
      const t = e.target.closest('.star');
      if(!t) return;
      const val = parseInt(t.getAttribute('data-value'));
      hidden.value = val;
      paint(val);
    });
  });

  document.querySelectorAll('.rate-btn').forEach(btn => {
    btn.addEventListener('click', async ()=>{
      const box = btn.parentElement;
      const rating = parseInt(box.querySelector('.rating-input').value||'0');
      const comment = box.querySelector('.rating-comment').value||'';
      if(!rating || rating < 1 || rating > 5){
        alert('Please select a rating between 1 and 5');
        return;
      }
      btn.disabled = true;
      try {
        const form = new FormData();
        form.append('bus_id', btn.getAttribute('data-bus'));
        form.append('travel_date', btn.getAttribute('data-date'));
        form.append('departure_time', btn.getAttribute('data-time'));
        form.append('rating', rating.toString());
        form.append('comment', comment);
        const res = await fetch('rate_bus.php', { method: 'POST', body: form });
        const json = await res.json();
        if(json.ok){
          alert('Rating saved');
        } else {
          alert('Failed: ' + (json.error || 'Unknown error'));
        }
      } catch(err){
        alert('Network error');
      } finally {
        btn.disabled = false;
      }
    });
  });
});
</script>