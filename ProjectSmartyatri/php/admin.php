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

 $route_msg = "";

// Define maximum distance limit (in km)
define('MAX_DISTANCE', 2000);

// Check if status column exists, if not add it
 $check_column = mysqli_query($conn, "SHOW COLUMNS FROM bus_route LIKE 'status'");
if(mysqli_num_rows($check_column) == 0) {
    mysqli_query($conn, "ALTER TABLE bus_route ADD COLUMN status ENUM('active', 'inactive') NOT NULL DEFAULT 'active'");
}

// Handle bus route form submission (now includes departure_time)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_route'])) {
    $pickup = trim(mysqli_real_escape_string($conn, $_POST['pickup_location']));
    $destination = trim(mysqli_real_escape_string($conn, $_POST['destination_location'])); // maps to Destination_location in DB
    $bus_type = $_POST['bus_type'];
    $distance = isset($_POST['distance']) ? (float)$_POST['distance'] : 0;
    $departure_time = mysqli_real_escape_string($conn, $_POST['departure_time']);

    if ($pickup === '' || $destination === '' || $pickup === $destination) {
        $route_msg = "<div class='alert alert-danger'>Invalid pickup or destination.</div>";
    } elseif (!in_array($bus_type, ['AC', 'Deluxe', 'VIP', 'Sofa'], true)) {
        $route_msg = "<div class='alert alert-danger'>Invalid bus type.</div>";
    } elseif (!is_numeric($distance) || $distance <= 0) {
        $route_msg = "<div class='alert alert-danger'>Invalid distance.</div>";
    } elseif ($distance > MAX_DISTANCE) {
        $route_msg = "<div class='alert alert-danger'>Distance cannot exceed " . MAX_DISTANCE . " km.</div>";
    } elseif (empty($departure_time)) {
        $route_msg = "<div class='alert alert-danger'>Please choose a departure time.</div>";
    } else {
        // Calculate price based on bus type and distance
        switch ($bus_type) {
            case 'AC':     $price = $distance * 5; break;
            case 'Deluxe': $price = $distance * 4; break;
            case 'VIP':    $price = $distance * 6; break;
            case 'Sofa':   $price = $distance * 7; break;
            default:       $price = $distance * 5;
        }

        // Prevent duplicate same route+type+time
        $check_query = "
            SELECT bus_id 
            FROM bus_route 
            WHERE pickup_location='$pickup' 
              AND Destination_location='$destination' 
              AND bus_type='$bus_type'
              AND departure_time='$departure_time'
        ";
        $check_result = mysqli_query($conn, $check_query);
        if ($check_result && mysqli_num_rows($check_result) > 0) {
            $route_msg = "<div class='alert alert-danger'>This route with the selected bus type and time already exists.</div>";
        } else {
            $insert_query = "
                INSERT INTO bus_route (pickup_location, Destination_location, bus_type, price, departure_time, status) 
                VALUES ('$pickup', '$destination', '$bus_type', '$price', '$departure_time', 'active')
            ";
            if (mysqli_query($conn, $insert_query)) {
                $route_msg = "<div class='alert alert-success'>Route added successfully. Price: Rs. " . number_format($price) . "</div>";
            } else {
                $route_msg = "<div class='alert alert-danger'>Error: " . mysqli_error($conn) . "</div>";
            }
        }
    }
}

// Handle route deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_route'])) {
    $route_id = (int)$_POST['route_id'];
    if ($route_id > 0) {
        $delete_query = "DELETE FROM bus_route WHERE bus_id=$route_id";
        if (mysqli_query($conn, $delete_query)) {
            $route_msg = "<div class='alert alert-success'>Route deleted successfully.</div>";
        } else {
            $route_msg = "<div class='alert alert-danger'>Error: " . mysqli_error($conn) . "</div>";
        }
    }
}

