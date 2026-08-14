<?php
// auth.php
session_start();
require_once 'db.php';

// Customer & Admin Registration
function registerUser($pdo, $name, $email, $password, $role = 'customer') {
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$name, $email, $hashedPassword, $role]);
}

// User Login (Validates Role)
function loginUser($pdo, $email, $password, $requiredRole = 'customer') {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
    $stmt->execute([$email, $requiredRole]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        return true;
    }
    return false;
}

// Authorization Guard
function requireRole($role) {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== $role) {
        header("Location: " . ($role === 'admin' ? 'admin_login.php' : 'login.php'));
        exit();
    }
}
?>