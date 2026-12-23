
<?php
$currentPath = basename($_SERVER['PHP_SELF']);

$is_logged_in = isset($_SESSION['employee']['id'])
    && isset($_SESSION['employee']['employee_type']);

$role_id = $_SESSION['employee']['employee_type'] ?? 0;

$username = $_SESSION['employee']['name']
    ?? $_SESSION['employee']['email']
    ?? 'User';

$profileInitial = strtoupper(mb_substr(trim($username), 0, 1));
?>

</head>
<body class="bg-light">

<header class="bg-white border-bottom shadow-sm">
    <nav class="navbar navbar-expand-lg container-fluid px-3 px-md-4 py-2">

            <a class="navbar-brand d-flex align-items-center gap-2 me-4"
            href="#">

                <img
                    src="<?php echo BaseConfig::$BASE_URL; ?>assets/images/logo.png"
                    alt="<?php echo AppConstants::APP_NAME; ?> Logo"
                    style="width: 80px; height: auto;"
                >

                <div class="d-flex flex-column">
                    <span class="fw-bold text-dark fs-5 lh-sm">
                        <?php echo htmlspecialchars(AppConstants::APP_NAME); ?>
                    </span>

                    <small class="text-secondary mt-1"
                        style="font-size: 11px; letter-spacing: 0.5px;">
                        <?php echo htmlspecialchars(AppConstants::APP_TAGLINE); ?>
                    </small>
                </div>

            </a>

        <?php if ($is_logged_in): ?>
            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-label="Open navigation menu"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
        <?php endif; ?>

        <?php if ($is_logged_in): ?>
            <div class="offcanvas offcanvas-end" tabindex="-1" id="mainNavbar" aria-labelledby="mainNavbarLabel">
                <div class="offcanvas-header border-bottom">
                    <h5 class="offcanvas-title" id="mainNavbarLabel">Menu</h5>
                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="offcanvas"
                        aria-label="Close navigation menu"
                    ></button>
                </div>

                <div class="offcanvas-body">
                    <!-- Navigation Links -->
                    <div class="navbar-nav me-auto align-items-lg-center gap-lg-3 py-3 py-lg-0">
                        <?php
                            RoleBasedMenus::render(
                                $role_id,
                                BaseConfig::$BASE_URL,
                                $currentPath,
                                'web'
                            );
                        ?>
                    </div>

                    <!-- Right Side Actions -->

                    <div class="navbar-actions d-flex align-items-center gap-3 ms-lg-auto">

                        <!-- Notifications -->
                        <div class="dropdown">

                            <button
                                class="btn btn-light border-0 position-relative p-2"
                                type="button"
                                id="bellBtn"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                title="Notifications"
                            >
                                <i class="fa-regular fa-bell fs-5 text-secondary"></i>

                                <span
                                    id="notificationCount"
                                    class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary"
                                    style="display:none;"
                                >0</span>
                            </button>
 
                            <!-- Notification Dropdown -->
                            <div
                                class="dropdown-menu dropdown-menu-start dropdown-menu-lg-end shadow border-0 p-0 mt-2"
                                id="notificationDropdown"
                                style="width: 320px;"
                            >
                                <div class="px-3 py-3 border-bottom">
                                    <h6 class="mb-0 fw-semibold">Notifications</h6>
                                </div>

                                <ul id="notificationList" class="list-unstyled mb-0">
                                    <li class="px-3 py-3 text-muted small">
                                        Loading...
                                    </li>
                                </ul>

                                <div class="border-top text-center py-2">
                                    <a
                                        href="<?php echo BaseConfig::$BASE_URL; ?>pages/notifications.php"
                                        class="text-decoration-none small fw-semibold"
                                    >
                                        View all notifications
                                    </a>
                                </div>
                            </div>

                        </div>

                        <!-- Profile Avatar and Name -->

                        <div class="dropdown">
                            <button
                                class="btn d-flex align-items-center gap-2 p-0 border-0 bg-transparent"
                                type="button"
                                id="profileMenuButton"
                                data-bs-toggle="dropdown"
                                aria-expanded="false"
                                aria-label="Open profile menu"
                            >
                                <span
                                    class="profile-avatar-navbar"
                                    title="<?php echo htmlspecialchars($username); ?>"
                                >
                                    <?php echo htmlspecialchars($profileInitial); ?>
                                </span>

                                <span class="fw-semibold text-dark d-none d-sm-inline">
                                    <?php echo htmlspecialchars($username); ?>
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-start dropdown-menu-lg-end shadow border-0 mt-2" aria-labelledby="profileMenuButton">
                                <li>
                                    <a class="dropdown-item" href="<?php echo BaseConfig::$BASE_URL; ?>pages/change-password.php">
                                        <i class="fa-solid fa-key me-2 text-secondary"></i>
                                        Change password
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <!-- Logout -->
                        <a
                            href="<?php echo BaseConfig::$BASE_URL; ?>logout.php"
                            class="btn btn-outline-secondary d-flex align-items-center justify-content-center logout-btn"
                            title="Logout"
                        >
                            <i class="fa-solid fa-right-from-bracket fs-5"></i>
                        </a>

                    </div>

                </div>
            </div>
        <?php endif; ?>
    </nav>