// Handle status toggle - FIXED: Added redirect after update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $route_id = (int)$_POST['route_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);
    
    if ($route_id > 0 && in_array($new_status, ['active', 'inactive'])) {
        $update_query = "UPDATE bus_route SET status='$new_status' WHERE bus_id=$route_id";
        if (mysqli_query($conn, $update_query)) {
            // Set success message in session
            $_SESSION['route_msg'] = "<div class='alert alert-success'>Route status updated to $new_status.</div>";
            // Redirect to the same page to refresh the data
            header("Location: " . $_SERVER['PHP_SELF'] . (isset($_GET['status']) ? "?status=" . $_GET['status'] : ""));
            exit();
        } else {
            $route_msg = "<div class='alert alert-danger'>Error updating status: " . mysqli_error($conn) . "</div>";
        }
    }
}

// Handle clear status (set all routes to active) - FIXED: Added redirect after update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_status'])) {
    $update_query = "UPDATE bus_route SET status='active'";
    if (mysqli_query($conn, $update_query)) {
        // Set success message in session
        $_SESSION['route_msg'] = "<div class='alert alert-success'>All routes have been set to active status.</div>";
        // Redirect to the same page to refresh the data
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } else {
        $route_msg = "<div class='alert alert-danger'>Error updating status: " . mysqli_error($conn) . "</div>";
    }
}

// Get message from session if available
if (isset($_SESSION['route_msg'])) {
    $route_msg = $_SESSION['route_msg'];
    unset($_SESSION['route_msg']);
}

// Get search filter
 $status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';

// Build the query with filter
 $bus_routes_query = "
    SELECT bus_id, pickup_location, Destination_location, bus_type, price, departure_time, status 
    FROM bus_route 
    WHERE 1=1
";

