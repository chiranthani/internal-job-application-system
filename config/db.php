<?php
    require_once __DIR__ . '/../includes/logger.php';

    $host = "127.0.0.1";
    $port = 3307;
    $dbname = "company_job_application_system";
    $username = "root";
    $password = "";

    try {
        $pdo = new PDO(
            "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
            $username,
            $password
        );
    } catch (PDOException $e) {

        logError("Database Connection Failed: " . $e->getMessage());
        http_response_code(500);
        exit("Database connection failed.");
    }
?>