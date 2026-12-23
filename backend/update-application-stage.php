<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . "/../includes/logger.php";
require_once __DIR__ . "/../helpers/stage-history.php";
require_once __DIR__ . "/../helpers/stage-transition.php";
require_once __DIR__ . "/../helpers/notifications.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError('Method not allowed.', 405);
}

if (
    empty($_SESSION['employee']['id']) ||
    ($_SESSION['employee']['employee_type'] ?? '') !== AppConstants::ROLE_HR_ADMIN
) {
    apiError('Unauthorized access.', 403);
}

$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    apiError('Invalid request data.', 400);
}

$applicationId = filter_var(
    $data['application_id'] ?? null,
    FILTER_VALIDATE_INT
);

$newStage = trim($data['new_stage'] ?? '');
$remark = trim($data['remark'] ?? '');
$interviewDateTime = trim($data['interview_datetime'] ?? '');


$changedBy = (int) $_SESSION['employee']['id'];

if (!$applicationId || $newStage === '') {
    apiError('Application and stage are required.', 400);
}

if (!in_array($newStage, AppConstants::APPLICATION_STATUS, true)) {
    apiError('Invalid application stage.', 422);
}

if ($newStage === AppConstants::APPLICATION_STATUS['INTERVIEW']) {

    if ($interviewDateTime === '') {
        apiError('Interview date and time are required.', 422);
    }

    $dateTime = DateTime::createFromFormat('Y-m-d H:i:s', str_replace('T', ' ', $interviewDateTime) . ':00');

    if (!$dateTime || $dateTime->format('Y-m-d H:i:s') !==
        str_replace('T', ' ', $interviewDateTime) . ':00') {
        apiError('Invalid interview date and time.', 422);
    }

    $interviewDateTime = $dateTime->format('Y-m-d H:i:s');

} else {
    $interviewDateTime = null;
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT applications.current_stage, applications.interview_datetime, applications.applicant_id,jobs.title
        FROM applications 
        INNER JOIN jobs ON applications.job_id = jobs.id
        WHERE applications.id = :id AND jobs.deleted_at IS NULL
        FOR UPDATE
    ");

    $stmt->execute([':id' => $applicationId]);

    $application = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        $pdo->rollBack();
        apiError('Application not found.', 404);
    }

    $previousStage = $application['current_stage'];
    $previousInterviewDateTime = $application['interview_datetime'];


    if (!isValidStageTransition($previousStage, $newStage)) {
        $pdo->rollBack();    
        apiError("Invalid stage transition from {$previousStage} to {$newStage}.",422);
    }


    if ($interviewDateTime == null && $previousInterviewDateTime != null) {
        $interviewDateTime = $previousInterviewDateTime;
    }
    
    $updateStmt = $pdo->prepare("UPDATE applications
        SET current_stage = :current_stage,
            interview_datetime = :interview_datetime
        WHERE id = :id
    ");

    $updateStmt->execute([':current_stage' => $newStage, ':interview_datetime' => $interviewDateTime, ':id' => $applicationId]);

    $updatedStage = "";
    // if updated, store it in stage history as well
    if ($newStage === $previousStage) {
        $updatedStage = $newStage . " - updated";
    }


    if (!storeStageHistory($pdo,$applicationId,$updatedStage ? $updatedStage:$newStage,$remark,$changedBy)) {
        $pdo->rollBack();
        apiError('Failed to store stage history.', 500);
    }

    // send notification to applicant
    $candidateId = (int) $application['applicant_id'];
    
    if($newStage == AppConstants::APPLICATION_STATUS['INTERVIEW'] && !empty($updatedStage)){
            createNotification($pdo,$candidateId,$changedBy,$applicationId,AppConstants::NOTIFICATION_TYPES['1'],
            "Your interview schedule has been updated for the position of '{$application['title']}'.","Interview Schedule Updated");
    }else if($newStage == AppConstants::APPLICATION_STATUS['INTERVIEW']) {
            createNotification($pdo,$candidateId,$changedBy,$applicationId,AppConstants::NOTIFICATION_TYPES['1'],
            "You have been shortlisted for an interview for the position of '{$application['title']}'.","Interview Scheduled");
    }else if($newStage == AppConstants::APPLICATION_STATUS['OFFERED']) {
            createNotification($pdo,$candidateId,$changedBy,$applicationId,AppConstants::NOTIFICATION_TYPES['2'],
                "An offer has been made for the position of '{$application['title']}'. Check My Applications to review the offer."
                ,"Offer Made");
    }
    $pdo->commit();

    apiSuccess('Application stage updated successfully.', [
        'application_id' => $applicationId,
        'previous_stage' => $previousStage,
        'current_stage' => $newStage
    ]);

} catch (Throwable $exception) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    logError('Update application stage error: ' . $exception->getMessage());
    apiError('Unable to update application stage.', 500);
}
