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
    
    $department_id = $_GET['department_id'] ?? '';
    if(!empty($department_id)){
        $stmt = $pdo->prepare("SELECT * FROM positions WHERE status = :status AND department_id= :department_id ORDER BY position_name ASC");

        $stmt->execute(["status" => AppConstants::ACTIVE_STATUS,"department_id"=>$department_id]);
    }else{
        $stmt = $pdo->prepare("SELECT * FROM positions WHERE status = :status ORDER BY position_name ASC");
        $stmt->execute(["status" => AppConstants::ACTIVE_STATUS]);
    }
    

    $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    apiSuccess("positions retrieved successfully.", ["positions" => $positions]);

} catch (PDOException $e) {

    logError("positions database error: " . $e->getMessage());
    apiError("Database error. Please try again later.", 500);

} catch (Throwable $e) {

    logError("Departments error: " . $e->getMessage());
    apiError("Something went wrong. Please try again later.", 500);
}
