<?php
// Include the database connection file
include("connect.php");

// Main code to handle user registration
if (isset($_POST['register'])) {
    // Retrieve form data
    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $phone_number = $_POST['phone_number']; // Fixed: consistent naming
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = $_POST['email'];
    $terms = isset($_POST['terms']) ? true : false;
    
    // Check if fullname consists of number
    if (preg_match('/\d/', $fullname)) {
        echo '<script>alert("Full name cannot contain numbers."); window.location.href="register.php";</script>';
        exit();
    }
    
    // Validate username format (alphanumeric only)
    if (!preg_match('/^[a-zA-Z0-9@#\-_$%^&+=!]{6,}$/', $username)) {
        echo '<script>alert("Username must be at least 6 characters long and can include special characters."); window.location.href="register.php";</script>';
        exit();
    }
    
    // Validate phone number (must start with 98 and be exactly 10 digits)
    if (!preg_match('/^98\d{8}$/', $phone_number)) {
        echo '<script>alert("Phone number must start with 98 and be exactly 10 digits."); window.location.href="register.php";</script>';
        exit();
    }
    
    // Validate password format (minimum 6 characters, allow special characters)
    if (!preg_match('/^[a-zA-Z0-9@#\-_$%^&+=!]{6,}$/', $password)) {
        echo '<script>alert("Password must be at least 6 characters long and can include special characters (@#-$%^&+=!)."); window.location.href="register.php";</script>';
        exit();
    }
    
    // Check if passwords match
    if ($password !== $confirm_password) {
        echo '<script>alert("Passwords do not match."); window.location.href="register.php";</script>';
        exit();
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo '<script>alert("Invalid Email"); window.location.href="register.php";</script>';
        exit();
    }
    
    // Check if a user with the same email already exists
    $checkQuery = "SELECT * FROM user WHERE email = '$email'";
    $checkResult = mysqli_query($conn, $checkQuery);
    
    if (mysqli_num_rows($checkResult) > 0) {
        // If email already exists, show an alert
        echo '<script>alert("Email already exists. Please choose another one."); window.location.href="register.php";</script>';
    } else {
        // Insert new user details into the user table without hashing the password
        // Fixed: Use backticks around column name with space
       $query = "INSERT INTO user (fullname, email, username, phone_number, password, usertype) 
        VALUES ('$fullname', '$email', '$username', '$phone_number', '$password', 'user')";

        
        // Check if the insertion is successful
        if (mysqli_query($conn, $query)) {
            echo '<script>alert("Registration successful!"); window.location.href="login.php";</script>';
        } else {
            echo '<script>alert("Signup unsuccessful. Please try again later.");</script>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup</title>
    <link rel="stylesheet" href="../css/register.css">
</head>
<body>
    <br><br>
    <form method="post" action="">
        <legend>Create an Account</legend>
        <input type="text" name="fullname" id="fullname" placeholder="Enter your full name" required>
        <input type="text" name="username" id="username" placeholder="Enter your username" required>
        <input type="email" name="email" id="email" placeholder="Enter your email" required>
        <!-- Fixed: consistent naming for phone field -->
        <input type="tel" name="phone_number" id="phone_number" placeholder="Enter your phone number" pattern="98[0-9]{8}" title="Phone number must start with 98 and be 10 digits" required>
        <!-- <div class="phone-hint">Phone number must start with 98 and be exactly 10 digits</div> -->
        <input type="password" name="password" id="password" placeholder="Enter your password" required>
        <div id="password-strength" class="password-strength"></div>
        <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm your password" required>
        <br>
        <button type="submit" value="register" name="register" class="button">Signup</button>
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </form>

    <script>
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('password-strength');
            
            if (password.length === 0) {
                strengthDiv.textContent = '';
                return;
            }
            
            let strength = 0;
            let feedback = [];
            
            // Check length
            if (password.length >= 8) {
                strength++;
            } else {
                feedback.push('at least 8 characters');
            }
            
            // Check for lowercase
            if (/[a-z]/.test(password)) {
                strength++;
            } else {
                feedback.push('lowercase letters');
            }
            
            // Check for uppercase
            if (/[A-Z]/.test(password)) {
                strength++;
            } else {
                feedback.push('uppercase letters');
            }
            
            // Check for numbers
            if (/\d/.test(password)) {
                strength++;
            } else {
                feedback.push('numbers');
            }
            
            // Check for special characters
            if (/[@#\-_$%^&+=!]/.test(password)) {
                strength++;
            } else {
                feedback.push('special characters');
            }
            
            // Display strength
            if (strength <= 2) {
                strengthDiv.className = 'password-strength weak';
                strengthDiv.textContent = 'Weak password';
            } else if (strength <= 3) {
                strengthDiv.className = 'password-strength medium';
                strengthDiv.textContent = 'Medium password';
            } else {
                strengthDiv.className = 'password-strength strong';
                strengthDiv.textContent = 'Strong password';
            }
        });
        
        // Phone number validation - Fixed: consistent naming
        document.getElementById('phone_number').addEventListener('input', function() {
            const phone_number = this.value;
            const phoneRegex = /^98\d{8}$/;
            
            if (phone_number.length > 0 && !phoneRegex.test(phone_number)) {
                this.setCustomValidity('Phone number must start with 98 and be exactly 10 digits');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Confirm password validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword !== password) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>