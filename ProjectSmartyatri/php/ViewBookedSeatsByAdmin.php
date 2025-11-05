<?php 
session_start();
include 'connect.php';

// Ensure the user is logged in
if (!isset($_SESSION['username'])) {
    die("Access denied. Only logged-in users can access this page.");
}

// Fetch usertype from the database based on the session username
$username = $_SESSION['username'];
$query = "SELECT usertype FROM user WHERE username = '$username'";
$result = mysqli_query($conn, $query);

if ($result && mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    
    // Check if the user is an admin
    if ($user['usertype'] !== 'admin') {
        die("Access denied. Only admins can access this page.");
    }
} else {
    die("Error fetching user details.");
}

// Get bus ID from POST request
$bus_id = $_POST['bus_id'];

// If bus_id is not provided, handle the error
if (!$bus_id) {
    die("No bus selected.");
}

// Fetch list of booked seats for the specific bus
$bookedSeatsQuery = "SELECT seat FROM ticket WHERE bus_id = $bus_id";
$bookedSeatsResult = mysqli_query($conn, $bookedSeatsQuery);

if (!$bookedSeatsResult) {
    die("Error executing query: " . mysqli_error($conn));  // Show the actual error if query fails
}

$bookedSeats = [];
if ($bookedSeatsResult) {
    while ($row = mysqli_fetch_assoc($bookedSeatsResult)) {
        $bookedSeats[] = $row['seat'];
    }
}

// Fetch the bus details to display bus_id (or any other details if needed)
$busDetailsQuery = "SELECT bus_id FROM bus_route WHERE bus_id = $bus_id";
$busDetailsResult = mysqli_query($conn, $busDetailsQuery);

if (!$busDetailsResult) {
    die("Error executing query: " . mysqli_error($conn));  // Show the actual error if query fails
}

$busDetails = mysqli_fetch_assoc($busDetailsResult);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bus Seat Selection</title>
    <link rel="stylesheet" href="../css/ViewBookedSeatsByAdmin.css">
    <style>
/* ===========================
   View Booked Seats (Admin)
   =========================== */

/* Theme Variables (match admin colors) */
/* ===========================
   View Booked Seats (Admin)
   =========================== */

/* Theme Variables (match admin colors) */
:root {
  --bg: #f5f7fa;
  --bg-elev: #ffffff;
  --text: #333333;
  --muted: #7f8c8d;
  --header: #2c3e50;
  --sidebar: #34495e;
  --primary: #3498db;
  --primary-dark: #2980b9;
  --danger: #e74c3c;
  --danger-dark: #c0392b;
  --success: #10b981;
  --warn: #f59e0b;
  --border: #e5e7eb;
  --shadow: 0 2px 10px rgba(0,0,0,0.05);
  --shadow-lg: 0 8px 24px rgba(0,0,0,0.12);
  --radius: 10px;
}

/* Reset / Base */
* { box-sizing: border-box; }
html, body { height: 100%; }
body {
  margin: 0;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  background: var(--bg);
  color: var(--text);
  line-height: 1.6;
}

