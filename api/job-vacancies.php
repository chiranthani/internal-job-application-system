
<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . "/../includes/logger.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    apiError("Method not allowed.", 405);
}

try {

    $employeeId = $_SESSION['employee']['id'] ?? null;

    if (!$employeeId) {
        apiError("Please login to continue.", 401);
    }

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $sql = "SELECT
            j.id,
            j.title,
            j.description,
            j.employment_type,
            j.closing_date,
            d.name AS department,
            d.location,
            a.id AS application_id,
            a.current_stage AS application_status,
            a.applied_at
        FROM jobs j
        LEFT JOIN departments d
            ON d.id = j.department_id
        LEFT JOIN applications a
            ON a.job_id = j.id
            AND a.applicant_id = :employee_id
        WHERE j.status = :published_status
            AND (j.closing_date IS NULL OR j.closing_date >= CURDATE())
        ORDER BY j.id DESC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([':employee_id' => $employeeId, ':published_status' => AppConstants::JOB_STATUS_PUBLISHED]);

    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $departments = [];

    foreach ($jobs as $job) {

        if (!empty($job['department'])) {
            $departments[] = $job['department'];
        }

    }

    $departments = array_values(array_unique($departments));

    apiSuccess("Job vacancies retrieved successfully.", [
        "jobs" => $jobs,
        "departments" => $departments
    ]);

} catch (PDOException $e) {

    logError("Job vacancies database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Job vacancies error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);

}
