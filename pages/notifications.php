<?php
include '../includes/layout_start.php';
require '../permission-check.php';
include '../includes/header.php';
include '../helpers/notifications.php';

$employeeId = $_SESSION['employee']['id'] ?? 0;
$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = 10;

$notificationData = getNotificationsList($pdo, $employeeId, $page, $limit);

$notifications = $notificationData['notifications'];
$total = $notificationData['total'];
$page = $notificationData['page'];
$lastPage = $notificationData['last_page'];
?>
<main class="container-fluid px-3 px-md-4 py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">

        <div>
            <h3 class="fw-semibold mb-1">Notifications</h3>
            <p class="text-secondary mb-0"> Updates about your hiring pipeline.</p>
        </div>

        <div class="text-secondary small">Total Notifications: <strong><?= $total ?></strong></div>
    </div>

    <div class="row">
        <div class="col-12 col-xl-12">

            <?php if (!empty($notifications)): ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($notifications as $notification): ?>

                        <?php
                        $isRead = (bool) $notification['is_read'];

                        $title = htmlspecialchars($notification['title'] ?? '', ENT_QUOTES, 'UTF-8');
                        $message = htmlspecialchars($notification['message'] ?? '', ENT_QUOTES, 'UTF-8');
                        $sendDate = !empty($notification['send_datetime'])
                            ? date('d M Y, h:i A', strtotime($notification['send_datetime']))
                            : '-';
                        ?>

                        <div class="card border-0 shadow-sm rounded-3
                                    <?= !$isRead ? 'border-start border-4 border-primary' : '' ?>">

                            <div class="card-body p-3 p-md-4">
                                <div class="d-flex justify-content-between align-items-start gap-3">

                                    <div class="d-flex gap-3">
                                        <div class="rounded-circle
                                                    bg-primary-subtle text-primary
                                                    d-flex align-items-center
                                                    justify-content-center flex-shrink-0"
                                             style="width: 42px; height: 42px;">

                                            <i class="fa-solid fa-bell"></i>

                                        </div>
                                        <div>

                                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                                <h6 class="fw-semibold mb-0"> <?= $title ?></h6>

                                                <?php if (!$isRead): ?>
                                                    <span class="badge bg-primary-subtle text-primary"> New </span>
                                                <?php endif; ?>
                                            </div>

                                            <p class="text-secondary mb-2 small">
                                                <?= nl2br($message) ?>
                                            </p>

                                            <div class="text-secondary small">
                                                <i class="fa-regular fa-clock me-1"></i>
                                                <?= $sendDate ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

                <?php if ($lastPage > 1): ?>

                    <div class="d-flex flex-column flex-md-row
                                justify-content-between align-items-center
                                gap-3 mt-4">

                        <div class="text-secondary small">
                            Showing
                            <?= (($page - 1) * $limit) + 1 ?>
                            to
                            <?= min($page * $limit, $total) ?>
                            of <?= $total ?> notifications
                        </div>

                        <nav aria-label="Notifications pagination">
                            <ul class="pagination pagination-sm mb-0">

                                <!-- Previous -->
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link"
                                       href="?page=<?= max(1, $page - 1) ?>"
                                       aria-label="Previous">
                                        <i class="fa-solid fa-chevron-left"></i>
                                    </a>
                                </li>

                  
                                <?php for ($i = 1; $i <= $lastPage; $i++): ?>
                                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <!-- Next -->
                                <li class="page-item <?= $page >= $lastPage ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= min($lastPage, $page + 1) ?>"
                                       aria-label="Next">
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </div>

                <?php endif; ?>

            <?php else: ?>

                <!-- empty -->
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body text-center py-5">
                        <div class="mb-3">
                            <i class="fa-regular fa-bell-slash text-secondary" style="font-size: 42px;"></i>
                        </div>

                        <h5 class="fw-semibold mb-2"> No Notifications Yet </h5>

                        <p class="text-secondary mb-0">
                            You don't have any notifications at the moment.
                            We'll notify you when there are updates.
                        </p>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>
</main>
<?php include '../includes/layout_end.php'; ?>