if (!empty($status_filter) && in_array($status_filter, ['active', 'inactive'])) {
    $bus_routes_query .= " AND status='$status_filter'";
}

 $bus_routes_query .= " ORDER BY pickup_location, Destination_location, departure_time";
 $bus_routes_result = mysqli_query($conn, $bus_routes_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Admin Panel - Bus Management System</title>
    <style>
        /* ===========================
   Admin Panel Styles (admin.css)
   =========================== */

/* CSS Variables */
:root {
  --bg: #f5f7fa;
  --bg-elev: #ffffff;
  --text: #333333;
  --text-muted: #7f8c8d;
  --header: #2c3e50;
  --sidebar: #34495e;
  --primary: #3498db;
  --primary-dark: #2980b9;
  --danger: #e74c3c;
  --danger-dark: #c0392b;
  --success: #2ecc71;
  --warning: #f1c40f;
  --info: #9b59b6;
  --accent: #e67e22;
  --border: #ecf0f1;
  --shadow: 0 2px 10px rgba(0,0,0,0.05);
  --shadow-lg: 0 5px 15px rgba(0,0,0,0.10);
  --radius: 8px;
  --space-1: .5rem;
  --space-2: 1rem;
  --space-3: 1.5rem;
}

/* Base Reset */
* { box-sizing: border-box; }
html, body { height: 100%; }
body {
  margin: 0;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  background-color: var(--bg);
  color: var(--text);
  line-height: 1.6;
}

/* Layout */
.admin-container {
  display: grid;
  grid-template-areas:
    "header header"
    "sidebar main"
    "footer footer";
  grid-template-columns: 260px 1fr;
  grid-template-rows: 70px 1fr auto;
  min-height: 100vh;
}

/* Header */
.admin-header {
  grid-area: header;
  background-color: var(--header);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 var(--space-3);
  box-shadow: 0 2px 5px rgba(0,0,0,0.1);
  position: sticky;
  top: 0;
  z-index: 20;
}
.admin-header h1 {
  font-size: 1.5rem;
  font-weight: 600;
  margin: 0;
}
.admin-info {
  display: flex;
  align-items: center;
  gap: var(--space-2);
}
.admin-info span { font-weight: 500; }
.admin-info a {
  color: #fff;
  text-decoration: none;
  background-color: var(--danger);
  padding: .5rem 1rem;
  border-radius: 6px;
  transition: background-color .2s ease, transform .05s ease;
}
.admin-info a:hover { background-color: var(--danger-dark); }
.admin-info a:active { transform: translateY(1px); }

/* Sidebar */
.admin-sidebar {
  grid-area: sidebar;
  background-color: var(--sidebar);
  color: #ecf0f1;
  padding: 1.5rem 0;
  box-shadow: 2px 0 5px rgba(0,0,0,0.1);
  display: flex;
  flex-direction: column;
}
.admin-sidebar nav ul { list-style: none; margin: 0; padding: 0; }
.admin-sidebar nav ul li { margin-bottom: .25rem; }
.admin-sidebar nav ul li a {
  display: block;
  padding: .9rem 1.5rem;
  color: #ecf0f1;
  text-decoration: none;
  transition: background-color .2s ease, padding-left .2s ease;
}
.admin-sidebar nav ul li a:hover,
.admin-sidebar nav ul li a.active {
  background-color: #2c3e50;
  padding-left: 1.75rem;
}
.admin-sidebar nav ul li a i {
  margin-right: .8rem;
  width: 20px;
  text-align: center;
}

.admin-profile {
  margin-top: auto;
  padding: 1.5rem;
  border-top: 1px solid #2c3e50;
  display: flex;
  align-items: center;
  gap: 1rem;
}
.admin-profile img {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  object-fit: cover;
}
.admin-profile-info h3 {
  font-size: 1rem;
  margin: 0 0 .2rem;
  color: #fff;
}
.admin-profile-info p {
  font-size: .8rem;
  color: #bdc3c7;
  margin: 0;
}

/* Main */
.admin-main {
  grid-area: main;
  padding: var(--space-3);
  overflow: auto;
  -webkit-overflow-scrolling: touch;
}
.page-title {
  margin-bottom: 1.25rem;
  font-size: 1.8rem;
  color: var(--header);
}

/* Cards */
.dashboard-cards {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: var(--space-3);
  margin-bottom: var(--space-3);
}
.card {
  background: var(--bg-elev);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: var(--space-3);
  transition: transform .2s ease, box-shadow .2s ease;
}
.card:hover {
  transform: translateY(-4px);
  box-shadow: var(--shadow-lg);
}
.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: .8rem;
}
.card-title {
  font-size: 1rem;
  color: var(--text-muted);
  margin: 0;
}
.card-icon {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.1rem;
  color: #fff;
}
.card-value {
  font-size: 1.8rem;
  font-weight: 600;
  margin-bottom: .4rem;
}
.card-action {
  display: inline-block;
  padding: .45rem .9rem;
  background-color: var(--primary);
  color: #fff;
  border-radius: 6px;
  text-decoration: none;
  font-size: .9rem;
  transition: background-color .15s ease;
}
.card-action:hover { background-color: var(--primary-dark); }

/* Card color accents */
.card-users .card-icon { background-color: var(--primary); }
.card-admins .card-icon { background-color: var(--info); }
.card-buses .card-icon { background-color: var(--success); }
.card-revenue .card-icon { background-color: var(--warning); color: #333; }
.card-seats .card-icon { background-color: var(--accent); }

/* Forms */
.form-container {
  background: var(--bg-elev);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: var(--space-3);
  margin-bottom: var(--space-3);
}
.form-title {
  font-size: 1.2rem;
  margin-bottom: 1rem;
  color: var(--header);
  padding-bottom: .6rem;
  border-bottom: 1px solid var(--border);
}
.form-row {
  display: flex;
  gap: var(--space-3);
  margin-bottom: 1rem;
}
.form-group { flex: 1; min-width: 200px; }
.form-group label {
  display: block;
  margin-bottom: .5rem;
  font-weight: 600;
  color: var(--text);
}
.form-group input,
.form-group select {
  width: 100%;
  padding: .8rem .9rem;
  border: 1px solid #ddd;
  border-radius: 6px;
  font-size: 1rem;
  background: #fff;
  transition: border-color .15s ease, box-shadow .15s ease;
}
.form-group input:focus,
.form-group select:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(52, 152, 219, .2);
}

