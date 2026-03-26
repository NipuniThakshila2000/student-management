<?php
require_once 'auth/auth_check.php';
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: account_settings.php");
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if (!isset($conn) || !$conn) {
    die("Database connection failed.");
}

$user_id = (int) $_SESSION['user_id'];
$current_password = trim($_POST['current_password'] ?? '');
$new_password = trim($_POST['new_password'] ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');

if ($current_password === '' || $new_password === '' || $confirm_password === '') {
    $_SESSION['password_error'] = "All password fields are required.";
    header("Location: account_settings.php");
    exit;
}

if ($new_password !== $confirm_password) {
    $_SESSION['password_error'] = "New password and confirm password do not match.";
    header("Location: account_settings.php");
    exit;
}

if (strlen($new_password) < 8) {
    $_SESSION['password_error'] = "New password must be at least 8 characters long.";
    header("Location: account_settings.php");
    exit;
}

$stmt = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");

if (!$stmt) {
    die("Prepare failed (select): " . $conn->error);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    $_SESSION['password_error'] = "User account not found.";
    header("Location: account_settings.php");
    exit;
}

if (!password_verify($current_password, $user['password'])) {
    $_SESSION['password_error'] = "Current password is incorrect.";
    header("Location: account_settings.php");
    exit;
}

if (password_verify($new_password, $user['password'])) {
    $_SESSION['password_error'] = "New password must be different from the current password.";
    header("Location: account_settings.php");
    exit;
}

$new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");

if (!$stmt) {
    die("Prepare failed (update): " . $conn->error);
}

$stmt->bind_param("si", $new_password_hash, $user_id);

if ($stmt->execute()) {
    $_SESSION['password_success'] = "Password updated successfully.";
} else {
    $_SESSION['password_error'] = "Failed to update password. Please try again.";
}

$stmt->close();

header("Location: account_settings.php");
exit;