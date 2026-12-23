<?php
// create a notification
function createNotification(PDO $pdo, $employeeId, $senderId, $applicationId, $type, $message,$title = null)
{

    $sql = "INSERT INTO notifications (employee_id, sender_id, application_id, type, message, title, send_datetime, is_read)"
        . " VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)";

    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$employeeId,$senderId,$applicationId,$type,$message,$title]);
}


// get notifications list for a user with pagination
function getNotificationsList(PDO $pdo, $employeeId, $page, $limit = 6)
{

    $result = ['notifications' => [], 'total' => 0, 'page' => $page,'last_page' => 1];

    if ($employeeId <= 0) return $result;

    $stmtCount = $pdo->prepare("SELECT COUNT(*) AS total FROM notifications WHERE employee_id = ?");
    $stmtCount->execute([$employeeId]);
    $total = (int)$stmtCount->fetchColumn();
    $result['total'] = $total;


    // calculate last page
    if ($limit > 0) {
        $lastPage = ceil($total / $limit);
        $result['last_page'] = $lastPage;
        $offset = ($page - 1) * $limit;
    } else {
        $offset = 0;
    }

    $sql = "SELECT id, title, message, is_read, send_datetime
            FROM notifications
            WHERE employee_id = ?
            ORDER BY send_datetime DESC";

    if ($limit > 0) {
        $sql .= " LIMIT ? OFFSET ?";
    }

    $stmt = $pdo->prepare($sql);
    if ($limit > 0) {
        $stmt->bindValue(1, (int) $employeeId, PDO::PARAM_INT);
        $stmt->bindValue(2, (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(3, (int) $offset, PDO::PARAM_INT);

        $stmt->execute();

    } else {
        $stmt->execute([$employeeId]);
    }

    $result['notifications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return $result;
}


// mark a notification as read
function markAllNotificationsAsRead(PDO $pdo, $employeeId)
{
    $sql = "UPDATE notifications SET is_read = 1 WHERE employee_id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([$employeeId]);
}


// unread notification count
function getUnreadNotificationCount(PDO $pdo, $employeeId) {

    $count = 0;
    if ($employeeId > 0) {
        $sql = "SELECT COUNT(*) AS total 
                FROM notifications 
                WHERE employee_id = ? AND is_read = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$employeeId, AppConstants::INACTIVE_STATUS]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = (int)$result['total'];
    }

    return $count;

}


// bulk notifications for all employees
function createJobPublishedNotifications(PDO $pdo,int $postedBy,string $jobTitle,$message,$title) {

    $sql = "INSERT INTO notifications (
                employee_id,
                sender_id,
                application_id,
                type,
                message,
                title,
                send_datetime
            )
            SELECT
                e.id,
                :created_by,
                NULL,
                :notification_type,
                :message,
                :title,
                NOW()
            FROM employees e
            WHERE e.id != :posted_by
              AND e.employee_type != :employee_type";

    try {
     
        $stmt = $pdo->prepare($sql);

        return $stmt->execute([
            ':created_by' => $postedBy,
            ':notification_type' => AppConstants::NOTIFICATION_TYPES['5'],
            ':message' => $message,
            ':title' => $title,
            ':posted_by' => $postedBy,
            ':employee_type' => AppConstants::ROLE_HR_ADMIN
        ]);

    } catch (PDOException $e) {
        logError('Job notification error: ' . $e->getMessage());
        throw $e;
    }
}