</header>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const notificationCount = document.getElementById('notificationCount');
    const notificationList = document.getElementById('notificationList');
    const bellBtn = document.getElementById('bellBtn');

    if (!notificationCount || !notificationList || !bellBtn) {
        return;
    }

    const BASE_URL = <?php echo json_encode(BaseConfig::$BASE_URL); ?>;
    const GET_NOTIFICATIONS_URL = BASE_URL + 'backend/get-header-notifications.php';
    const MARK_READ_URL = BASE_URL + 'backend/mark-notification-read.php';

    let isLoadingNotifications = false;
    let isMarkingAsRead = false;

    function formatNotificationDate(dateValue) {

        if (!dateValue) return '';
        const date = new Date(dateValue.replace(' ', 'T'));

        if (isNaN(date.getTime())) return '';
        return date.toLocaleString();
    }

    // update unread notification count
    function updateNotificationCount(count) {

        count = Number(count) || 0;
        notificationCount.textContent = count > 99 ? '99+' : count;
        notificationCount.style.display = count > 0 ? 'inline-block' : 'none';
    }

    // render latest notifications
    function renderNotifications(notifications) {

        notificationList.replaceChildren();
        if (!notifications || notifications.length === 0) {

            const emptyItem = document.createElement('li');
            emptyItem.className = 'px-3 py-4 text-center text-muted small';
            emptyItem.textContent = 'No notifications available.';
            notificationList.appendChild(emptyItem);

            return;
        }

        notifications.forEach(function (notification) {

            const li = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className =
                'w-100 text-start border-0 px-3 py-3 ' +
                'border-bottom notification-item';

            button.dataset.notificationId = notification.id;

            if (Number(notification.is_read) === 0) {
                button.classList.add('bg-light');
            } else {
                button.classList.add('bg-white');
            }

            // title
            const title = document.createElement('div');

            title.className = 'fw-semibold small text-dark';
            title.textContent = notification.title || 'Notification';

            //  message
            const message = document.createElement('div');
            message.className = 'small text-secondary mt-1';
            message.textContent = notification.message || '';

            // date
            const date = document.createElement('div');
            date.className = 'small text-muted mt-2';

            date.textContent = formatNotificationDate(notification.send_datetime);
            button.appendChild(title);
            button.appendChild(message);
            button.appendChild(date);

            li.appendChild(button);
            notificationList.appendChild(li);

        });
    }

    async function loadNotifications() {

        if (isLoadingNotifications) return null;
        isLoadingNotifications = true;

        try {
            const response = await fetch(GET_NOTIFICATIONS_URL, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json'
                },
                cache: 'no-store'
            });

            if (!response.ok) {
                throw new Error('Unable to load notifications.');
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(
                    data.message || 'Notification loading failed.'
                );
            }

            updateNotificationCount(data.data.unread_count);
            renderNotifications(data.data.notifications);

            return data.data;

        } catch (error) {
            console.error('Notification loading error:', error);
            return null;

        } finally {
            isLoadingNotifications = false;
        }
    }

    async function markAllAsRead() {

        if (isMarkingAsRead) return;
        isMarkingAsRead = true;

        try {
            const response = await fetch(MARK_READ_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Unable to update notifications.');
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(
                    data.message || 'Unable to mark notifications as read.'
                );
            }

            updateNotificationCount(0);
            await loadNotifications();

        } catch (error) {
            console.error('Mark notifications read error:', error);
        } finally {
            isMarkingAsRead = false;
        }
    }

    // handle notification dropdown opening
    bellBtn.addEventListener('shown.bs.dropdown', async function () {

        const data = await loadNotifications();
        // mark all as read only when unread notifications exist
        if (data && Number(data.unread_count) > 0) {
            await markAllAsRead();
        }

    });

    loadNotifications();

    // refresh every 30 seconds
    setInterval(function () {
        loadNotifications();

    }, 30000);

    // refresh when browser tab becomes active
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            loadNotifications();
        }
    });
});
</script>
