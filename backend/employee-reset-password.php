<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';
require_once __DIR__ . '/../helpers/employees.php';
require_once __DIR__ . "/../config/baseConfig.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['employee']) || $_SESSION['employee']['employee_type'] !== AppConstants::ROLE_HR_ADMIN) {
    apiError('You are not authorised to perform this action.');
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = (int)($data['id'] ?? 0);

if ($id <= 0) {
    apiError('Invalid employee ID.');
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, first_name, email
        FROM employees
        WHERE id = :id
          AND employee_type = :employee_type
        LIMIT 1
    ");

    $stmt->execute([':id' => $id, ':employee_type' => AppConstants::ROLE_APPLICANT]);

    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        apiError('Employee not found.');
        exit;
    }

    $temporaryPassword = generateTemporaryPassword();
    $passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);

    $updateStmt = $pdo->prepare("UPDATE employees
        SET password = :password
        WHERE id = :id
    ");

    $updateStmt->execute([':password' => $passwordHash, ':id' => $id]);

    $emailSent = sendEmployeeLoginEmail($employee['email'], $employee['first_name'], $temporaryPassword, true);

    if (!$emailSent) {
        logError('Password reset email failed for employee ID: ' . $id);
        apiError("The password was reset, but the email could not be sent. Please check the mail configuration");
    }

    apiSuccess('Password reset successfully. The temporary password was emailed.', []);
} catch (Throwable $e) {
    logError('Employee password reset error: ' . $e->getMessage());
    apiError('Unable to reset employee password.', 500);
}
