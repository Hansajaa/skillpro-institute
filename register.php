<?php
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullName = trim($_POST['full_name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    // Validation gate
    if ($password !== $confirm) {
        header("Location: register.html?status=password_mismatch");
        exit;
    }

    if (strlen($password) < 8) {
        header("Location: register.html?status=weak_password");
        exit;
    }

    // Hash password (non-negotiable)
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert using prepared statement
    $stmt = $conn->prepare(
        "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, 'student')"
    );

    $stmt->bind_param("sss", $fullName, $email, $hashedPassword);

    if ($stmt->execute()) {
        header("Location: login.html");
        exit;
    } else {
        header("Location: register.html?status=Registration failed");
    }

    $stmt->close();
    $conn->close();
}
?>