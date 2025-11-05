<?php
include("connect.php");
session_start();

if (!isset($_SESSION["username"])) {
    header("location:login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>View Bus - Smartyatri</title>
    <link rel="stylesheet" href="../css/viewbus.css"/>
  
        
</head>

<body>
    <div class="wrapper">
        <div class="header">
            <div class="logo">
                <a href="homepage.php">Smartyatri</a>
            </div>
        </div>

        <div class="nav">
            <h1>View Bus</h1>
            <div class="nav2">
                <ul>
                    <li><a class="l_button" href="admin.php">Admin Panel</a></li>
                    <li><a class="l_button" href="logout.php">Logout</a></li>
                </ul>
            </div>
        </div>

        <div class="container">
            <h1>Buses</h1>
            <br>
            <div class="grid">
                <?php
                $query = "SELECT bus_id, pickup_location, destination_location, price, bus_type FROM bus_route;";
                $result = mysqli_query($conn, $query);

                if ($result && mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $busId = htmlspecialchars($row['bus_id']);
                        $pickup = htmlspecialchars($row['pickup_location']);
                        $destination = htmlspecialchars($row['destination_location']);
                        $busType = htmlspecialchars($row['bus_type']);
                        $price = htmlspecialchars($row['price']);
                        ?>
                        <div class="dis">
                            <div class="userimagecontainer">
                                <img src="../photos/buslogopfp.png" alt="Bus image for bus <?php echo $busId; ?>" />
                            </div>

                            <label>Bus Code: <?php echo $busId; ?></label>
                            <label>Pickup Location: <?php echo $pickup; ?></label>
                            <label>Destination: <?php echo $destination; ?></label>
                            <label>Bus Type: <?php echo $busType; ?></label>
                            <label>Price: Rs <?php echo $price; ?></label>

                            <div class="divide_button">
                                <form method="post" action="ViewBookedSeatsByAdmin.php">
                                    <input type="hidden" name="bus_id" value="<?php echo $busId; ?>">
                                    <button type="submit" class="view_button" aria-label="View bus <?php echo $busId; ?>">View Bus</button>
                                </form>

                                <form method="get" action="update_bus.php">
                                    <input type="hidden" name="bus_id" value="<?php echo $busId; ?>">
                                    <button type="submit" class="update_button" aria-label="Update bus <?php echo $busId; ?>">Update Bus</button>
                                </form>

                                <form method="post" action="deletebus.php" onsubmit="return confirm('Are you sure you want to delete this bus?');">
                                    <input type="hidden" name="bus_id" value="<?php echo $busId; ?>">
                                    <button type="submit" class="cancel_button" aria-label="Delete bus <?php echo $busId; ?>">Delete Bus</button>
                                </form>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo "<p style='font-size:25px; color:red; font-weight:bold; text-align:center; width:100%;'>No buses found</p>";
                }

                if (!$result) {
                    echo "<p style='color:red; text-align:center;'>Error fetching data: " . htmlspecialchars(mysqli_error($conn)) . "</p>";
                }
                ?>
            </div>
        </div>

        <div class="footer">
            <p>&copy; 2024, All Rights Reserved,<br>Designed by: <b>Smartyatri</b></p>
        </div>
    </div>
</body>

</html>
