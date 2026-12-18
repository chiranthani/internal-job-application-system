<?php

header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/../includes/logger.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError('Method not allowed.', 405);
}

if (empty($_SESSION['employee']['id'])) {
    apiError('Please log in to change your password.', 401);
}

try {
    $request = json_decode(file_get_contents('php://input'), true);

    if (!is_array($request)) {
        apiError('Invalid request data.', 400);
    }

    $currentPassword = $request['current_password'] ?? null;
    $newPassword = $request['new_password'] ?? null;

    if (!is_string($currentPassword) || !is_string($newPassword)
        || $currentPassword === '' || $newPassword === '') {
        apiError('Current password and new password are required.', 422);
    }

    if (strlen($newPassword) < 8) {
        apiError('Your new password must be at least 8 characters long.', 422);
    }

    if ($currentPassword === $newPassword) {
        apiError('Your new password must be different from your current password.', 422);
    }

    $employeeId = (int) $_SESSION['employee']['id'];
    $selectStatement = $pdo->prepare('SELECT password FROM employees WHERE id = :id LIMIT 1');

    $selectStatement->execute([':id' => $employeeId]);
    $employee = $selectStatement->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        apiError('Unable to find your account.', 404);
    }

    if (!password_verify($currentPassword, $employee['password'])) {
        apiError('Your current password is incorrect.', 422);
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $updateStatement = $pdo->prepare('UPDATE employees SET password = :password, updated_at = NOW() WHERE id = :id');

    $updateStatement->execute([':password' => $passwordHash,':id' => $employeeId]);

    apiSuccess('Password changed successfully.');
    
} catch (Throwable $e) {
    logError('Change password error: ' . $e->getMessage());
    apiError('Unable to change your password. Please try again later.', 500);
}
