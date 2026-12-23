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
    apiError('You are not authorised to perform this action.',403);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$id = (int)($data['id'] ?? 0);
$firstName = trim($data['first_name'] ?? '');
$lastName = trim($data['last_name'] ?? '');
$joinDate = trim($data['join_date'] ?? '');
$departmentId = (int)($data['department_id'] ?? 0);
$positionId = (int)($data['position_id'] ?? 0);

if (
    $id <= 0 ||
    $firstName === '' ||
    $lastName === '' ||
    $departmentId <= 0 ||
    $positionId <= 0
) {
    apiError('Please provide valid employee details.');
    exit;
}

try {

    $positionStmt = $pdo->prepare("SELECT id
        FROM positions
        WHERE id = :position_id
          AND department_id = :department_id
        LIMIT 1
    ");

    $positionStmt->execute([':position_id' => $positionId,':department_id' => $departmentId]);

    if (!$positionStmt->fetch()) {
        apiError('The selected position does not belong to the selected department.');
        exit;
    }

    $stmt = $pdo->prepare("UPDATE employees
        SET first_name = :first_name,
            last_name = :last_name,
            join_date = :join_date,
            department_id = :department_id,
            current_position = :position_id,
            updated_at = NOW()
        WHERE id = :id
          AND employee_type = :employee_type
    ");

    $stmt->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':join_date' => $joinDate !== '' ? $joinDate : null,
        ':department_id' => $departmentId,
        ':position_id' => $positionId,
        ':id' => $id,
        ':employee_type' => AppConstants::ROLE_APPLICANT
    ]);

    apiSuccess("Employee updated successfully",[]);

} catch (Throwable $e) {
    logError('Employee update error: ' . $e->getMessage());
    apiError('Unable to update employee.',500);
}