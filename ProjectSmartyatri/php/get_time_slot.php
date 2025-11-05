<?php
include('connect.php');

$pickup = $_GET['pickup'] ?? '';
$destination = $_GET['destination'] ?? '';
$time_slots = [];

if ($pickup && $destination && $pickup !== $destination) {
    // Get route ID
    $route_query = "SELECT bus_id FROM bus_route WHERE pickup_location=? AND destination_location=?";
    $route_stmt = $conn->prepare($route_query);
    $route_stmt->bind_param("ss", $pickup, $destination);
    $route_stmt->execute();
    $route_result = $route_stmt->get_result();
    
    if ($route_result->num_rows > 0) {
        $route_row = $route_result->fetch_assoc();
        $route_id = $route_row['bus_id'];
        
        // Get time slots for this route
        $time_query = "SELECT departure_time FROM bus_schedule WHERE bus_route_id=? ORDER BY departure_time";
        $time_stmt = $conn->prepare($time_query);
        $time_stmt->bind_param("i", $route_id);
        $time_stmt->execute();
        $time_result = $time_stmt->get_result();
        
        while ($row = $time_result->fetch_assoc()) {
            $time_slots[] = $row['departure_time'];
        }
    }
}

echo json_encode($time_slots);
?>