<?php
include("connect.php");
session_start();
// Check if user is logged in
if (!isset($_SESSION["username"])) {
    header("location:login.php");
    exit();
}
$username = $_SESSION["username"];
$user_id = "";
$success_message = "";
$error_message = "";
// Get user details
$userQuery = "SELECT * FROM user WHERE username = ?";
$stmt = mysqli_prepare($conn, $userQuery);
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if ($result && mysqli_num_rows($result) > 0) {
    $userData = mysqli_fetch_assoc($result);
    $user_id = $userData['user_id'];
    $email = $userData['email'];
    $phone = $userData['phone_number'];
    $fullname = $userData['fullname'];
} else {
    die("User not found");
}
// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $fullname = $_POST['fullname'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone_number'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($fullname) || empty($email) || empty($phone)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } else {
        // Check if email is already taken by another user
        $emailCheckQuery = "SELECT user_id FROM user WHERE email = ? AND user_id != ?";
        $stmt = mysqli_prepare($conn, $emailCheckQuery);
        mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
        mysqli_stmt_execute($stmt);
        $emailCheckResult = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($emailCheckResult) > 0) {
            $error_message = "Email is already in use by another account.";
        } else {
            // Update user details
            $updateQuery = "UPDATE user SET fullname = ?, email = ?, phone_number = ? WHERE user_id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            mysqli_stmt_bind_param($stmt, "sssi", $fullname, $email, $phone, $user_id);
            
            if (mysqli_stmt_execute($stmt)) {
                // Check if password change is requested
                if (!empty($current_password) && !empty($new_password)) {
                    // Verify current password
                    $passwordQuery = "SELECT password FROM user WHERE user_id = ?";
                    $stmt = mysqli_prepare($conn, $passwordQuery);
                    mysqli_stmt_bind_param($stmt, "i", $user_id);
                    mysqli_stmt_execute($stmt);
                    $passwordResult = mysqli_stmt_get_result($stmt);
                    $passwordData = mysqli_fetch_assoc($passwordResult);
                    
                    if (password_verify($current_password, $passwordData['password'])) {
                        // Check if new passwords match
                        if ($new_password === $confirm_password) {
                            // Hash new password
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            
                            // Update password
                            $passwordUpdateQuery = "UPDATE user SET password = ? WHERE user_id = ?";
                            $stmt = mysqli_prepare($conn, $passwordUpdateQuery);
                            mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
                            
                            if (mysqli_stmt_execute($stmt)) {
                                $success_message = "Profile and password updated successfully!";
                            } else {
                                $error_message = "Error updating password: " . mysqli_error($conn);
                            }
                        } else {
                            $error_message = "New passwords do not match.";
                        }
                    } else {
                        $error_message = "Current password is incorrect.";
                    }
                } else {
                    $success_message = "Profile updated successfully!";
                }
                
                // Update session data
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                $_SESSION['phone'] = $phone;
            } else {
                $error_message = "Error updating profile: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link rel="stylesheet" href="../css/edit_profile.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 40px auto;
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            animation: fadeIn 0.5s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .header {
            background: linear-gradient(135deg, #4a6fdc 0%, #3a5fc9 100%);
            color: white;
            padding: 25px 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(45deg);
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 600;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .content {
            padding: 30px;
        }
        
        .profile-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input {
            width: 100%;
            padding: 15px;
            border: 1px solid #e1e5eb;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }
        
        .form-group input:focus {
            border-color: #4a6fdc;
            outline: none;
            background-color: #fff;
            box-shadow: 0 0 0 3px rgba(74, 111, 220, 0.2);
        }
        
        .form-group input:disabled {
            background-color: #e9ecef;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .password-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 25px;
            border-radius: 12px;
            margin-top: 20px;
            border-left: 4px solid #4a6fdc;
        }
        
        .password-section h3 {
            margin-bottom: 15px;
            color: #495057;
            font-size: 18px;
            display: flex;
            align-items: center;
        }
        
        .password-section h3 i {
            margin-right: 10px;
            color: #4a6fdc;
        }
        
        .password-section p {
            color: #6c757d;
            margin-bottom: 20px;
            font-style: italic;
        }
        
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.2);
            transition: left 0.3s ease;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #4a6fdc 0%, #3a5fc9 100%);
            color: white;
            box-shadow: 0 4px 10px rgba(74, 111, 220, 0.3);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(74, 111, 220, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
            text-decoration: none;
            box-shadow: 0 4px 10px rgba(108, 117, 125, 0.3);
        }
        
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(108, 117, 125, 0.4);
        }
        
        .button-group {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        .message {
            padding: 18px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        
        .message i {
            margin-right: 12px;
            font-size: 20px;
        }
        
        .success {
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }
        
        .error {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 35px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .profile-avatar {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4a6fdc 0%, #3a5fc9 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 25px;
            font-size: 36px;
            color: white;
            box-shadow: 0 5px 15px rgba(74, 111, 220, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .profile-avatar::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 70%);
            transform: rotate(45deg);
        }
        
        .profile-avatar span {
            position: relative;
            z-index: 1;
        }
        
        .profile-info h2 {
            margin-bottom: 5px;
            color: #495057;
            font-size: 24px;
        }
        
        .profile-info p {
            color: #6c757d;
            font-size: 16px;
        }
        
        .input-icon {
            position: absolute;
            right: 15px;
            top: 43px;
            color: #6c757d;
        }
        
        .form-group input:focus + .input-icon {
            color: #4a6fdc;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .button-group {
                flex-direction: column;
                gap: 15px;
            }
            
            .btn {
                width: 100%;
            }
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-avatar {
                margin-right: 0;
                margin-bottom: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-user-edit"></i> Edit Profile</h1>
        </div>
        <div class="content">
            <?php if (!empty($success_message)): ?>
                <div class="message success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error_message)): ?>
                <div class="message error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            
            <div class="profile-header">
                <div class="profile-avatar">
                    <span><?php echo strtoupper(substr($fullname, 0, 1)); ?></span>
                </div>
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($fullname); ?></h2>
                    <p>@<?php echo htmlspecialchars($username); ?></p>
                </div>
            </div>
            
            <form method="post" action="" class="profile-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="fullname">Full Name</label>
                        <input type="text" id="fullname" name="fullname" value="<?php echo htmlspecialchars($fullname); ?>" required>
                        <i class="fas fa-user input-icon"></i>
                    </div>
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" disabled>
                        <i class="fas fa-at input-icon"></i>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        <i class="fas fa-envelope input-icon"></i>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone_number" value="<?php echo htmlspecialchars($phone); ?>" required>
                        <i class="fas fa-phone input-icon"></i>
                    </div>
                </div>
                
                <div class="password-section">
                    <h3><i class="fas fa-lock"></i> Change Password</h3>
                    <p>Leave blank if you don't want to change your password</p>
                    
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password">
                        <i class="fas fa-key input-icon"></i>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password">
                            <i class="fas fa-lock input-icon"></i>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password">
                            <i class="fas fa-lock input-icon"></i>
                        </div>
                    </div>
                </div>
                
                <div class="button-group">
                    <a href="user.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>