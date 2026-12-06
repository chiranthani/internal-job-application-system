<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['employee']) || $_SESSION['employee']['employee_type'] !== AppConstants::ROLE_HR_ADMIN) { 
    apiError('You are not authorised to perform this action.');
}

$data = json_decode(file_get_contents('php://input'), true);

$id = (int)($data['id'] ?? 0);
$status = $data['status'] ?? null;

if ($id <= 0 || !in_array($status, [AppConstants::ACTIVE_STATUS,AppConstants::INACTIVE_STATUS], true)) {
    apiError('Invalid employee details.');
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE employees
        SET status = :status
        WHERE id = :id
          AND employee_type = :employee_type
    ");

    $stmt->execute([':status' => $status,':id' => $id,':employee_type' => AppConstants::ROLE_APPLICANT]);

    if ($stmt->rowCount() === 0) {
        apiError('Employee was not found or the status is already set.');
        exit;
    }

    apiSuccess($status === 1 ? 'Employee activated successfully.': 'Employee deactivated successfully.',[]);

} catch (Throwable $e) {
    logError('Employee status update error: ' . $e->getMessage());
    apiError('Unable to update employee status.',500);
}