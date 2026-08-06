<?php
session_start();
require_once '../config/db_config.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // First check admin/manager account
    $stmt = $conn->prepare("SELECT id, name, email, password FROM managers WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $managerResult = $stmt->get_result();

    if ($managerResult->num_rows > 0) {
        $user = $managerResult->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = 'manager';
            $_SESSION['last_login'] = time();

            header("Location: ../view/manager_dashboard.php");
            exit();
        }

        $error = "Invalid email or password.";
    } else {
        // If not manager, check customer account
        $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $userResult = $stmt->get_result();

        if ($userResult->num_rows > 0) {
            $user = $userResult->fetch_assoc();

            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = 'customer';
                $_SESSION['last_login'] = time();

                header("Location: ../view/customer_dashboard.php");
                exit();
            }
        }

        $error = "Invalid email or password.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../assets/style.css">
    <title>Login</title>
    <script>
        function goBack() {
            window.history.back();
        }
    </script>
</head>
<body>
<div class="overlay">
    <div class="auth-card">
        <div style="text-align:left; margin-bottom:10px;">
            <a href="javascript:void(0)" onclick="goBack()" style="text-decoration:none; color:#555;">← Back</a>
        </div>

        <h2>Login</h2>

        <?php if ($error): ?>
            <p style="color:red;">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>

            <div class="input-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <button type="submit" class="btn">Login</button>
        </form>

        <div class="toggle-link">
            New user? <a href="register.php">Register here</a>
        </div>
    </div>
</div>
</body>
</html>