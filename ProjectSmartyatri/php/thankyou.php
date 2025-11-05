<?php
session_start();
include("connect.php");

// Check if we have a temporary booking in session
if (!isset($_SESSION['temp_booking'])) {
    die("Invalid request. No booking found.");
}

// Get booking details from session
$booking = $_SESSION['temp_booking'];
$bus_id = $booking['bus_id'];
$user_id = $booking['user_id'];
$selectedSeats = $booking['selectedSeats'];
$travel_date = $booking['travel_date'];
$price = $booking['price'];

// Verify payment with Khalti
if (isset($_GET['pidx'])) {
    $pidx = $_GET['pidx'];
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://a.khalti.com/api/v2/epayment/lookup/',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode(['pidx' => $pidx]),
        CURLOPT_HTTPHEADER => [
            'Authorization: Key test_secret_key_dc74b1a2a6fd46f39abcb0c6b3c741b1',
            'Content-Type: application/json',
        ],
    ));

    $response = curl_exec($curl);
    $err = curl_error($curl);
    curl_close($curl);

    if ($err) {
        die("Payment verification error: " . $err);
    }

    $res = json_decode($response, true);

    // Check if payment is successful
    if (isset($res['status']) && $res['status'] === 'Completed') {
        // Payment successful, insert the tickets
        $insertSuccess = true;
        foreach ($selectedSeats as $seat) {
            $stmt = $conn->prepare("INSERT INTO ticket (bus_id, user_id, seat, amount, travel_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iisds", $bus_id, $user_id, $seat, $price, $travel_date);
            if (!$stmt->execute()) {
                $insertSuccess = false;
                $error = $stmt->error;
                break;
            }
        }

        if ($insertSuccess) {
            // Clear the temporary booking
            unset($_SESSION['temp_booking']);
            // Show success message
            echo "<!DOCTYPE html>
            <html lang='en'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
                <title>Payment Successful</title>
                <link rel='stylesheet' href='../css/selectseat.css'>
                <style>
                    .wrapper {
                        max-width: 800px;
                        margin: 0 auto;
                        padding: 20px;
                        font-family: 'Segoe UI', sans-serif;
                        text-align: center;
                    }
                    .success-message {
                        background-color: #dff0d8;
                        color: #3c763d;
                        padding: 15px;
                        border-radius: 5px;
                        margin: 20px 0;
                    }
                    .btn {
                        background-color: #1a73e8;
                        color: white;
                        padding: 10px 15px;
                        border: none;
                        border-radius: 4px;
                        cursor: pointer;
                        font-size: 16px;
                        font-weight: 600;
                        text-decoration: none;
                        display: inline-block;
                        margin-top: 20px;
                    }
                    .btn:hover {
                        background-color: #0f5dc5;
                    }
                </style>
            </head>
            <body>
            <div class='wrapper'>
                <h1>Payment Successful!</h1>
                <div class='success-message'>
                    <p>Your tickets have been booked successfully.</p>
                    <p>Bus ID: $bus_id</p>
                    <p>Travel Date: $travel_date</p>
                    <p>Seats: " . implode(", ", $selectedSeats) . "</p>
                    <p>Total Amount: NPR " . ($price * count($selectedSeats)) . "</p>
                </div>
                <a href='index.php' class='btn'>Back to Home</a>
            </div>
            </body>
            </html>";
            exit();
        } else {
            $errorMessage = "Error booking tickets: " . $error;
        }
    } else {
        $errorMessage = "Payment verification failed. Status: " . ($res['status'] ?? 'Unknown');
    }
} else {
    $errorMessage = "Payment verification failed. No payment ID received.";
}

// If we reach here, payment verification failed
echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Payment Failed</title>
    <link rel='stylesheet' href='../css/selectseat.css'>
    <style>
        .wrapper {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            font-family: 'Segoe UI', sans-serif;
            text-align: center;
        }
        .error-message {
            background-color: #f2dede;
            color: #a94442;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .btn {
            background-color: #1a73e8;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
        .btn:hover {
            background-color: #0f5dc5;
        }
    </style>
</head>
<body>
<div class='wrapper'>
    <h1>Payment Failed</h1>
    <div class='error-message'>
        <p>$errorMessage</p>
        <p>Please try again or contact support.</p>
    </div>
    <a href='selectseat.php?id=$bus_id' class='btn'>Try Again</a>
</div>
</body>
</html>";
?>