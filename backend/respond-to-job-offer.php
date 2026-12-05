<?php
header("Content-Type: application/json; charset=UTF-8");


require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . "/../includes/logger.php";
require_once __DIR__ . "/../helpers/stage-history.php";


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError('Method not allowed.', 405);
}

if (empty($_SESSION['employee']['id']) || $_SESSION['employee']['employee_type'] !== AppConstants::ROLE_APPLICANT) {
    apiError('Unauthorised access.'.$_SESSION['employee']['employee_type'], 401);
}

$employeeId = (int) $_SESSION['employee']['id'];

$request = json_decode(file_get_contents('php://input'), true);

if (!is_array($request)) {
    apiError('Invalid request data.', 400);
}

$applicationId = filter_var($request['application_id'] ?? null, FILTER_VALIDATE_INT);

$newStage = $request['response'] ?? '';

if (!$applicationId || $applicationId <= 0) {
    apiError('Invalid application ID.', 422);
}

if (!in_array($newStage, AppConstants::OFFER_RESPONSE, true)) {
    apiError('Invalid offer response.', 422 );
}

$stageRemark = $newStage === AppConstants::OFFER_RESPONSE['ACCEPTED'] ? 'Applicant accepted the job offer.' : 'Applicant declined the job offer.';

try {

    $pdo->beginTransaction();

    $applicationStmt = $pdo->prepare("SELECT
            id,
            applicant_id,
            current_stage,
            offer_response
        FROM applications
        WHERE id = :application_id
          AND applicant_id = :applicant_id
        FOR UPDATE
    ");

    $applicationStmt->execute([':application_id' => $applicationId,':applicant_id' => $employeeId]);

    $application = $applicationStmt->fetch(PDO::FETCH_ASSOC);

    if (!$application) {
        $pdo->rollBack();
        apiError('Application not found.', 404);
    }

    if ($application['current_stage'] !== AppConstants::APPLICATION_STATUS['OFFERED'] || $application['offer_response'] !== null) {
        $pdo->rollBack();
        apiError('This application does not have a pending job offer.', 422);
    }

    $updateStmt = $pdo->prepare("UPDATE applications
        SET current_stage = :current_stage,
            offer_response = :offer_response
        WHERE id = :application_id
    ");

    $updateStmt->execute([':current_stage' => $newStage,':offer_response' => $newStage,':application_id' => $applicationId]);

    // Save application stage history
    if (!storeStageHistory($pdo, $applicationId, $newStage, $stageRemark, $employeeId)) {
        $pdo->rollBack();
        apiError('Failed to store stage history.', 500);
    }

    $pdo->commit();

    $message = $newStage === AppConstants::OFFER_RESPONSE['ACCEPTED']
        ? 'You have successfully accepted the job offer.'
        : 'You have successfully declined the job offer.';

    apiSuccess($message, ['application_id' => $applicationId, 'current_stage' => $newStage]);

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    logError('Respond to job offer error: ' . $e->getMessage());
    apiError('Unable to process your response. Please try again.', 500);
}
