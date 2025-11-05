<?php
include('connect.php');
session_start();

// ✅ If user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    // Redirect to stored page if exists
    if (isset($_SESSION['redirect_after_login']) && !empty($_SESSION['redirect_after_login'])) {
        $redirect_url = $_SESSION['redirect_after_login'];
        unset($_SESSION['redirect_after_login']);
        header("Location: $redirect_url");
        exit();
    }

    // Otherwise, go to dashboard
    $redirect_page = ($_SESSION['usertype'] === 'admin') ? 'admin.php' : 'user.php';
    header("Location: " . $redirect_page);
    exit();
}

// ✅ Show any error message from session
$error_message = '';
if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}

$login_error = "";

// ✅ Handle logout (optional)
if (isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

// ✅ Handle login form submission
if (isset($_POST['login'])) {
    $phone = $_POST['phone_number'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($phone) || empty($password)) {
        $login_error = "Please enter both phone number and password.";
    } else {
        // Fetch user securely
        $stmt = $conn->prepare("SELECT * FROM user WHERE phone_number = ?");
        $stmt->bind_param("s", $phone);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();

            // ✅ Compare passwords (plaintext assumed — can upgrade to password_hash)
            if ($password === $row['password']) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['phone'] = $row['phone_number'];
                $_SESSION['fname'] = $row['fname'];
                $_SESSION['lname'] = $row['lname'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['usertype'] = $row['usertype'];
                $_SESSION['logged_in'] = true;

                // ✅ Check if redirected from another page like selectseat.php
                if (isset($_SESSION['redirect_after_login']) && !empty($_SESSION['redirect_after_login'])) {
                    $redirect_url = $_SESSION['redirect_after_login'];
                    unset($_SESSION['redirect_after_login']);
                    header("Location: $redirect_url");
                    exit();
                }

                // Default redirect
                $redirect_page = ($row['usertype'] === 'admin') ? 'admin.php' : 'user.php';
                header("Location: " . $redirect_page);
                exit();
            } else {
                $login_error = "Incorrect phone number or password.";
            }
        } else {
            $login_error = "Incorrect phone number or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login - SmartYatri</title>
  <link rel="stylesheet" href="../css/login.css"/>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f8f9fa;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      min-height: 100vh;
    }
    
    .site-header {
      background: linear-gradient(135deg, #0f3460, #0a2847);
      color: white;
      padding: 20px 0;
      text-align: center;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .site-header h1 {
      margin: 0;
      font-size: 2.5rem;
    }
    
    .login-container {
      background-color: white;
      max-width: 450px;
      margin: 40px auto;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      flex-grow: 1;
    }
    
    .login-form h2 {
      color: #0f3460;
      margin-bottom: 25px;
      text-align: center;
    }
    
    .login-form-group {
      margin-bottom: 20px;
    }
    
    .login-form-group label {
      display: block;
      margin-bottom: 8px;
      color: #333;
      font-weight: 600;
    }
    
    .login-form-group input {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 16px;
      transition: border-color 0.3s;
    }
    
    .login-form-group input:focus {
      border-color: #0f3460;
      outline: none;
      box-shadow: 0 0 0 3px rgba(15, 52, 96, 0.1);
    }
    
    .login-btn {
      background: linear-gradient(135deg, #f59e0b, #d97706);
      color: white;
      border: none;
      padding: 12px 20px;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
      font-weight: 600;
      width: 100%;
      transition: all 0.3s ease;
      margin-top: 10px;
    }
    
    .login-btn:hover {
      background: linear-gradient(135deg, #d97706, #b45309);
      transform: translateY(-2px);
      box-shadow: 0 5px 10px rgba(245, 158, 11, 0.3);
    }
    
    .login-links {
      margin-top: 20px;
      text-align: center;
      color: #666;
    }
    
    .login-links a {
      color: #0f3460;
      text-decoration: none;
      font-weight: 600;
    }
    
    .login-links a:hover {
      text-decoration: underline;
    }
    
    .error-message {
      background-color: #ffebee;
      color: #c62828;
      padding: 12px 15px;
      margin-bottom: 20px;
      border-radius: 5px;
      border-left: 4px solid #f44336;
      text-align: center;
    }
    
    .footer {
      background-color: #0f3460;
      color: white;
      text-align: center;
      padding: 20px 0;
      margin-top: auto;
    }
  </style>
</head>
<body>
  <header class="site-header">
    <h1>🚌 SmartYatri</h1>
  </header>
  
  <div class="login-container">
    <form method="POST">
      <h2>Login to SmartYatri</h2>
      
      <?php if (!empty($error_message)): ?>
        <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
      <?php endif; ?>
      
      <?php if (!empty($login_error)): ?>
        <div class="error-message"><?php echo htmlspecialchars($login_error); ?></div>
      <?php endif; ?>
      
      <div class="login-form-group">
        <label for="phone_number">Phone Number</label>
        <input type="tel" id="phone_number" name="phone_number" placeholder="e.g. 9801234567" pattern="[0-9]{10}" required>
      </div>
      
      <div class="login-form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter your password" required>
      </div>
      
      <button type="submit" class="login-btn" name="login">Log In</button>
      
      <div class="login-links">
        Don't have an account? <a href="register.php">Register here</a>
      </div>
      
      <div class="login-links">
        <a href="homepage.php">← Back to Homepage</a>
      </div>
    </form>
  </div>
  
  <footer class="footer">
    <p>&copy; 2024, All Rights Reserved, Designed by: <b>SmartYatri</b></p>
  </footer>
</body>
</html>
