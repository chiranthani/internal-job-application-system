
<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . "/../includes/logger.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const RECENT_JOBS_LIMIT = 5;
const OFFER_REPLY_DAYS  = 7;

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    header("Allow: GET");
    apiError("Method not allowed.", 405);
}

try {

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $publishedStatus = AppConstants::JOB_STATUS_PUBLISHED;
    $interviewStatus = AppConstants::APPLICATION_STATUS['INTERVIEW'];
    $offeredStatus   = AppConstants::APPLICATION_STATUS['OFFERED'];

    // Offer reply days
    $replyDays = (int) OFFER_REPLY_DAYS;


    $jobQuery = $pdo->prepare("SELECT
            COUNT(*) AS open_positions,

            COALESCE(
                SUM(
                    created_at >= NOW() - INTERVAL 7 DAY
                ), 0
            ) AS open_positions_this_week

        FROM jobs
        WHERE status = :status
        AND deleted_at IS NULL
    ");

    $jobQuery->execute([
        ':status' => $publishedStatus
    ]);

    $jobStats = $jobQuery->fetch(PDO::FETCH_ASSOC);



    $appQuery = $pdo->prepare("SELECT
            COUNT(*) AS total_applications,
            COALESCE(
                SUM(DATE(a.applied_at) = CURDATE()), 0
            ) AS applications_today,
            COALESCE(
                SUM(a.current_stage = :interview_status), 0
            ) AS interviews_scheduled,
            COALESCE(
                SUM(
                    a.current_stage = :interview_today_status
                    AND DATE(a.interview_datetime) = CURDATE()
                ), 0
            ) AS interviews_today,
            COALESCE(
                SUM(
                    a.current_stage = :offered_status
                    AND a.offer_response IS NULL
                ), 0
            ) AS offers_pending,
            COALESCE(
                SUM(
                    a.current_stage = :offered_past_due_status
                    AND a.offer_response IS NULL
                    AND a.updated_at < NOW() - INTERVAL {$replyDays} DAY
                ), 0
            ) AS offers_past_due
        FROM applications a
        INNER JOIN jobs j ON j.id = a.job_id
            AND j.deleted_at IS NULL
    ");

    $appQuery->execute([
        ':interview_status' => $interviewStatus,
        ':interview_today_status' => $interviewStatus,
        ':offered_status' => $offeredStatus,
        ':offered_past_due_status' => $offeredStatus
    ]);

    $appStats = $appQuery->fetch(PDO::FETCH_ASSOC);


    $recentQuery = $pdo->prepare("SELECT
            j.id,
            j.title,
            j.status,
            j.created_at,
            d.name AS department_name,
            (
                SELECT COUNT(*)
                FROM applications a
                WHERE a.job_id = j.id
            ) AS applicants_count

        FROM jobs j
        LEFT JOIN departments d ON d.id = j.department_id
        WHERE j.deleted_at IS NULL
        ORDER BY j.created_at DESC, j.id DESC
        LIMIT :limit
    ");

    $recentQuery->bindValue(':limit',RECENT_JOBS_LIMIT,PDO::PARAM_INT);

    $recentQuery->execute();
    $recentJobs = $recentQuery->fetchAll(PDO::FETCH_ASSOC);


    foreach ($recentJobs as &$job) {

        $job['id'] = (int) $job['id'];
        $job['applicants_count'] = (int) $job['applicants_count'];

    }

    unset($job);

    apiSuccess("Dashboard data retrieved successfully.", [
        "stats" => [
            "open_positions" => (int) $jobStats["open_positions"],
            "open_positions_this_week" =>
                (int) $jobStats["open_positions_this_week"],
            "total_applications" =>
                (int) $appStats["total_applications"],
            "applications_today" =>
                (int) $appStats["applications_today"],
            "interviews_scheduled" =>
                (int) $appStats["interviews_scheduled"],
            "interviews_today" =>
                (int) $appStats["interviews_today"],
            "offers_pending" =>
                (int) $appStats["offers_pending"],
            "offers_past_due" =>
                (int) $appStats["offers_past_due"]
        ],
        "recent_jobs" => $recentJobs

    ]);


} catch (PDOException $e) {

    logError("HR dashboard database error: " . $e->getMessage());
    apiError("Data fetch error. Please try again later.", 500);


} catch (Throwable $e) {

    logError("HR dashboard error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);

}
