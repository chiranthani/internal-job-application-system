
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

    $request = json_decode(file_get_contents("php://input"), true);

    if (!is_array($request)) {
        apiError("Invalid request data.", 400);
    }

    $id = trim($request["id"] ?? "");
    
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = :id");

    $stmt->execute(["id" => $id]);

    $job = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        apiError("Job not found.", 404);
    }

    apiSuccess("Job retrieved successfully.", ["job" => $job]);

} catch (PDOException $e) {

    logError("Job database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Job error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}
