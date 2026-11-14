<?php 
include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php'; ?>

<main class="container-fluid px-3 px-md-4 py-4">

    <!-- Dashboard Heading -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">

        <div>
            <h3 class="fw-semibold mb-1">HR Administration Dashboard</h3>
            <p class="text-secondary mb-0">
                Hiring pipeline and open job overview
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/applications.php"
               class="btn btn-outline-primary">
                Review Applications
            </a>

            <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/job.php"
               class="btn btn-primary">
                <i class="fa-solid fa-plus me-1"></i>
                Post New Job
            </a>
        </div>

    </div>

    <!-- Dashboard Statistics -->
    <div class="row g-3 mb-4">

        <!-- Open Positions -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-label">OPEN POSITIONS</span>
                        <i class="fa-regular fa-folder-open stat-icon"></i>
                    </div>

                    <h2 class="stat-value" id="openPositions">
                        <span class="placeholder-glow">
                            <span class="placeholder col-3"></span>
                        </span>
                    </h2>

                    <small class="stat-description" id="openPositionsInfo">
                        Loading...
                    </small>
                </div>
            </div>
        </div>

        <!-- Total Applications -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-label">TOTAL APPLICATIONS</span>
                        <i class="fa-solid fa-users stat-icon"></i>
                    </div>

                    <h2 class="stat-value" id="totalApplications">
                        <span class="placeholder-glow">
                            <span class="placeholder col-3"></span>
                        </span>
                    </h2>

                    <small class="stat-description" id="applicationsInfo">
                        Loading...
                    </small>
                </div>
            </div>
        </div>

        <!-- Interviews Scheduled -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-label">INTERVIEWS SCHEDULED</span>
                        <i class="fa-regular fa-calendar stat-icon"></i>
                    </div>

                    <h2 class="stat-value" id="interviewsScheduled">
                        <span class="placeholder-glow">
                            <span class="placeholder col-3"></span>
                        </span>
                    </h2>

                    <small class="stat-description" id="interviewsInfo">
                        Loading...
                    </small>
                </div>
            </div>
        </div>

        <!-- Offers Pending -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="stat-label">OFFERS PENDING</span>
                        <i class="fa-regular fa-clipboard stat-icon"></i>
                    </div>

                    <h2 class="stat-value" id="offersPending">
                        <span class="placeholder-glow">
                            <span class="placeholder col-3"></span>
                        </span>
                    </h2>

                    <small class="stat-description" id="offersInfo">
                        Loading...
                    </small>
                </div>
            </div>
        </div>

    </div>

    <!-- Recent Job Postings -->
    <div class="card recent-jobs-card">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">

                <h5 class="fw-semibold mb-0">
                    Recent Job Postings
                </h5>
                <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/jobs.php"
                   class="text-decoration-none fw-semibold small">
                    View all job listings
                    <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>

            </div>

            <div id="jobsError" class="alert alert-danger d-none" role="alert"></div>

            <div class="table-responsive">
                <table class="table align-middle dashboard-jobs-table mb-0">

                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Applicants</th>
                            <th>Posted Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="recentJobsTable">
                        <tr>
                            <td colspan="6" class="text-center py-5 text-secondary">
                                <div class="spinner-border spinner-border-sm me-2"
                                     role="status"></div>
                                Loading recent job postings...
                            </td>
                        </tr>
                    </tbody>

                </table>
            </div>

            <div id="jobsEmpty" class="text-center py-5 d-none">
                <i class="fa-regular fa-folder-open fs-1 text-secondary mb-3"></i>
                <p class="text-secondary mb-0">No job postings found.</p>
            </div>

        </div>
    </div>

</main>

<script>
    const BASE_URL = <?= json_encode(BaseConfig::$BASE_URL) ?>;
    const JOB_STATUS = {
        DRAFT: <?php echo json_encode(AppConstants::JOB_STATUS_DRAFT); ?>,
        PUBLISHED: <?php echo json_encode(AppConstants::JOB_STATUS_PUBLISHED); ?>,
        CLOSED: <?php echo json_encode(AppConstants::JOB_STATUS_CLOSED); ?>
    };
</script>
<script src="<?= BaseConfig::$BASE_URL ?>assets/js/hr/hr-dashboard.js"></script>

<?php include '../../includes/layout_end.php'; ?>
