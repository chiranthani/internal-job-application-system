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

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $employeeId = $_SESSION['employee']['id'] ?? null;

    $statuses = AppConstants::APPLICATION_STATUS;

    $sql = "SELECT
            a.id,
            a.job_id,
            a.current_stage AS stage,
            a.applied_at,
            a.interview_datetime,
            a.offer_response,
            j.title AS job_title,
            j.employment_type
        FROM applications a
        INNER JOIN jobs j ON j.id = a.job_id
        WHERE a.applicant_id = :employee_id
        ORDER BY a.applied_at DESC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([':employee_id' => $employeeId]);
    $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);


    $stats = [
        'total' => count($applications),
        'pending_review' => 0,
        'interviews_scheduled' => 0,
        'offers_pending' => 0
    ];


    $historySql = "SELECT
            sh.application_id,
            sh.stage,
            sh.remark,
            sh.changed_at,
            CONCAT(e.first_name, ' ', e.last_name) AS changed_by
        FROM stage_history sh
        INNER JOIN employees e ON e.id = sh.changed_by
        INNER JOIN applications a ON a.id = sh.application_id
        WHERE a.applicant_id = :employee_id
        ORDER BY sh.changed_at ASC
    ";

    $historyStmt = $pdo->prepare($historySql);
    $historyStmt->execute([':employee_id' => $employeeId]);
    $historyRecords = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

    $historyByApplication = [];

    foreach ($historyRecords as $history) {

        $applicationId = $history['application_id'];

        $historyByApplication[$applicationId][] = [
            'stage_label' => [$history['stage']],
            'changed_at' => $history['changed_at'],
            'changed_by' => $history['changed_by'],
            'remark' => $history['remark']
        ];
    }


    // add history and calculate statistics
    foreach ($applications as &$application) {

        $stage = $application['stage'];
        $application['stage_label'] = [$application['stage']];
        $application['history'] = $historyByApplication[$application['id']] ?? [];

        if ($stage === $statuses['APPLIED'] || $stage === $statuses['IN_REVIEW']) {
            $stats['pending_review']++;
        }

        if ($stage === $statuses['INTERVIEW']) {
            $stats['interviews_scheduled']++;
        }

        if ($stage === $statuses['OFFERED']) {
            $stats['offers_pending']++;
        }
    }

    unset($application);

    apiSuccess("Applications loaded successfully.", ['stats' => $stats, 'applications' => $applications]);


} catch (PDOException $e) {

    logError("My applications database error: " . $e->getMessage());
    apiError("Unable to load your applications. Please try again later.", 500);

} catch (Throwable $e) {

    logError("My applications error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);

}