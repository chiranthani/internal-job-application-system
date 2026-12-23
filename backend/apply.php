<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . "/../includes/logger.php";
require_once __DIR__ . "/../helpers/stage-history.php";
require_once __DIR__ . "/../helpers/notifications.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    apiError("Method not allowed.", 405);
}

$userId = $_SESSION["employee_id"] ?? $_SESSION["employee"]["id"] ?? null;

if (!$userId) {
    apiError("Your session has expired. Please log in again.", 401);
}

try {

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $maxFileSize = 5 * 1024 * 1024;
    $jobId = filter_var($_POST["job_id"] ?? null, FILTER_VALIDATE_INT);

    if (!$jobId || $jobId <= 0) {
        apiError("Invalid job selected.", 400);
    }

    $coverNote = trim($_POST["cover_note"] ?? "");

    if (strlen($coverNote) > 5000) {
        apiError("Cover note cannot exceed 5000 characters.", 400);
    }

    if (!isset($_FILES["resume"]) || $_FILES["resume"]["error"] !== UPLOAD_ERR_OK) {
        apiError("Please attach your resume.", 400);
    }

    $resume = $_FILES["resume"];
    

    if ($resume["size"] > $maxFileSize) {
        apiError("Resume must not exceed 5 MB.", 400);
    }

    $extension = strtolower(pathinfo($resume["name"], PATHINFO_EXTENSION));

    if ($extension !== "pdf") {
        apiError("Only PDF files are accepted.", 400);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($resume["tmp_name"]);

    if ($mimeType !== "application/pdf") {
        apiError("Invalid resume file. Please upload a valid PDF.", 400);
    }

    $jobStmt = $pdo->prepare("SELECT id, status, closing_date, posted_by,title
        FROM jobs
        WHERE id = :job_id AND deleted_at IS NULL AND status = :published_status
        LIMIT 1
    ");

    $jobStmt->execute([":job_id" => $jobId, ":published_status" => AppConstants::JOB_STATUS_PUBLISHED]);

    $job = $jobStmt->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        apiError("Job vacancy not found.", 404);
    }

    if (!empty($job["closing_date"]) && $job["closing_date"] < date("Y-m-d")) {
        apiError("The application closing date has passed.", 400);
    }


    $duplicateStmt = $pdo->prepare("SELECT id
        FROM applications
        WHERE job_id = :job_id
          AND applicant_id = :employee_id
        LIMIT 1
    ");

    $duplicateStmt->execute([":job_id" => $jobId,":employee_id" => $userId]);

    if ($duplicateStmt->fetch(PDO::FETCH_ASSOC)) {
        apiError("You have already applied for this job.", 409);
    }

    // resume upload directory
    $uploadDirectory = __DIR__ . "/../uploads/resumes/";

    if (!is_dir($uploadDirectory)) {
        if (!mkdir($uploadDirectory, 0755, true)) {
            throw new RuntimeException("Unable to create resume upload directory.");
        }
    }

    // unique filename.
    $fileName = bin2hex(random_bytes(16)) . ".pdf";
    $destination = $uploadDirectory . $fileName;

    // move the uploaded resume.
    if (!move_uploaded_file($resume["tmp_name"], $destination)) {
        throw new RuntimeException("Unable to save the uploaded resume.");
    }

    // Save the relative file path in the database.
    $resumePath = "uploads/resumes/" . $fileName;

    try {

        $pdo->beginTransaction();

        $insertStmt = $pdo->prepare("INSERT INTO applications (
                job_id,
                applicant_id,
                cover_note,
                cv_file,
                current_stage,
                applied_at
            ) VALUES (
                :job_id,
                :employee_id,
                :cover_note,
                :resume_path,
                :status,
                NOW()
            )
        ");

        $insertStmt->execute([
            ":job_id" => $jobId,
            ":employee_id" => $userId,
            ":cover_note" => $coverNote,
            ":resume_path" => $resumePath,
            ":status" => AppConstants::APPLICATION_STATUS["APPLIED"]
        ]);

        $applicationId = $pdo->lastInsertId();
        storeStageHistory($pdo, $applicationId, AppConstants::APPLICATION_STATUS["APPLIED"], null, $userId);

        // send notification
        $full_name = $_SESSION['employee']['name'];
        createNotification($pdo,$job['posted_by'],$userId,$applicationId,AppConstants::NOTIFICATION_TYPES['0'],
            "New application received for '{$job['title']}' from {$full_name}.","New Application");
        
        
        $pdo->commit();

        apiSuccess("Your application has been submitted successfully.", ["application_id" => $applicationId,"job_id" => $jobId]);

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (file_exists($destination)) {
            unlink($destination);
        }

        throw $e;
    }

} catch (PDOException $e) {

    logError("Job application database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Job application error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}
