<?php
// Include the database connection
include 'db.php';

$login_error = '';
$success_message = '';

// Check for registration success message
if (isset($_GET['registration']) && $_GET['registration'] == 'success') {
    $success_message = 'Registration successful! Please log in.';
}

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    // Fetch user from database
    $sql = "SELECT user_id, password_hash, user_role, full_name FROM users WHERE email = ?";
    
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();

            // Verify the hashed password
            if (password_verify($password, $user['password_hash'])) {
                
                // Password is correct! Start the session
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_role'] = $user['user_role'];
                $_SESSION['full_name'] = $user['full_name'];

                // --- THIS IS THE CRITICAL CHANGE ---
                // Redirect based on user role
                if ($user['user_role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit; // Always exit after a header redirect
                // --- END OF CHANGE ---

            } else {
                $login_error = "Invalid email or password.";
            }
        } else {
            $login_error = "Invalid email or password.";
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SnapShot</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="login-container">
        <form class="login-form" method="POST" action="login.php">
            <h2>SnapShot Login</h2>
            
            <?php 
            // Display success or error messages
            if ($success_message) {
                echo "<p class='success-message'>$success_message</p>";
            }
            if ($login_error) {
                echo "<p class='error-message'>$login_error</p>";
            }
            ?>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Login</button>
            <p style="text-align: center; margin-top: 1rem;">
                Don't have an account? <a href="register.php">Register here</a>
            </p>
        </form>
    </div>
</body>
</html>