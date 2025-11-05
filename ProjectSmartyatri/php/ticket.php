<?php
session_start();
include 'connect.php';

// Ensure the user is logged in using the same session variable as other pages
if (!isset($_SESSION['username'])) {
    header("location:login.php");
    exit();
}
$username = $_SESSION['username'];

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

// Ensure ticket_id is passed through the URL
if (isset($_POST['ticket_id'])) {
    $ticket_id = $_POST['ticket_id'];
    
    // Fixed SQL query with correct table names and columns
    $sql = "
    SELECT 
        ticket.id AS ticket_id, 
        bus_route.bus_id, 
        bus_route.pickup_location AS pickup, 
        bus_route.destination_location AS destination, 
        ticket.travel_date AS date,
        ticket.seat, 
        ticket.amount AS price,
        bus_route.bus_type
    FROM 
        ticket
    JOIN 
        bus_route
    ON 
        ticket.bus_id = bus_route.bus_id
    WHERE 
        ticket.user_id = ? AND ticket.id = ?";
    
    // Prepare the query
    if ($stmt = mysqli_prepare($conn, $sql)) {
        // Bind the parameters
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $ticket_id);  // Both parameters are integers
        // Execute the query
        mysqli_stmt_execute($stmt);
        // Get the result
        $result = mysqli_stmt_get_result($stmt);
        // Check if the query returns any rows
        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
        } else {
            $row = null; // No ticket found
        }
        // Close the prepared statement
        mysqli_stmt_close($stmt);
    } else {
        die("Query preparation failed: " . mysqli_error($conn));
    }
} else {
    die("No ticket ID provided.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bus Ticket</title>
    <link rel="stylesheet" href="../css/ticket.css">
   
</head>
<body>
    <?php if ($row) { ?>
    <div class="ticket-container" id="ticket">
        <div class="ticket-header">
            <h1>BusEase</h1>
            <p>Bus Ticket</p>
        </div>
        <div class="ticket-body">
            <div class="ticket-row">
                <span class="label">Ticket ID:</span>
                <span class="value"><?php echo $row['ticket_id']; ?></span>
            </div>
            <div class="ticket-row">
                <span class="label">Pickup:</span>
                <span class="value"><?php echo $row['pickup']; ?></span>
            </div>
            <div class="ticket-row">
                <span class="label">Destination:</span>
                <span class="value"><?php echo $row['destination']; ?></span>
            </div>
            <div class="ticket-row">
                <span class="label">Date:</span>
                <span class="value"><?php echo date('F j, Y', strtotime($row['date'])); ?></span>
            </div>
            <div class="ticket-row">
                <span class="label">Bus Type:</span>
                <span class="value"><?php echo $row['bus_type']; ?></span>
            </div>
            <div class="ticket-row">
                <span class="label">Username:</span>
                <span class="value"><?php echo $username; ?></span>
            </div>
            <div class="ticket-row">
                <span class="label">Seat:</span>
                <span class="value"><?php echo $row['seat']; ?></span>
            </div>
            <div class="ticket-row">
                <span class="label">Price:</span>
                <span class="value">Rs <?php echo number_format($row['price'], 2); ?></span>
            </div>
        </div>
        <div class="ticket-footer">
            <p>Thank you for traveling with <span class="busease">Smartyaatri</span></p>
        </div>
        <div class="btn-container">
            <!-- Go Back Button -->
            <button class="btn" onclick="location.href='ViewBookedTickets.php'">Go Back</button>
            <!-- Download Ticket Button -->
            <button id="download-btn" class="btn" onclick="downloadPDF()">Download as PDF</button>
        </div>
    </div>
    <?php } else { ?>
        <div style="text-align: center; margin-top: 50px;">
            <h2>No ticket found</h2>
            <p>The ticket you requested could not be found.</p>
            <button class="btn" onclick="location.href='ViewBookedTickets.php'">Go Back to Tickets</button>
        </div>
    <?php } ?>
    
    <!-- html2pdf.js library -->
    <script src="../html2pdf.bundle.min.js"></script>
    <script>
        function downloadPDF() {
            // Hide the buttons temporarily before generating the PDF
            const buttons = document.querySelectorAll('.btn-container button');
            buttons.forEach(button => button.classList.add('hide-for-pdf'));
            const ticket = document.getElementById('ticket');
            const options = {
                margin: 10,
                filename: 'bus_ticket.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            html2pdf().set(options).from(ticket).save().then(() => {
                // Show buttons again after the PDF is saved
                buttons.forEach(button => button.classList.remove('hide-for-pdf'));
            });
        }
    </script>
</body>
</html>