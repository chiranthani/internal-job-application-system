<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    apiError("Method not allowed.", 405);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $request = json_decode(file_get_contents("php://input"), true);

    if (!is_array($request)) {
        apiError("Invalid request data.", 400);
    }

    $email = trim($request["email"] ?? "");
    $password = $request["password"] ?? "";

    if ($email === "" || $password === "") {
        apiError("Email and password are required.", 422);
    }


    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        apiError("Please enter a valid email address.", 422);
    }


    $stmt = $pdo->prepare("
        SELECT
            id,
            email,
            password,
            first_name,
            employee_type,
            status
        FROM employees
        WHERE email = :email AND status = :status
        LIMIT 1
    ");

    $stmt->execute([
        "email" => $email,
        "status" => AppConstants::ACTIVE_STATUS
    ]);

    $employee = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$employee || $employee["status"] !== AppConstants::ACTIVE_STATUS) {
        apiError("Your account is not active. Please contact your administrator.", 401);
    }
    if (!$employee || !password_verify($password, $employee["password"])) {
        apiError("Invalid email or password.", 401);
    }

    $allowedTypes = [AppConstants::ROLE_HR_ADMIN, AppConstants::ROLE_APPLICANT];

    if (!in_array($employee["employee_type"], $allowedTypes, true)) {
        apiError("You are not authorised to access this system.", 403);
    }

    session_regenerate_id(true);

  
    $_SESSION["employee"] = [
        "id" => $employee["id"],
        "email" => $employee["email"],
        "employee_type" => $employee["employee_type"],
        "name" => $employee["first_name"]
    ];

  
    $redirectUrl = $employee["employee_type"] === AppConstants::ROLE_HR_ADMIN
        ? "pages/hr/dashboard.php"
        : "pages/applicant/dashboard.php";

   
    apiSuccess("Login successful.", ["employee" => $_SESSION["employee"],"redirect_url" => $redirectUrl]);

} catch (PDOException $e) {

    logError("Login database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {


    logError("Login error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}
