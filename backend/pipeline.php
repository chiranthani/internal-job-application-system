<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . "/../includes/logger.php";


if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    apiError("Method not allowed.", 405);
}

try {

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $jobId = $_GET['job'] ?? '';

    $jobQuery = $pdo->prepare("SELECT jobs.id, jobs.title, departments.name AS department_name FROM jobs 
    INNER JOIN departments ON jobs.department_id = departments.id 
    WHERE jobs.deleted_at IS NULL ORDER BY jobs.id DESC");

    $jobQuery->execute();

    $jobs = $jobQuery->fetchAll(PDO::FETCH_ASSOC);


    if (empty($jobs)) {
        apiSuccess("No jobs available.", ["jobs" => [],"applications" => [],"selected_job_id" => null]);
    }

    if (empty($jobId)) {
        $jobId = $jobs[0]['id'];
    }

    $applicationQuery = $pdo->prepare("SELECT
            a.id,
            a.applicant_id,
            e.first_name AS applicant_name,
            e.email,
            a.current_stage,
            a.applied_at
        FROM applications a
        INNER JOIN employees e ON e.id = a.applicant_id
        WHERE a.job_id = :job_id
        ORDER BY a.id DESC
    ");

    $applicationQuery->execute([':job_id' => $jobId]);

    $applications = $applicationQuery->fetchAll(PDO::FETCH_ASSOC);

   
    apiSuccess("Pipeline retrieved successfully.", [
        "jobs" => $jobs,
        "applications" => $applications,
        "selected_job_id" => $jobId
    ]);

} catch (PDOException $e) {

    logError("Pipeline database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Pipeline error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);

}
