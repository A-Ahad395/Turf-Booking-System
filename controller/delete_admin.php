<?php
session_start();
require_once '../config/db_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: ../view/admin_settings.php?error=" . urlencode("Invalid admin."));
    exit();
}

$adminId = (int) $_GET['id'];

// Prevent current logged-in admin from deleting own account
if ($adminId === (int) $_SESSION['user_id']) {
    header("Location: ../view/admin_settings.php?error=" . urlencode("You cannot delete your own account."));
    exit();
}

// Prevent deleting the last remaining admin
$countResult = $conn->query("SELECT COUNT(*) AS total FROM managers");
$totalAdmins = $countResult->fetch_assoc()['total'];

if ($totalAdmins <= 1) {
    header("Location: ../view/admin_settings.php?error=" . urlencode("At least one admin account must remain."));
    exit();
}

$stmt = $conn->prepare("DELETE FROM managers WHERE id = ?");
$stmt->bind_param("i", $adminId);

if ($stmt->execute()) {
    header("Location: ../view/admin_settings.php?message=" . urlencode("Admin deleted successfully."));
    exit();
}

header("Location: ../view/admin_settings.php?error=" . urlencode("Failed to delete admin."));
exit();
?>