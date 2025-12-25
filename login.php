<?php
session_start();
require "db.php";

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$selectedRole = $_POST['role'] ?? '';

if (!$email || !$password || !$selectedRole) {
    header("Location: login.html?status=missing");
    exit;
}

$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: login.html?status=invalid");
    exit;
}

$user = $result->fetch_assoc();

if (!password_verify($password, $user['password'])) {
    header("Location: login.html?status=invalid");
    exit;
}

if ($user['role'] !== $selectedRole) {
    header("Location: login.html?status=role_mismatch");
    exit;
}

/* ===============================
   SESSION SETUP (NO PASSWORD)
   =============================== */
$_SESSION['logged_in'] = true;
$_SESSION['user_id']   = $user['user_id'];
$_SESSION['full_name']   = $user['full_name'];
$_SESSION['email']     = $user['email'];
$_SESSION['role']      = $user['role'];
$_SESSION['login_at']  = time();

/* ===============================
   ROLE-BASED SUCCESS RESPONSE
   =============================== */
switch ($user['role']) {
    case 'student':
        header("Location: login.html?status=success_student");
        break;

    case 'admin':
        header("Location: login.html?status=success_admin");
        break;

    case 'instructor':
        header("Location: login.html?status=success_instructor");
        break;
}

exit;
