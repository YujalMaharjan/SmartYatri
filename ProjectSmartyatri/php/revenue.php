<?php
session_start();
include('connect.php');
// Only allow admin
if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
    echo "Access denied.";
    exit();
}

// Handle logout
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
   
  <link rel="stylesheet" href="../css/viewrevenue.css" />
  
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
                <h1>View Revenue</h1>
            </div>
            <div class="nav2">
                <ul>
                    <li><a href="admin.php">Admin Panel</a></li>
                    <li><a href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
<!-- <div class="button-container">
  <a class="back-btn" href="admin.php">← Back to Dashboard</a>
  <form method="post" style="display: inline;">
    <button type="submit" name="logout" class="logout-btn">Logout</button>
  </form>
</div> -->

<h1>Revenue Breakdown by Route</h1>
<table>
  <tr>
    <th>Pickup</th>
    <th>Destination</th>
    <th>Bus Type</th>
    <th>Price</th>
    <th>User</th>
    <th>Seats Booked</th>
    <th>User Revenue</th>
  </tr>
  
  <?php
  $query = "
      SELECT 
          br.pickup_location,
          br.destination_location,
          br.bus_type,
          br.price,
          u.username,
          COUNT(t.id) AS seats_booked,
          SUM(t.amount) AS user_revenue
      FROM ticket t
      JOIN bus_route br ON t.bus_id = br.bus_id
      JOIN user u ON t.user_id = u.user_id
      GROUP BY br.pickup_location, br.destination_location, br.bus_type, br.price, u.username
      ORDER BY br.pickup_location, br.destination_location, user_revenue DESC
  ";
  $result = mysqli_query($conn, $query);
  $grandTotal = 0;
  if (mysqli_num_rows($result) > 0) {
      while ($row = mysqli_fetch_assoc($result)) {
          $grandTotal += $row['user_revenue'];
          echo "<tr>
              <td>" . htmlspecialchars($row['pickup_location']) . "</td>
              <td>" . htmlspecialchars($row['destination_location']) . "</td>
              <td>" . htmlspecialchars($row['bus_type']) . "</td>
              <td>Rs. " . number_format($row['price']) . "</td>
              <td>" . htmlspecialchars($row['username']) . "</td>
              <td>" . $row['seats_booked'] . "</td>
              <td>Rs. " . number_format($row['user_revenue']) . "</td>
          </tr>";
      }
      echo "<tr style='font-weight:bold; background-color:#ffe8a1;'>
              <td colspan='6' style='text-align:right;'>Total Revenue:</td>
              <td>Rs. " . number_format($grandTotal) . "</td>
            </tr>";
  } else {
      echo "<tr><td colspan='7'>No revenue data available.</td></tr>";
  }
  ?>
    
</table>
<!-- Footer Section -->
        <div class="footer">
            <p>&copy; 2025, All Rights Reserved,<br>Designed by: <b>SmartYatri</b></p>
        </div>
    </div>
</body>
</html>