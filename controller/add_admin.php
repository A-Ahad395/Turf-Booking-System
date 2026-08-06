<?php
session_start();
require_once '../config/db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../view/admin_settings.php");
    exit();
}

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (empty($name) || empty($email) || empty($password) || empty($confirmPassword)) {
    header("Location: ../view/admin_settings.php?error=" . urlencode("All fields are required."));
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../view/admin_settings.php?error=" . urlencode("Invalid email address."));
    exit();
}

if (strlen($password) < 6) {
    header("Location: ../view/admin_settings.php?error=" . urlencode("Password must be at least 6 characters."));
    exit();
}

if ($password !== $confirmPassword) {
    header("Location: ../view/admin_settings.php?error=" . urlencode("Passwords do not match."));
    exit();
}

$stmt = $conn->prepare("SELECT id FROM managers WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    header("Location: ../view/admin_settings.php?error=" . urlencode("Admin email already exists."));
    exit();
}

$stmt->close();

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "INSERT INTO managers (name, email, password)
     VALUES (?, ?, ?)"
);

$stmt->bind_param(
    "sss",
    $name,
    $email,
    $hashedPassword
);

if ($stmt->execute()) {
    $stmt->close();

    header(
        "Location: ../view/admin_settings.php?message=" .
        urlencode("New admin added successfully.")
    );
    exit();
}

$stmt->close();

header(
    "Location: ../view/admin_settings.php?error=" .
    urlencode("Failed to add admin.")
);
exit();
?>