<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    apiError("Method not allowed.", 405);
}

$userId = $_SESSION["employee"]["id"] ?? null;
$roleType = (int) ($_SESSION["employee"]["employee_type"] ?? 0);

if ($roleType !== AppConstants::ROLE_HR_ADMIN) {
    apiError("Only HR coordinators can delete job vacancies.", 403);
}

try {

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $request = json_decode(file_get_contents("php://input"), true);

    if (!is_array($request)) {
        apiError("Invalid request data.", 400);
    }

    $id = filter_var($request["id"] ?? null, FILTER_VALIDATE_INT);
    
    // Validations
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute(["id" => $id]);
    $job = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        apiError("Not valid job found.", 404);
    }

    // if published, cannot delete
    if ($job["status"] === AppConstants::JOB_STATUS_PUBLISHED) {
        apiError("Published jobs cannot be deleted. Job already published.", 400);
    }
 
    $stmt = $pdo->prepare(
        "UPDATE jobs
            SET deleted_at = NOW(), deleted_by = :user_id
          WHERE id = :id AND deleted_at IS NULL"
    );
    $stmt->execute(["user_id" => $userId, "id" => $id]);

    apiSuccess("Job deleted successfully.", ["id" => $id]);

} catch (PDOException $e) {

    logError("Job delete database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Job delete error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}