<?php
include("connect.php");
session_start();
if (!isset($_SESSION["username"])) {
    header("location:login.php");
    exit();
}

// Check if the required data is set
if (isset($_POST['user_id'])) {
    $user_id = $_POST['user_id'];
    
    // Start transaction for data integrity
    mysqli_begin_transaction($conn);
    
    try {
        // Delete the user's booked seats using user_id (not username)
        $stmt1 = $conn->prepare("DELETE FROM ticket WHERE user_id = ?");
        $stmt1->bind_param("i", $user_id);
        $stmt1->execute();
        
        // Delete the user
        $stmt2 = $conn->prepare("DELETE FROM user WHERE user_id = ?");
        $stmt2->bind_param("i", $user_id);
        $stmt2->execute();
        
        // Commit transaction
        mysqli_commit($conn);
        header("Location: viewuser.php?message=User and their booked seats deleted successfully.");
        exit();
        
    } catch (Exception $e) {
        // Rollback on error
        mysqli_rollback($conn);
        die("Error: " . $e->getMessage());
    }
} else {
    echo "Invalid request.";
}
?>