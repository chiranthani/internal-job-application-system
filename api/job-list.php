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

    $stmt = $pdo->prepare("SELECT jobs.*,departments.name AS department_name, COUNT(applications.id) AS applicants_count 
    FROM jobs 
    INNER JOIN departments ON departments.id=jobs.department_id 
    LEFT JOIN applications ON applications.job_id=jobs.id
    WHERE jobs.deleted_at IS NULL
    GROUP BY jobs.id
    ORDER BY created_at DESC
    ");

    $stmt->execute();

    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    apiSuccess("Jobs retrieved successfully.", $jobs);

} catch (PDOException $e) {

    logError("Jobs database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Jobs error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}
