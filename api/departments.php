
<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';


if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    apiError("Method not allowed.", 405);
}

try {

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }
    
    $stmt = $pdo->prepare("SELECT id,name FROM departments WHERE status = :status ORDER BY name ASC");

    $stmt->execute(["status" => AppConstants::ACTIVE_STATUS]);

    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    apiSuccess("Departments retrieved successfully.", ["departments" => $departments]);

} catch (PDOException $e) {

    logError("Departments database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Departments error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}