/* Wrapper */
.wrapper {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

/* Top brand header */
.header {
  background: var(--header);
  color: #fff;
  padding: 0 2rem;
  height: 64px;
  display: flex;
  align-items: center;
  box-shadow: 0 2px 5px rgba(0,0,0,.1);
}
.header .logo a {
  color: #fff;
  text-decoration: none;
  font-weight: 700;
  letter-spacing: .5px;
  font-size: 1.15rem;
}

/* Secondary nav bar (now scrolls with content) */
.nav {
  background: var(--bg-elev);
  box-shadow: 0 1px 4px rgba(0,0,0,.06);
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: .85rem 2rem;
  gap: 1rem;
  /* removed sticky positioning so it scrolls with the page */
}
.nav1 h1 {
  font-size: 1.25rem;
  color: var(--header);
  margin: 0;
}
.nav2 ul {
  list-style: none;
  display: flex;
  align-items: center;
  gap: .75rem;
  margin: 0;
  padding: 0;
}
.nav2 ul li { margin: 0; }
.nav2 .l_button {
  display: inline-block;
  background: var(--primary);
  color: #fff;
  text-decoration: none;
  padding: .5rem .95rem;
  border-radius: 6px;
  font-weight: 600;
  font-size: .95rem;
  transition: background .2s ease, transform .05s ease, box-shadow .2s ease;
  box-shadow: 0 2px 8px rgba(52,152,219,.25);
}
.nav2 .l_button:hover { background: var(--primary-dark); }
.nav2 .l_button:active { transform: translateY(1px); }

/* Main container */
.container {
  width: min(1100px, 92%);
  margin: 1.25rem auto 2rem;
}

/* Bus card */
.bus-container {
  background: var(--bg-elev);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 1.5rem;
}
.bus-container h1 {
  font-size: 1.35rem;
  color: var(--header);
  margin: 0;
}

/* Legend */
.bookedavailablecontainer {
  display: flex;
  align-items: center;
  gap: 1.25rem;
  margin: .75rem 0 1rem;
  flex-wrap: wrap;
}
.bookedavailablecontainer h3 {
  display: inline-flex;
  align-items: center;
  gap: .5rem;
  font-size: .95rem;
  color: var(--muted);
  margin: 0;
}
.color-box {
  width: 16px;
  height: 16px;
  border-radius: 3px;
  border: 2px solid transparent;
  display: inline-block;
}
.color-box.booked {
  background: #fecaca;
  border-color: #ef4444;
}
.color-box.available {
  background: #d1fae5;
  border-color: #10b981;
}

/* Bus layout */
.bus-layout {
  background: #f8fafc;
  border: 1px dashed #dbe3ea;
  border-radius: 10px;
  padding: 1rem 1rem 1.25rem;
  margin-top: .5rem;
  box-shadow: inset 0 0 0 9999px rgba(255,255,255,.25);
}

/* Seat rows */
.seat-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: .6rem;
  margin-bottom: .9rem;
  font-size: 0; /* neutralize &nbsp; spacing */
}
.seat-row:last-child { margin-bottom: 1.1rem; }

/* Create the aisle using the third seat’s left margin */
.seat-row .seat:nth-child(3) { margin-left: 2rem; }

/* Seat style */
.seat {
  width: 54px;
  height: 54px;
  border-radius: 8px;
  border: 2px solid #10b981;
  background: #d1fae5;
  color: #065f46;
  font-weight: 700;
  font-size: 12px; /* restores text size (parent is font-size: 0) */
  display: inline-flex;
  align-items: center;
  justify-content: center;
  user-select: none;
  transition: transform .15s ease, box-shadow .2s ease, filter .2s ease;
  box-shadow: 0 2px 8px rgba(16,185,129,.15);
}
.seat:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(16,185,129,.22);
}

/* Booked seats */
.seat.booked {
  background: #fecaca;
  border-color: #ef4444;
  color: #991b1b;
  box-shadow: 0 2px 8px rgba(239,68,68,.18);
  filter: grayscale(.1);
}
.seat.booked:hover {
  transform: none;
  box-shadow: 0 2px 8px rgba(239,68,68,.18);
}

