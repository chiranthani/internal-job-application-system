<?php

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("This script can only be run from the command line.\n");
}

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . "/../includes/logger.php";

try {
    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new RuntimeException("Database connection is not available.");
    }

    $stmt = $pdo->prepare("UPDATE jobs
        SET status = :closed_status
        WHERE status = :published_status
            AND closing_date < CURDATE()
            AND deleted_at IS NULL
    ");
    $stmt->execute([":closed_status" => AppConstants::JOB_STATUS_CLOSED,":published_status" => AppConstants::JOB_STATUS_PUBLISHED]);

    printf("Closed %d expired job posting(s).\n", $stmt->rowCount());
} catch (Throwable $e) {
    logError("Close expired jobs failed: " . $e->getMessage());
    fwrite(STDERR, "Unable to close expired job postings. See logs/error.log for details.\n");
    exit(1);
}
