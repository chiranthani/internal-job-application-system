<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../helpers/notifications.php';
require_once __DIR__ . '/../includes/logger.php';
require_once __DIR__ . '/response.php';


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['employee']['id'])) {
    http_response_code(401);
    apiError("Unauthorized access. Please log in.", 401);
}

try {

    $employeeId = (int) $_SESSION['employee']['id'];

    $unreadCount = getUnreadNotificationCount($pdo, $employeeId);

    $notifications = getNotificationsList($pdo, $employeeId, 1,4);

    apiSuccess("Notifications fetched successfully.", [
        'unread_count' => $unreadCount,
        'notifications' => $notifications['notifications']
    ]);

} catch (PDOException $e) {
    logError('Header notifications error: ' . $e->getMessage());
    apiError("An error occurred while fetching notifications.", 500);
} catch (Exception $e) {
    logError('Header notifications error: ' . $e->getMessage());
    apiError("An unexpected error occurred.", 500);
}