/* Buttons */
.cancel_button {
  display: inline-block;
  background: linear-gradient(135deg, #6b7280 0%, #4b5563 100%);
  color: #fff;
  border: none;
  border-radius: 8px;
  padding: .7rem 1.25rem;
  font-size: .95rem;
  font-weight: 600;
  cursor: pointer;
  margin: .5rem auto 0;
  transition: transform .12s ease, box-shadow .2s ease, opacity .2s ease;
  box-shadow: 0 4px 14px rgba(75,85,99,.25);
}
.cancel_button:hover { transform: translateY(-1px); }
.cancel_button:active { transform: translateY(1px); }

/* Footer */
.footer {
  text-align: center;
  color: #6b7280;
  font-size: .95rem;
  padding: 1.25rem 1rem 2rem;
}

/* Links */
a { color: var(--primary); }
a:hover { color: var(--primary-dark); }

/* Responsive */
@media (max-width: 900px) {
  .seat { width: 50px; height: 50px; }
  .seat-row .seat:nth-child(3) { margin-left: 1.5rem; }
}
@media (max-width: 600px) {
  .nav { padding: .7rem 1rem; }
  .nav1 h1 { font-size: 1.05rem; }
  .container { width: 94%; }
  .seat { width: 46px; height: 46px; font-size: 11px; }
  .seat-row .seat:nth-child(3) { margin-left: 1rem; }
  .bus-container { padding: 1.1rem; }
}
@media (max-width: 400px) {
  .seat { width: 42px; height: 42px; font-size: 10px; }
  .seat-row .seat:nth-child(3) { margin-left: .8rem; }
  .cancel_button { width: 100%; }
}
        </style>
</head>


<body>
    <div class="wrapper">
        <div class="header">
            <div class="logo">
                <a href="homepage.php">Smartyatri</a>
            </div>
        </div>

        <div class="nav">
            <div class="nav1">
                <h1>View Booked Seats</h1>
            </div>
            <div class="nav2">
                <ul>
                    <li><a class="l_button" href="admin.php">Admin Panel</a></li>
                    <li><a class="l_button" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>

        <div class="container">
            <div class="bus-container">
                <!-- Display Bus ID -->
                <h1><?php echo"Bus ID: ". htmlspecialchars($busDetails['bus_id']); ?></h1>
                <br>
                <div class="bookedavailablecontainer">
                <h3><span class="color-box booked"></span>Booked</h3>
                <h3><span class="color-box available"></span>Available</h3>
                </div>

                <div class="bus-layout">
                    <div class="seat-row">
                        <div class="seat" id="L1">L1</div>
                        <div class="seat" id="L2">L2</div>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <div class="seat" id="R1">R1</div>
                        <div class="seat" id="R2">R2</div>
                    </div>
                    <div class="seat-row">
                        <div class="seat" id="L3">L3</div>
                        <div class="seat" id="L4">L4</div>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <div class="seat" id="R3">R3</div>
                        <div class="seat" id="R4">R4</div>
                    </div>
                    <div class="seat-row">
                        <div class="seat" id="L5">L5</div>
                        <div class="seat" id="L6">L6</div>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <div class="seat" id="R5">R5</div>
                        <div class="seat" id="R6">R6</div>
                    </div>
                    <div class="seat-row">
                        <div class="seat" id="L7">L7</div>
                        <div class="seat" id="L8">L8</div>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <div class="seat" id="R7">R7</div>
                        <div class="seat" id="R8">R8</div>
                    </div>
                    <div class="seat-row">
                        <div class="seat" id="L9">L9</div>
                        <div class="seat" id="L10">L10</div>
                        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                        <div class="seat" id="R9">R9</div>
                        <div class="seat" id="R10">R10</div>
                    </div>
                    <button type="button "class="cancel_button" onclick="document.location='viewbus.php'">Go Back</button>
                </div>
            </div>

        <div class="clear"></div>

        <div class="footer">
            <p>&copy; 2024, All Rights Reserved,<br>Designed by: <b>Smartyatri</b></p>
        </div>
    </div>

    <script>


        const bookedSeats = [
    <?php 
        foreach ($bookedSeats as $seat) {
            echo "'$seat', "; // Output each booked seat ID as a JavaScript string
        }
    ?>
];

// Highlight Booked Seats
bookedSeats.forEach(seat => {
    const seatElement = document.getElementById(seat); // Find seat by ID
    if (seatElement) {
        seatElement.classList.add('booked'); // Add 'booked' class
    }
});

    </script>
</body>

</html>
