<?php
include("connect.php");

if (isset($_POST['bus_id'])) {
    $bus_id = $_POST['bus_id'];
    
    // Start transaction for data integrity
    mysqli_begin_transaction($conn);
    
    try {
        // 1. Delete booked seats (ticket table)
        $stmt1 = $conn->prepare("DELETE FROM ticket WHERE bus_id = ?");
        $stmt1->bind_param("i", $bus_id);
        $stmt1->execute();
        
        // // 2. Delete bus schedules (bus_schedule table)
        // $stmt2 = $conn->prepare("DELETE FROM bus_schedule WHERE bus_route_id = ?");
        // $stmt2->bind_param("i", $bus_id);
        // $stmt2->execute();
        
        // 3. Delete the bus route (bus_route table)
        $stmt3 = $conn->prepare("DELETE FROM bus_route WHERE bus_id = ?");
        $stmt3->bind_param("i", $bus_id);
        $stmt3->execute();
        
        // Commit all changes if successful
        mysqli_commit($conn);
        header("Location: viewbus.php?message=Bus and related data deleted successfully");
        exit();
        
    } catch (Exception $e) {
        // Rollback if any error occurs
        mysqli_rollback($conn);
        die("Error: " . $e->getMessage());
    }
} else {
    echo "Invalid request.";
}
?>