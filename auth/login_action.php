<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid request method."
    ]);
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    echo json_encode([
        "status" => "error",
        "message" => "Email and password are required."
    ]);
    exit;
}

$stmt = $conn->prepare("SELECT id,full_name, index_no, email, password, role, status FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid email or password."
    ]);
    exit;
}

$user = $result->fetch_assoc();

if (($user['status'] ?? 'active') !== 'active') {
    echo json_encode([
        "status" => "error",
        "message" => "Your account is inactive."
    ]);
    exit;
}

if (!password_verify($password, $user['password'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Invalid email or password."
    ]);
    exit;
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['index_no'] = $user['index_no'] ?? '';

$redirect_url = 'index.php';

if ($user['role'] === 'student') {
    $redirect_url = 'student_dashboard.php';
}

echo json_encode([
    "status" => "success",
    "message" => "Login successful.",
    "redirect_url" => $redirect_url
]);

$stmt->close();
$conn->close();
?>