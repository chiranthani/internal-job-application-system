<?php

header("Content-Type: application/json; charset=UTF-8");

require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/response.php";
require_once __DIR__ . "/../config/constants.php";
require_once __DIR__ . '/../includes/logger.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['employee']) || $_SESSION['employee']['employee_type'] !== AppConstants::ROLE_HR_ADMIN) {
    apiError('You are not authorised to perform this action.');
}

try {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = max(1, min(50, (int)($_GET['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;

    $departmentId = (int)($_GET['department_id'] ?? 0);
    $status = $_GET['status'] ?? 'all';

    $conditions = ["e.employee_type = :employee_type"];

    $params = [':employee_type' => AppConstants::ROLE_APPLICANT];

    if ($departmentId > 0) {
        $conditions[] = "e.department_id = :department_id";
        $params[':department_id'] = $departmentId;
    }

    if ($status !== 'all' && in_array($status, ['0', '1'], true)) {
        $conditions[] = "e.status = :status";
        $params[':status'] = (int)$status;
    }

    $where = implode(' AND ', $conditions);

    $countSql = "SELECT COUNT(*)
        FROM employees e
        WHERE $where
    ";

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);

    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages = (int)ceil($totalRecords / $limit);

    $sql = "SELECT
            e.id,
            e.first_name,
            e.last_name,
            e.email,
            e.join_date,
            e.status,
            e.phone_no,
            d.name AS department_name,
            p.position_name
        FROM employees e
        LEFT JOIN departments d ON d.id = e.department_id
        LEFT JOIN positions p ON p.id = e.current_position
        WHERE $where
        ORDER BY e.id DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

    $stmt->execute();

    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    apiSuccess("",['employees' => $employees,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_records' => $totalRecords,
            'per_page' => $limit
        ]
    ]);

} catch (Throwable $e) {
    logError('Employee listing error: ' . $e->getMessage());
    apiError('Unable to load employee records.');
}
