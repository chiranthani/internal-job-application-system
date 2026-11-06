
<?php include 'includes/layout_start.php'; ?>
<?php include 'includes/header.php'; ?>

<?php
$role = $_SESSION['employee']['employee_type'] ?? AppConstants::ROLE_APPLICANT;

$isHR = $role === AppConstants::ROLE_HR_ADMIN;

$roleName = $isHR ? 'an HR Admin' : 'an Applicant';

$requiredRole = $isHR ? 'applicants' : 'HR coordinators';
?>

<main class="container-fluid bg-light min-vh-100 d-flex justify-content-center align-items-center py-3">

    <div class="card border rounded-4 shadow-sm text-center p-3 p-md-3"
         style="width: 100%; max-width: 500px;">

        <!-- Lock Icon -->
        <div class="rounded-circle bg-danger-subtle text-danger d-flex justify-content-center align-items-center mx-auto mb-4"
             style="width: 72px; height: 72px;">

            <i class="fa-solid fa-lock fs-2"></i>

        </div>

        <!-- Error Code -->
        <span class="text-danger fw-bold small mb-2"
              style="letter-spacing: 2px;">
            ERROR 403
        </span>

        <!-- Heading -->
        <h2 class="fw-bold text-dark mb-3">
            Access Denied
        </h2>

        <!-- Description -->
        <p class="text-secondary mb-3">
            You do not have permission to open this page.
        </p>

        <!-- Role Information -->
        <p class="text-secondary small lh-lg mb-4">
            You are signed in as
            <strong class="text-dark">
                <?php echo htmlspecialchars($roleName); ?>
            </strong>.

            This page is only available to
            <strong class="text-dark">
                <?php echo htmlspecialchars($requiredRole); ?>
            </strong>.
        </p>

        <!-- Action Buttons -->
        <div class="d-flex justify-content-center align-items-center gap-2">

            <button
                type="button"
                class="btn btn-primary px-4 py-2"
                onclick="goBack()"
            >
                <i class="fa-solid fa-arrow-left me-2"></i>
                Go Back
            </button>

            <a
                href="<?php echo BaseConfig::$BASE_URL; ?>logout.php"
                class="btn btn-outline-secondary px-3 py-2"
                title="Logout"
            >
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>

        </div>

        <!-- Footer -->
        <p class="text-secondary small mt-4 mb-0">
            If you think this is a mistake, contact your administrator.
        </p>

    </div>

</main>

<script>
    function goBack() {
        if (window.history.length > 1) {
            window.history.back();
        } 
    }
</script>

<?php include 'includes/layout_end.php'; ?>
