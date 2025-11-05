<?php
include("connect.php");
session_start();
if (!isset($_SESSION["username"])) {
    header("location:login.php");
}

$username = $_SESSION["username"];
$bus_id = isset($_GET['bus_id']) ? $_GET['bus_id'] : '';
$message = '';
$messageType = '';

// Fetch current bus data
$bus_data = null;
if ($bus_id) {
    $query = "SELECT * FROM bus_route WHERE bus_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $bus_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $bus_data = mysqli_fetch_assoc($result);

    if (!$bus_data) {
        $message = "Bus not found!";
        $messageType = 'error';
    }
}

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_bus'])) {
    $bus_id = $_POST['bus_id'];
    $new_price = $_POST['price'];

    if (!empty($bus_id) && !empty($new_price)) {
        $update_query = "UPDATE bus_route SET price = ? WHERE bus_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ds", $new_price, $bus_id);
            if (mysqli_stmt_execute($stmt)) {
                $message = "Bus information updated successfully!";
                $messageType = 'success';

                // Refresh bus data
                $query = "SELECT * FROM bus_route WHERE bus_id = ?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "s", $bus_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $bus_data = mysqli_fetch_assoc($result);
            } else {
                $message = "Error updating bus information: " . mysqli_stmt_error($stmt);
                $messageType = 'error';
            }
        } else {
            $message = "Failed to prepare statement: " . mysqli_error($conn);
            $messageType = 'error';
        }
    } else {
        $message = "All fields are required.";
        $messageType = 'error';
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Bus Information</title>
</head>

<style>
@font-face{
    font-family: myfont;
    src: url(../THE\ BOLD\ FONT\ -\ FREE\ VERSION\ -\ 2023.ttf);
}

@font-face {
    font-family: font;
    src: url(../Condiment-Regular.ttf);
}

/* General Reset */
* {
    padding: 0px;
    margin: 0px;
    box-sizing: border-box;
}

/* Body */
body {
    background-image: url(background_image_for_admin.jpg);
    background-repeat: no-repeat;
    background-attachment: fixed;
    background-size: cover;
    font-family: "Titillium Web", Arial, Helvetica;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

/* Wrapper */
.wrapper {
    width: 100%;
    margin: 0 auto;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
}

/* Header */
.header {
    display: flex;
    vertical-align: middle;
    width: 100%;
    height: 60px;
}

.logo {
    padding-left: 10px;
    float: left;
}

.logo a {
    text-decoration: none;
    color: #ffffff;
    font-size: 50px;
    font-family: font;
}

/* Navbar */
.nav {
    background-color: rgba(19, 49, 48, 0.8);
    width: 100%;
    height: 44px;
}

.nav h1 {
    margin: 0;
    padding: 7px 20px;
    float: left;
    color: #fff;
    font-size: 20px;
}

.nav2 ul {
    margin: 0;
    padding: 0;
    list-style: none;
    float: right;
}

.nav2 ul li {
    display: inline;
}

.nav2 ul li a {
    margin-left: 20px;
    background-color: rgba(19, 49, 48, 0.8);
    border: none;
    color: #fff;
    text-decoration: none;
    padding: 9.8px 20px;
    float: left;
    font-weight: bold;
    border-radius: 10px;
}

.nav2 ul li a:hover {
    background-color: white;
    transition-duration: .5s;
    color: #195780;
}

/* Main Container */
.container {
    display: flex;
    flex-direction: column;
    padding: 30px;
    flex-grow: 1;
    align-items: center;
}

.container h1 {
    color: rgb(255, 255, 255);
    font-family: myfont;
    text-transform: uppercase;
    margin-bottom: 30px;
    font-size: 45px;
    text-align: center;
}

/* Update Form Container */
.update-container {
    background-color: rgba(255, 255, 255, 0.95);
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0px 8px 20px rgba(0, 0, 0, 0.2);
    width: 100%;
    max-width: 600px;
    margin: 20px auto;
}

.update-container h2 {
    color: #333;
    text-align: center;
    margin-bottom: 30px;
    font-size: 28px;
    font-family: myfont;
}

/* Current Bus Info Display */
.current-info {
    background-color: #f8f9fa;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
    border: 2px solid #e9ecef;
}

.current-info h3 {
    color: #495057;
    margin-bottom: 15px;
    text-align: center;
    font-size: 20px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding: 8px 0;
    border-bottom: 1px solid #dee2e6;
}

.info-label {
    font-weight: bold;
    color: #495057;
}

.info-value {
    color: #212529;
}

/* Form Styling */
.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    font-weight: bold;
    color: #333;
    margin-bottom: 8px;
    font-size: 16px;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 16px;
    transition: all 0.3s ease;
    background-color: #fff;
}

.form-control:focus {
    outline: none;
    border-color: #28a745;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

/* Button Styling */
.btn {
    padding: 12px 30px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 16px;
    font-weight: bold;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-block;
    text-align: center;
    margin: 5px;
}

.btn-success {
    background: linear-gradient(45deg, #28a745, #20c997);
    color: white;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
}

.btn-secondary {
    background: linear-gradient(45deg, #6c757d, #5a6268);
    color: white;
}

.btn-secondary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(108, 117, 125, 0.3);
}

.button-group {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 30px;
}

/* Alert Messages */
.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin: 20px 0;
    font-weight: 500;
    text-align: center;
}

.alert-success {
    background: linear-gradient(45deg, #d4edda, #c3e6cb);
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: linear-gradient(45deg, #f8d7da, #f1aeb5);
    color: #721c24;
    border: 1px solid #f1aeb5;
}

/* Footer */
.footer {
    margin-top: auto;
    width: 100%;
    padding-top: 20px;
    padding-bottom: 20px;
    background-color: rgba(19, 49, 48, 0.8);
}

.footer p {
    margin: 0;
    padding: 0;
    color: #fff;
    text-align: center;
    font-size: 20px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        padding: 15px;
    }
    
    .update-container {
        padding: 25px;
        margin: 10px;
    }
    
    .container h1 {
        font-size: 35px;
    }
    
    .button-group {
        flex-direction: column;
        align-items: center;
    }
    
    .btn {
        width: 200px;
    }
}
</style>

<body>
    <div class="wrapper">
        <!-- Header Section -->
        <div class="header">
            <div class="logo">
                <a href="homepage.html">BusSewa</a>
            </div>
        </div>

        <!-- Navigation Bar -->
        <div class="nav">
            <h1>Update Bus Information</h1>
            <div class="nav2">
                <ul>
                    <li><a class="l_button" href="admin.php">Admin Panel</a></li>
                    <li><a class="l_button" href="viewbus.php">View Buses</a></li>
                    <li><a class="l_button" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>

        <!-- Main Content -->
        <div class="container">
            <h1>Update Bus</h1>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($bus_data): ?>
                <div class="update-container">
                    <h2>🚌 Bus Information Update</h2>
                    
                    <!-- Current Bus Information Display -->
                    <div class="current-info">
                        <h3>Current Bus Information</h3>
                        <div class="info-row">
                            <span class="info-label">Bus ID:</span>
                            <span class="info-value"><?php echo htmlspecialchars($bus_data['bus_id']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Pickup Point:</span>
                            <span class="info-value"><?php echo htmlspecialchars($bus_data['pickup_location']); ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Destination:</span>
                            <span class="info-value"><?php echo htmlspecialchars($bus_data['destination_location']); ?></span>
                        </div>
                        <!-- <div class="info-row">
                            <span class="info-label">Current Date & Time:</span>
                            <span class="info-value"><?php echo date('F j, Y h:i A', strtotime($bus_data['date'])); ?></span>
                        </div> -->
                        <div class="info-row">
                            <span class="info-label">Current Price:</span>
                            <span class="info-value">Rs <?php echo number_format($bus_data['price'], 2); ?></span>
                        </div>
                    </div>

                    <!-- Update Form -->
                    <form method="POST" action="">
                        <input type="hidden" name="bus_id" value="<?php echo htmlspecialchars($bus_data['bus_id']); ?>">
                        
                        <!-- <div class="form-group">
                            <label for="date">📅 New Date & Time:</label>
                            <input type="datetime-local" 
                                   id="date" 
                                   name="date" 
                                   class="form-control" 
                                   value="<?php echo date('Y-m-d\TH:i', strtotime($bus_data['date'])); ?>" 
                                   required> -->
                        <!-- </div> -->

                        <div class="form-group">
                            <label for="price">💰 New Price (Rs):</label>
                            <input type="number" 
                                   id="price" 
                                   name="price" 
                                   class="form-control" 
                                   step="10" 
                                   min="0" 
                                   value="<?php echo $bus_data['price']; ?>" 
                                   required>
                        </div>

                        <div class="button-group">
                            <button type="submit" name="update_bus" class="btn btn-success">
                                ✅ Update Bus Information
                            </button>
                            <a href="viewbus.php" class="btn btn-secondary">
                                ← Back to Bus List
                            </a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="update-container">
                    <div class="alert alert-error">
                        No bus found with the provided ID. Please check and try again.
                    </div>
                    <div class="button-group">
                        <a href="viewbus.php" class="btn btn-secondary">
                            ← Back to Bus List
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Footer Section -->
        <div class="footer">
            <p>&copy; 2024, All Rights Reserved,<br>Designed by: <b>BusSewa</b></p>
        </div>
    </div>

    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const dateInput = document.getElementById('date');
            const priceInput = document.getElementById('price');
            
            const selectedDate = new Date(dateInput.value);
            const currentDate = new Date();
            
            if (selectedDate < currentDate) {
                alert('Please select a future date and time.');
                e.preventDefault();
                return false;
            }
            
            if (parseFloat(priceInput.value) <= 0) {
                alert('Please enter a valid price greater than 0.');
                e.preventDefault();
                return false;
            }
            
            return confirm('Are you sure you want to update this bus information?');
        });
    </script>
</body>

</html>