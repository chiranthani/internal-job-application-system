<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';
require_once __DIR__ . '/../helpers/employees.php';
require_once __DIR__ . "/../config/baseConfig.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (
    empty($_SESSION['employee']) ||
    $_SESSION['employee']['employee_type'] !== AppConstants::ROLE_HR_ADMIN
) {
    apiError('You are not authorised to perform this action.', 403);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiError('Invalid request method.', 405);
    exit;
}

if (
    empty($_FILES['csv_file']) ||
    $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK
) {
    apiError('Please select a valid CSV file.');
    exit;
}

$file = $_FILES['csv_file'];

if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
    apiError('Only CSV files are allowed.');
    exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
    apiError('The CSV file must be smaller than 5 MB.');
    exit;
}

$handle = fopen($file['tmp_name'], 'r');

if (!$handle) {
    apiError('Unable to read the CSV file.');
    exit;
}

$expectedHeaders = [
    'first_name',
    'last_name',
    'email',
    'phone_no',
    'join_date',
    'department',
    'current_position'
];

$headers = fgetcsv($handle);

$headers = array_map(
    fn($header) => strtolower(trim($header ?? '')),
    $headers ?: []
);

// Remove UTF-8 BOM from the first heading if present.
if (isset($headers[0])) {
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
}

if ($headers !== $expectedHeaders) {
    fclose($handle);
    apiError('Invalid CSV headings. Please use the provided CSV format.');
    exit;
}

$successCount = 0;
$failedRows = [];
$skippedRows = [];
$emailQueue = [];
$rowNumber = 1;

try {

    $pdo->beginTransaction();

    $departmentStmt = $pdo->prepare("SELECT id
        FROM departments
        WHERE name = :department
        LIMIT 1
    ");

    $positionStmt = $pdo->prepare("SELECT id
        FROM positions
        WHERE position_name = :position
        AND department_id = :department_id
        LIMIT 1
    ");

    $duplicateStmt = $pdo->prepare("SELECT id
        FROM employees
        WHERE email = :email
        LIMIT 1
    ");

    $insertStmt = $pdo->prepare("INSERT INTO employees (
            first_name,
            last_name,
            email,
            phone_no,
            password,
            join_date,
            department_id,
            current_position,
            employee_type,
            status
        ) VALUES (
            :first_name,
            :last_name,
            :email,
            :phone_no,
            :password,
            :join_date,
            :department_id,
            :position_id,
            :employee_type,
            1
        )
    ");

    while (($row = fgetcsv($handle)) !== false) {

        $rowNumber++;

        // Skip completely empty CSV rows.
        if (count($row) === 1 && trim($row[0]) === '') {
            continue;
        }

        if (count($row) !== count($expectedHeaders)) {
            $failedRows[] = [
                'row' => $rowNumber,
                'reason' => 'Incorrect number of columns.'
            ];
            continue;
        }

        $data = array_combine($expectedHeaders,array_map('trim', $row));

        // Check required fields.
        foreach ($data as $field => $value) {

            if ($value === '') {
                $skippedRows[] = [
                    'row' => $rowNumber,
                    'reason' => ucfirst(
                        str_replace('_', ' ', $field)
                    ) . ' is required.'
                ];

                continue 2;
            }
        }

        // Validate email.
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $failedRows[] = [
                'row' => $rowNumber,
                'reason' => 'Invalid email address.'
            ];
            continue;
        }

        // Validate one year of service.
        $dateCheck = hasCompletedOneYear($data['join_date']);
        if ($dateCheck == null) {
            $failedRows[] = [
                'row' => $rowNumber,
                'reason' => 'Employee has not completed one year of service or the join date is invalid.'
            ];
            continue;
        }

        // Check duplicate email.
        $duplicateStmt->execute([':email' => $data['email']]);

        if ($duplicateStmt->fetchColumn()) {
            $failedRows[] = [
                'row' => $rowNumber,
                'reason' => 'Employee email already exists.'
            ];
            continue;
        }

        // Find department.
        $departmentStmt->execute([':department' => $data['department']]);

        $departmentId = $departmentStmt->fetchColumn();

        if (!$departmentId) {
            $failedRows[] = [
                'row' => $rowNumber,
                'reason' => 'Department not found.'
            ];
            continue;
        }

        // Find position belonging to the selected department.
        $positionStmt->execute([':position' => $data['current_position'],':department_id' => $departmentId]);

        $positionId = $positionStmt->fetchColumn();

        if (!$positionId) {
            $failedRows[] = [
                'row' => $rowNumber,
                'reason' => 'Position not found in the selected department.'
            ];
            continue;
        }

        // Generate temporary password.
        $temporaryPassword = generateTemporaryPassword();

        $passwordHash = password_hash( $temporaryPassword,PASSWORD_DEFAULT);

        // Insert employee.
        $insertStmt->execute([
            ':first_name' => $data['first_name'],
            ':last_name' => $data['last_name'],
            ':email' => $data['email'],
            ':phone_no' => $data['phone_no'],
            ':password' => $passwordHash,
            ':join_date' => $dateCheck,
            ':department_id' => $departmentId,
            ':position_id' => $positionId,
            ':employee_type' => AppConstants::ROLE_APPLICANT
        ]);

        $successCount++;

        // Store email details for after the transaction.
        $emailQueue[] = [
            'email' => $data['email'],
            'name' => $data['first_name'],
            'password' => $temporaryPassword
        ];
    }

    fclose($handle);
    $handle = null;

    // Save all successfully imported employees.
    $pdo->commit();

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if (is_resource($handle)) {
        fclose($handle);
    }

    logError('Employee import error: ' . $e->getMessage());

    http_response_code(500);
    apiError('Unable to import employee records.');
    exit;
}

// Send emails after the database transaction has completed.
$emailSuccessCount = 0;
$emailFailedCount = 0;

foreach ($emailQueue as $emailData) {

    try {

        if (
            sendEmployeeLoginEmail(
                $emailData['email'],
                $emailData['name'],
                $emailData['password']
            )
        ) {
            $emailSuccessCount++;
        } else {
            $emailFailedCount++;
        }

    } catch (Throwable $e) {

        $emailFailedCount++;

        logError('Employee email error for ' .$emailData['email'] . ': ' . $e->getMessage());
    }
}

apiSuccess("Employee import completed", [
    'success_count' => $successCount,
    'skipped_count' => count($skippedRows),
    'failed_count' => count($failedRows),
    'email_success_count' => $emailSuccessCount,
    'email_failed_count' => $emailFailedCount,
    'skipped_rows' => $skippedRows,
    'failed_rows' => $failedRows
]);
