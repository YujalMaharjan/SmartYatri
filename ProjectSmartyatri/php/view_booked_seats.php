<?php
session_start();
include('connect.php');
// Admin authentication check
if (!isset($_SESSION['usertype']) || $_SESSION['usertype'] !== 'admin') {
    echo "Please log in as an admin.";
    exit();
}
if (!isset($_SESSION['username'])) {
    echo "Session error: Username not found. Please log in again.";
    exit();
}
$username = $_SESSION['username'];

// Query to get booked seats with user and bus information
$query = "SELECT t.id, t.seat, 
                 u.fullname, u.username,
                 br.pickup_location, br.destination_location, br.bus_type
          FROM ticket t
          JOIN user u ON t.user_id = u.user_id
          JOIN bus_route br ON t.bus_id = br.bus_id
          ORDER BY t.id DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Booked Seats Details - Smartyatri Admin</title>
    <link rel="stylesheet" href="../css/ViewBookedSeatsByAdmin.css">
    <style>
        .booked-seats-container {
            width: 100%;
            max-width: 1200px;
            margin: 10px auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .booked-seats-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .booked-seats-table th, .booked-seats-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        .booked-seats-table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .booked-seats-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .booked-seats-table tr:hover {
            background-color: #f1f1f1;
        }
        .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .back-button {
            background-color: #4CAF50;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 16px;
        }
        .back-button:hover {
            background-color: #45a049;
        }
        .table-container {
            max-height: 500px;
            overflow-y: auto;
            margin-top: 20px;
        }
        .no-results {
            text-align: center;
            padding: 20px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Header -->
        <div class="header">
            <div class="logo">
                <a href="homepage.php">Smartyatri</a>
            </div>
        </div>
        <!-- Navigation -->
        <div class="nav">
            <div class="nav1">
                <h1>Booked Seats Details</h1>
            </div>
            <div class="nav2">
                <ul>
                    <li><a class="l_button" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-container">
            <div class="booked-seats-container">
                <div class="header-actions">
                    <h2>Booked Seats Information</h2>
                    <!-- <a href="admin.php" class="back-button">← Back to Dashboard</a>
                </div>
                 -->
                <!-- Booked Seats Table -->
                <div class="table-container">
                    <?php
                    if (mysqli_num_rows($result) > 0) {
                        echo "<table class='booked-seats-table'>
                                <tr>
                                    <th>Ticket ID</th>
                                    <th>Passenger</th>
                                    <th>Route</th>
                                    <th>Bus Type</th>
                                    <th>Seat Number</th>
                                </tr>";
                        
                        while ($row = mysqli_fetch_assoc($result)) {
                            echo "<tr>
                                    <td>{$row['id']}</td>
                                    <td>{$row['fullname']} ({$row['username']})</td>
                                    <td>{$row['pickup_location']} to {$row['destination_location']}</td>
                                    <td>{$row['bus_type']}</td>
                                    <td>{$row['seat']}</td>
                                  </tr>";
                        }
                        
                        echo "</table>";
                    } else {
                        echo "<div class='no-results'>No booked seats found.</div>";
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>&copy; 2024, All Rights Reserved,<br>Designed by: <b>Smartyatri</b></p>
        </div>
    </div>
</body>
</html>