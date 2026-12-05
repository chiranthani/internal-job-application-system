<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';
require_once __DIR__ . "/../helpers/notifications.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    apiError("Method not allowed.", 405);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION["employee"]) || ($_SESSION["employee"]["employee_type"] ?? "") !== AppConstants::ROLE_HR_ADMIN) {
    apiError("You do not have permission to perform this action.", 403);
}

try {

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $request = json_decode(file_get_contents("php://input"), true);

    if (!is_array($request)) {
        $pdo->rollBack();
        apiError("Invalid request data.", 400);
    }

    $id = $request["id"] ?? null;
    $title = trim($request["title"] ?? "");
    $description = trim($request["description"] ?? "");
    $employment_type = trim($request["employment_type"] ?? "");
    $closing_date = trim($request["closing_date"] ?? "");
    $no_of_vacancy = $request["no_of_vacancy"] ?? "";
    $status = trim($request["status"] ?? "");
    $department_id = $request["department_id"] ?? "";

    $posted_by = $_SESSION["employee"]["id"];

    // Validates
    if ($id !== null && $id !== "") {
        $id = filter_var($id, FILTER_VALIDATE_INT);

        if ($id === false || $id <= 0) {
            $pdo->rollBack();
            apiError("Invalid job ID.", 422);
        }
    } else {
        $id = null;
    }

    if (empty(trim($title)) || empty($department_id)) {
        $pdo->rollBack();
        apiError("Job title and department are required.", 422);
    }

    $allowedStatuses = [AppConstants::JOB_STATUS_DRAFT, AppConstants::JOB_STATUS_PUBLISHED];

    if (!in_array($status, $allowedStatuses, true)) {
        $pdo->rollBack();
        apiError("Invalid job status.", 422);
    }

    if ($employment_type !== "" && !in_array($employment_type, AppConstants::EMPLOYMENT_TYPES, true)) {
        $pdo->rollBack();
        apiError("Invalid employment type.", 422);
    }

    if ($no_of_vacancy !== "" && $no_of_vacancy !== null) {

        if (filter_var($no_of_vacancy, FILTER_VALIDATE_INT) === false || (int)$no_of_vacancy < 1) {
            $pdo->rollBack();
            apiError("Number of vacancies must be at least 1.", 422);
        }

        $no_of_vacancy = (int)$no_of_vacancy;

    } else {
        $no_of_vacancy = null;
    }

    if ($department_id !== "" && $department_id !== null) {

        $department_id = filter_var($department_id, FILTER_VALIDATE_INT);

        if ($department_id === false || $department_id <= 0) {
            $pdo->rollBack();
            apiError("Invalid department selected.", 422);
        }

        $departmentStmt = $pdo->prepare("SELECT id
            FROM departments
            WHERE id = :department_id
            LIMIT 1
        ");

        $departmentStmt->execute([
            "department_id" => $department_id
        ]);

        if (!$departmentStmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->rollBack();
            apiError("Selected department does not exist.", 422);
        }
    } else {
        $department_id = null;
    }


    if ($closing_date !== "") {
        $deadlineDate = DateTimeImmutable::createFromFormat("Y-m-d", $closing_date);

        if (!$deadlineDate || $deadlineDate->format("Y-m-d") !== $closing_date) {
            $pdo->rollBack();
            apiError("Invalid closing date.", 422);
        }

        if ($status === AppConstants::JOB_STATUS_PUBLISHED && $deadlineDate < new DateTimeImmutable("today")) {
            $pdo->rollBack();
            apiError("Closing date cannot be in the past.", 422);
        }

    } else {
        $closing_date = null;
    }


    if ($status === AppConstants::JOB_STATUS_PUBLISHED) {

        if (
            $title === "" ||
            $description === "" ||
            $employment_type === "" ||
            $closing_date === null ||
            $no_of_vacancy === null ||
            $department_id === null
        ) {
            $pdo->rollBack();
            apiError("Please complete all required fields before publishing.",422);
        }
    }

    $pdo->beginTransaction();

    // Update existing job
    if ($id !== null) {

        $checkStmt = $pdo->prepare("SELECT id,status FROM jobs WHERE id = :id LIMIT 1");

        $checkStmt->execute(["id" => $id]);
        $jobData = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$jobData) {
            $pdo->rollBack();
            apiError("Job vacancy not found.", 404);
        }

        // if job is published && application available, cannot be updated to draft
        $applicationsStmt = $pdo->prepare("SELECT COUNT(*) as application_count FROM applications WHERE job_id = :job_id");
        $applicationsStmt->execute(["job_id" => $id]);
        $applicationData = $applicationsStmt->fetch(PDO::FETCH_ASSOC);

        if ($jobData && $jobData['status'] === AppConstants::JOB_STATUS_PUBLISHED && $applicationData['application_count'] > 0 && $status === AppConstants::JOB_STATUS_DRAFT) {
            $pdo->rollBack();
            apiError("Published jobs with applications cannot be reverted to draft.", 400);
        }


        $stmt = $pdo->prepare("
            UPDATE jobs
            SET
                title = :title,
                description = :description,
                employment_type = :employment_type,
                closing_date = :closing_date,
                no_of_vacancy = :no_of_vacancy,
                status = :status,
                department_id = :department_id
            WHERE id = :id
        ");

        $stmt->execute([
            "title" => $title,
            "description" => $description,
            "employment_type" => $employment_type,
            "closing_date" => $closing_date,
            "no_of_vacancy" => $no_of_vacancy,
            "status" => $status,
            "department_id" => $department_id,
            "id" => $id
        ]);

        $jobId = $id;
        $message = $status === AppConstants::JOB_STATUS_PUBLISHED
                ? "Job vacancy updated and published successfully."
                : "Job draft updated successfully.";

    } else {

        // Insert new job
        $stmt = $pdo->prepare("
            INSERT INTO jobs (
                title,
                description,
                employment_type,
                closing_date,
                no_of_vacancy,
                status,
                department_id,
                posted_by,
                created_at
            ) VALUES (
                :title,
                :description,
                :employment_type,
                :closing_date,
                :no_of_vacancy,
                :status,
                :department_id,
                :posted_by,
                NOW()
            )
        ");

        $stmt->execute([
            "title" => $title,
            "description" => $description,
            "employment_type" => $employment_type,
            "closing_date" => $closing_date,
            "no_of_vacancy" => $no_of_vacancy,
            "status" => $status,
            "department_id" => $department_id,
            "posted_by" => $posted_by
        ]);

        $jobId = (int)$pdo->lastInsertId();

        $message = $status === AppConstants::JOB_STATUS_PUBLISHED
                ? "Job vacancy published successfully."
                : "Job draft saved successfully.";
    }
    
        // send notification
        if($status == AppConstants::JOB_STATUS_PUBLISHED){
            $msgTitle = $id == null ? "New Job Vacancy":"Updated Job Vacancy";
            $notificationMsg = $id == null ? "A new job vacancy '{$title}' has been posted" : "Updated the job vacancy '{$title}'";
            createJobPublishedNotifications($pdo, $posted_by, $title,$notificationMsg,$msgTitle);
         
        }

        $pdo->commit();

        apiSuccess($message,["job_id" => $jobId,"status" => $status],200);

} catch (PDOException $e) {
    $pdo->rollBack();
    logError("Save job database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    logError("Save job error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}
