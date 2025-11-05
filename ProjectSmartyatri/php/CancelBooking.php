<?php
include("connect.php");
session_start();
if (!isset($_SESSION["username"])) {
    header("location:login.php");
    exit();
}
 $username = $_SESSION["username"];

// First, get user_id from users table using username
 $userQuery = "SELECT user_id FROM user WHERE username = ?";
 $stmt = mysqli_prepare($conn, $userQuery);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
 $result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) {
    $userData = mysqli_fetch_assoc($result);
    $user_id = $userData['user_id'];
} else {
    die("User not found");
}

// Check if required data is set
if (isset($_POST['seat'])) {
    $seat = $_POST['seat'];
    
    // Check if booking exists using user_id, seat, bus_id, and travel_date
    $checkQuery = "SELECT id, bus_id, travel_date, departure_time FROM ticket WHERE seat = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "si", $seat, $user_id);
    mysqli_stmt_execute($stmt);
    $checkResult = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($checkResult) > 0) {
        $ticketData = mysqli_fetch_assoc($checkResult);
        
        // If confirmation is not set, show confirmation form
        if (!isset($_POST['confirm'])) {
            // Show a confirmation form
            ?>
            <!DOCTYPE html>
            <html>
            <head>
                <link rel="stylesheet" href="../css/cancleticket.css">
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1>Confirm Ticket Cancellation</h1>
                    </div>
                    <div class="content">
                        <div class="confirmation-box">
                            <h2>Ticket Details</h2>
                            <p>You are about to cancel the following ticket:</p>
                            
                            <div class="ticket-info">
                                <ul>
                                    <li>
                                        <span><span class="icon seat-icon"></span> <strong>Seat:</strong></span>
                                        <span><?php echo htmlspecialchars($seat); ?></span>
                                    </li>
                                    <li>
                                        <span><span class="icon bus-icon"></span> <strong>Bus ID:</strong></span>
                                        <span><?php echo htmlspecialchars($ticketData['bus_id']); ?></span>
                                    </li>
                                    <li>
                                        <span><span class="icon date-icon"></span> <strong>Travel Date:</strong></span>
                                        <span><?php echo htmlspecialchars($ticketData['travel_date']); ?></span>
                                    </li>
                                    <?php if (!empty($ticketData['departure_time'])): ?>
                                    <li>
                                        <span><span class="icon time-icon"></span> <strong>Departure Time:</strong></span>
                                        <span><?php echo htmlspecialchars($ticketData['departure_time']); ?></span>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            
                            <div class="warning">
                                <div class="warning-title"><span class="warning-icon"></span>Important Notice</div>
                                <p>This action cannot be undone. No refund will be provided for this cancellation.</p>
                            </div>
                            
                            <div class="buttons">
                                <form method="post" action="" style="width: 100%;">
                                    <input type="hidden" name="seat" value="<?php echo htmlspecialchars($seat); ?>">
                                    <input type="hidden" name="bus_id" value="<?php echo htmlspecialchars($ticketData['bus_id']); ?>">
                                    <input type="hidden" name="travel_date" value="<?php echo htmlspecialchars($ticketData['travel_date']); ?>">
                                    <?php if (!empty($ticketData['departure_time'])): ?>
                                    <input type="hidden" name="departure_time" value="<?php echo htmlspecialchars($ticketData['departure_time']); ?>">
                                    <?php endif; ?>
                                    <input type="hidden" name="confirm" value="yes">
                                    <button type="submit" class="cancel-btn">Yes, Cancel Ticket</button>
                                </form>
                                <a href="user.php"><button class="back-btn">No, Go Back</button></a>
                            </div>
                        </div>
                    </div>
                </div>
            </body>
            </html>
            <?php
            exit();
        } else {
            // Process deletion with all identifying information
            $bus_id = $_POST['bus_id'];
            $travel_date = $_POST['travel_date'];
            $departure_time = isset($_POST['departure_time']) ? $_POST['departure_time'] : null;
            
            // Begin transaction for data integrity
            mysqli_begin_transaction($conn);
            
            try {
                // Build deletion query based on available parameters
                if ($departure_time !== null) {
                    // Include departure_time in the condition
                    $deleteQuery = "DELETE FROM ticket WHERE seat = ? AND user_id = ? AND bus_id = ? AND travel_date = ? AND departure_time = ?";
                    $stmt = mysqli_prepare($conn, $deleteQuery);
                    mysqli_stmt_bind_param($stmt, "sisss", $seat, $user_id, $bus_id, $travel_date, $departure_time);
                } else {
                    // Exclude departure_time from the condition
                    $deleteQuery = "DELETE FROM ticket WHERE seat = ? AND user_id = ? AND bus_id = ? AND travel_date = ?";
                    $stmt = mysqli_prepare($conn, $deleteQuery);
                    mysqli_stmt_bind_param($stmt, "siss", $seat, $user_id, $bus_id, $travel_date);
                }
                
                if (mysqli_stmt_execute($stmt)) {
                    $affected_rows = mysqli_stmt_affected_rows($stmt);
                    mysqli_commit($conn);
                    
                    if ($affected_rows > 0) {
                        header("Location: ViewBookedTickets.php?message=Booking cancelled successfully.");
                        exit();
                    } else {
                        throw new Exception("No ticket was deleted");
                    }
                } else {
                    throw new Exception(mysqli_error($conn));
                }
            } catch (Exception $e) {
                mysqli_rollback($conn);
                echo "Error cancelling booking: " . $e->getMessage();
            }
        }
    } else {
        echo "No booking found to cancel for seat: " . htmlspecialchars($seat);
    }
} else {
    echo "Invalid request: Seat not provided.";
}
?>