/* Buttons */
.btn {
  display: inline-block;
  padding: .8rem 1.2rem;
  border: none;
  border-radius: 6px;
  font-size: 1rem;
  cursor: pointer;
  transition: background-color .15s ease, transform .05s ease, box-shadow .15s ease;
}
.btn:active { transform: translateY(1px); }
.btn-primary { background-color: var(--primary); color: #fff; }
.btn-primary:hover { background-color: var(--primary-dark); }
.btn-primary:focus-visible {
  outline: 2px solid rgba(52, 152, 219, .6);
  outline-offset: 2px;
}
.btn-danger { background-color: var(--danger); color: #fff; }
.btn-danger:hover { background-color: var(--danger-dark); }
.btn-danger:focus-visible {
  outline: 2px solid rgba(231, 76, 60, .6);
  outline-offset: 2px;
}
.btn-success { background-color: var(--success); color: #fff; }
.btn-success:hover { background-color: #27ae60; }
.btn-warning { background-color: var(--warning); color: #333; }
.btn-warning:hover { background-color: #f39c12; }
.btn-secondary { background-color: #6c757d; color: #fff; }
.btn-secondary:hover { background-color: #5a6268; }

/* Tables */
.table-container {
  background: var(--bg-elev);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: var(--space-3);
  margin-bottom: var(--space-3);
  overflow-x: auto;
}
.table-title {
  font-size: 1.2rem;
  margin-bottom: 1rem;
  color: var(--header);
  padding-bottom: .6rem;
  border-bottom: 1px solid var(--border);
}
.data-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 650px;
}
.data-table th,
.data-table td {
  padding: .8rem .9rem;
  text-align: left;
  border-bottom: 1px solid var(--border);
  vertical-align: middle;
  white-space: nowrap;
}
.data-table th {
  background-color: #f8f9fa;
  font-weight: 700;
  color: var(--header);
}
.data-table tr:hover { background-color: #f8f9fa; }

/* Status Badge */
.status-badge {
  display: inline-block;
  padding: 0.35rem 0.65rem;
  border-radius: 4px;
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: capitalize;
}
.status-active {
  background-color: #d4edda;
  color: #155724;
}
.status-inactive {
  background-color: #f8d7da;
  color: #721c24;
}

/* Alerts */
.alert {
  padding: 1rem;
  border-radius: 6px;
  margin-bottom: 1rem;
  border: 1px solid transparent;
}
.alert-success {
  background-color: #d4edda;
  color: #155724;
  border-color: #c3e6cb;
}
.alert-danger {
  background-color: #f8d7da;
  color: #721c24;
  border-color: #f5c6cb;
}

/* Form validation styles */
.form-group input:invalid,
.form-group select:invalid {
  border-color: var(--danger);
}
.distance-limit {
  font-size: 0.85rem;
  color: var(--text-muted);
  margin-top: 0.25rem;
}

/* Search Form */
.search-form {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
  align-items: flex-end;
}
.search-form .form-group {
  flex: 0 0 auto;
  margin-bottom: 0;
}
.search-form .btn {
  margin-bottom: 0;
}

/* Footer */
.admin-footer {
  grid-area: footer;
  background-color: var(--header);
  color: #fff;
  text-align: center;
  padding: 1rem;
  font-size: .95rem;
}

/* Accessibility & Motion */
a, button, .btn, input, select {
  -webkit-tap-highlight-color: transparent;
}
@media (prefers-reduced-motion: reduce) {
  * { transition: none !important; animation: none !important; }
}

/* Responsive */
@media (max-width: 1024px) {
  .admin-container {
    grid-template-columns: 240px 1fr;
  }
}

@media (max-width: 768px) {
  .admin-container {
    grid-template-areas:
      "header"
      "main"
      "footer";
    grid-template-columns: 1fr;
    grid-template-rows: 70px 1fr auto;
  }
  .admin-sidebar { display: none; }
  .form-row { flex-direction: column; gap: .75rem; }
  .card-value { font-size: 1.6rem; }
}
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>
<body>
    <div class="admin-container">
        <!-- Header -->
        <header class="admin-header">
            <h1>Bus Management System</h1>
            <div class="admin-info">
                <span>Welcome, <?php echo htmlspecialchars($username); ?></span>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <nav>
                <ul>
                    <li><a href="admin.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="viewuser.php"><i class="fas fa-users"></i> Users</a></li>
                    <li><a href="viewadmin.php"><i class="fas fa-user-shield"></i> Admins</a></li>
                    <li><a href="viewbus.php"><i class="fas fa-bus"></i> Bus Routes</a></li>
                    <li><a href="revenue.php"><i class="fas fa-chart-line"></i> Revenue</a></li>
                    <li><a href="view_booked_seats.php"><i class="fas fa-chair"></i> Booked Seats</a></li>
                </ul>
            </nav>
            <div class="admin-profile">
                <img src="../photos/admin_user_pfp.jpg" alt="Admin Profile">
                <div class="admin-profile-info">
                    <h3><?php echo htmlspecialchars($username); ?></h3>
                    <p>Administrator</p>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <h2 class="page-title">Admin Dashboard</h2>

            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <div class="card card-users">
                    <div class="card-header">
                        <h3 class="card-title">Total Users</h3>
                        <div class="card-icon"><i class="fas fa-users"></i></div>
                    </div>
                    <div class="card-value">
                        <?php
                        $query = "SELECT COUNT(*) AS total_users FROM user WHERE usertype='user'";
                        $result = mysqli_query($conn, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo $row['total_users'] ?? 0;
                        ?>
                    </div>
                    <a href="viewuser.php" class="card-action">View Users</a>
                </div>

                <div class="card card-admins">
                    <div class="card-header">
                        <h3 class="card-title">Total Admins</h3>
                        <div class="card-icon"><i class="fas fa-user-shield"></i></div>
                    </div>
                    <div class="card-value">
                        <?php
                        $query = "SELECT COUNT(*) AS total_admins FROM user WHERE usertype='admin'";
                        $result = mysqli_query($conn, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo $row['total_admins'] ?? 0;
                        ?>
                    </div>
                    <a href="viewadmin.php" class="card-action">View Admins</a>
                </div>

                <div class="card card-buses">
                    <div class="card-header">
                        <h3 class="card-title">Total Buses</h3>
                        <div class="card-icon"><i class="fas fa-bus"></i></div>
                    </div>
                    <div class="card-value">
                        <?php
                        $query = "SELECT COUNT(*) AS total_buses FROM bus_route";
                        $result = mysqli_query($conn, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo $row['total_buses'] ?? 0;
                        ?>
                    </div>
                    <a href="viewbus.php" class="card-action">View Buses</a>
                </div>

                <div class="card card-revenue">
                    <div class="card-header">
                        <h3 class="card-title">Revenue</h3>
                        <div class="card-icon"><i class="fas fa-chart-line"></i></div>
                    </div>
                    <div class="card-value">
                        Rs. <?php
                        $query = "SELECT SUM(amount) AS sum FROM ticket";
                        $result = mysqli_query($conn, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo number_format($row['sum'] ?? 0);
                        ?>
                    </div>
                    <a href="revenue.php" class="card-action">View Revenue</a>
                </div>

                <div class="card card-seats">
                    <div class="card-header">
                        <h3 class="card-title">Total Seats Booked</h3>
                        <div class="card-icon"><i class="fas fa-chair"></i></div>
                    </div>
                    <div class="card-value">
                        <?php
                        $query = "SELECT COUNT(id) AS total_seats_booked FROM ticket";
                        $result = mysqli_query($conn, $query);
                        $row = mysqli_fetch_assoc($result);
                        echo $row['total_seats_booked'] ?? 0;
                        ?>
                    </div>
                    <a href="view_booked_seats.php" class="card-action">View Booked Seats</a>
                </div>
            </div>

            <!-- Add Bus Route Form (includes departure time) -->
            <div class="form-container">
                <h3 class="form-title">Add New Bus Route</h3>
                <?php if (!empty($route_msg)) echo $route_msg; ?>
                <form method="post">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pickup_location">Pickup Location</label>
                            <input type="text" id="pickup_location" name="pickup_location" placeholder="e.g., Kathmandu" required>
                        </div>
                        <div class="form-group">
                            <label for="destination_location">Destination Location</label>
                            <input type="text" id="destination_location" name="destination_location" placeholder="e.g., Pokhara" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="bus_type">Bus Type</label>
                            <select id="bus_type" name="bus_type" required>
                                <option value="">Select Bus Type</option>
                                <option value="AC">AC (Rs. 5/km)</option>
                                <option value="Deluxe">Deluxe (Rs. 4/km)</option>
                                <option value="VIP">VIP (Rs. 6/km)</option>
                                <option value="Sofa">Sofa (Rs. 7/km)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="distance">Distance (km)</label>
                            <input type="number" id="distance" name="distance" min="1" max="<?php echo MAX_DISTANCE; ?>" step="0.1" required>
                            <div class="distance-limit">Maximum distance: <?php echo MAX_DISTANCE; ?> km</div>
                        </div>
                        <div class="form-group">
                            <label for="departure_time">Departure Time</label>
                            <input type="time" id="departure_time" name="departure_time" required>
                        </div>
                    </div>
                    <button type="submit" name="add_route" class="btn btn-primary">Add Route</button>
                </form>
            </div>

            <!-- Bus Routes Table (includes departure time and status) -->
            <div class="table-container">
                <h3 class="table-title">Existing Bus Routes</h3>
                
                <!-- Search Form -->
                <form class="search-form" method="get">
                    <div class="form-group">
                        <label for="status_filter">Filter by Status</label>
                        <select id="status_filter" name="status">
                            <option value="">All Statuses</option>
                            <option value="active" <?php echo ($status_filter == 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($status_filter == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <a href="admin.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </form>
                
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Route</th>
                            <th>Bus Type</th>
                            <th>Price</th>
                            <th>Departure Time</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($bus_routes_result && mysqli_num_rows($bus_routes_result) > 0): ?>
                            <?php while ($route = mysqli_fetch_assoc($bus_routes_result)): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($route['pickup_location'] . ' to ' . $route['Destination_location']); ?></td>
                                    <td><?php echo htmlspecialchars($route['bus_type']); ?></td>
                                    <td><?php echo 'Rs. ' . number_format((float)$route['price']); ?></td>
                                    <td><?php echo date('h:i A', strtotime($route['departure_time'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $route['status']; ?>">
                                            <?php echo ucfirst($route['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($route['status'] == 'active'): ?>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="route_id" value="<?php echo (int)$route['bus_id']; ?>">
                                                <input type="hidden" name="new_status" value="inactive">
                                                <button type="submit" name="toggle_status" class="btn btn-warning">Deactivate</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="route_id" value="<?php echo (int)$route['bus_id']; ?>">
                                                <input type="hidden" name="new_status" value="active">
                                                <button type="submit" name="toggle_status" class="btn btn-success">Activate</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="route_id" value="<?php echo (int)$route['bus_id']; ?>">
                                            <button type="submit" name="delete_route" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this route?')">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6">No routes found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <!-- Clear Status Button -->
                <div style="margin-top: 20px; text-align: right;">
                    <form method="post" style="display:inline;">
                        <button type="submit" name="clear_status" class="btn btn-primary" onclick="return confirm('Are you sure you want to set all routes to active status?')">
                            <i class="fas fa-sync-alt"></i> Set All Routes to Active
                        </button>
                    </form>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="admin-footer">
            <p>&copy; 2024, All Rights Reserved, Designed by: <b>Smartyatri</b></p>
        </footer>
    </div>
</body>
</html>