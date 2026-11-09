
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
<body>

<header class="bg-white border-bottom shadow-sm">
    <nav class="navbar navbar-expand-lg container-fluid px-3 px-md-4 py-2">

            <!-- Logo and Application Details -->
            <a class="navbar-brand d-flex align-items-center gap-2 me-4"
            href="<?php echo BaseConfig::$BASE_URL; ?>home.php">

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

        <!-- Mobile Toggle -->
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#mainNavbar"
            aria-controls="mainNavbar"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar Content -->
        <div class="collapse navbar-collapse" id="mainNavbar">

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
            <?php if ($is_logged_in): ?>

                <div class="d-flex align-items-center gap-3 ms-lg-auto">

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
                            class="dropdown-menu dropdown-menu-end shadow border-0 p-0 mt-2"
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
                                    href="<?php echo BaseConfig::$BASE_URL; ?>notifications.php"
                                    class="text-decoration-none small fw-semibold"
                                >
                                    View all notifications
                                </a>
                            </div>
                        </div>

                    </div>

                    <!-- Profile Avatar and Name -->

                    <div class="d-flex align-items-center gap-2">

                        <div
                            class="profile-avatar"
                            title="<?php echo htmlspecialchars($username); ?>"
                        >
                            <?php echo htmlspecialchars($profileInitial); ?>
                        </div>

                        <span class="fw-semibold text-dark d-none d-sm-inline">
                            <?php echo htmlspecialchars($username); ?>
                        </span>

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

            <?php endif; ?>

        </div>
    </nav>
</header>
<main>
