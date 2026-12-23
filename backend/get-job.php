<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    apiError("Method not allowed.", 405);
}

try {

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        apiError("Invalid job ID.", 400);
    }

    $employeeId = $_SESSION['employee']['id'] ?? null;

    $stmt = $pdo->prepare("SELECT
            jobs.*,
            departments.location,
            departments.name AS department_name,
            EXISTS (
                SELECT 1
                FROM applications
                WHERE applications.job_id = jobs.id
                AND applications.applicant_id = :employee_id
            ) AS has_applied
        FROM jobs
        INNER JOIN departments
            ON departments.id = jobs.department_id
        WHERE jobs.id = :id
    ");

    $stmt->execute(["employee_id" => $employeeId, "id" => $id]);

    $job = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        apiError("Job not found.", 404);
    }


    $job['has_applied'] = (bool) $job['has_applied'];

    apiSuccess("Job retrieved successfully.", ["job" => $job]);

} catch (PDOException $e) {

    logError("Job database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Job error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}
