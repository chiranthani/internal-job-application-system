<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . "/../includes/logger.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    apiError('Method not allowed.', 405);
}

if (empty($_SESSION['employee']['id']) || ($_SESSION['employee']['employee_type'] ?? '') !== AppConstants::ROLE_HR_ADMIN) {
    apiError('Unauthorized access.', 403);
}

$applicationId = filter_input(INPUT_GET, 'application', FILTER_VALIDATE_INT);

if (!$applicationId) {
    apiError('Invalid application ID.', 400);
}

try {

    $stmt = $pdo->prepare("SELECT
            a.*,
            e.first_name,
            e.last_name,
            e.email,
            p.position_name AS current_position,
            j.title AS job_title,
            d.name AS department_name,
            a.job_id
        FROM applications a
        INNER JOIN employees e ON e.id = a.applicant_id
        INNER JOIN positions p ON p.id = e.current_position
        INNER JOIN jobs j ON j.id = a.job_id
        INNER JOIN departments d ON d.id = j.department_id
        WHERE a.id = :application_id
        LIMIT 1
    ");

    $stmt->execute([':application_id' => $applicationId]);

    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        apiError('Application not found.', 404);
    }

    $historyStmt = $pdo->prepare("SELECT
            sh.*,
            e.first_name,
            e.last_name
        FROM stage_history sh
        LEFT JOIN employees e ON e.id = sh.changed_by
        WHERE sh.application_id = :application_id
        ORDER BY sh.changed_at DESC, sh.id DESC
    ");

    $historyStmt->execute([':application_id' => $applicationId]);

    $history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

    apiSuccess("Application overview loaded successfully.", ['application' => $application, 'history' => $history]);
} catch (PDOException $exception) {

    logError("Application overview error: " . $exception->getMessage());
    apiError('Unable to load application details.', 500);
}
