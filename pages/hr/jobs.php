
<?php
include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<main class="container-fluid px-3 px-md-4 py-4">

    <!-- Page Heading -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-semibold mb-1">Job Listings</h3>
            <p class="text-muted mb-0">
                Manage your open roles and published opportunities.
            </p>
        </div>

        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/job.php"
           class="btn btn-primary">
            <i class="fa-solid fa-plus me-2"></i>Post New Job
        </a>
    </div>

    <!-- Alert Message -->
    <div id="pageMessage" class="alert d-none" role="alert"></div>

    <div class="row g-4">

        <!-- Filters -->
        <div class="col-lg-3 col-xl-2">
            <div class="card border-0 shadow-sm">
                <div class="card-body">

                    <h6 class="fw-bold mb-4">
                        <i class="fa-solid fa-filter me-2"></i>
                        Filter Postings
                    </h6>

                    <!-- Department Filter -->
                    <div class="mb-4">
                        <label class="fw-semibold mb-3">Department</label>

                        <div id="departmentFilters">
                            <div class="text-muted small">
                                Loading departments...
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Status Filter -->
                    <div class="mb-3">
                        <label class="fw-semibold mb-3">Listing Status</label>
                        <div class="form-check mb-2">
                            <input class="form-check-input status-filter"
                                   type="radio"
                                   name="statusFilter"
                                   id="statusAll"
                                   value="all"
                                   checked>
                            <label class="form-check-label" for="statusAll">
                                All Statuses
                            </label>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input status-filter"
                                   type="radio"
                                   name="statusFilter"
                                   id="statusPublished"
                                   value="published">
                            <label class="form-check-label" for="statusPublished">
                                Published
                            </label>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input status-filter"
                                   type="radio"
                                   name="statusFilter"
                                   id="statusDraft"
                                   value="draft">
                            <label class="form-check-label" for="statusDraft">
                                Draft
                            </label>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input status-filter"
                                   type="radio"
                                   name="statusFilter"
                                   id="statusClosed"
                                   value="closed">
                            <label class="form-check-label" for="statusClosed">
                                Closed
                            </label>
                        </div>
                    </div>

                    <button type="button"
                            class="btn btn-outline-secondary w-100 mt-3"
                            id="resetFilters">
                        <i class="fa-solid fa-rotate-left me-2"></i>
                        Reset Filters
                    </button>

                </div>
            </div>
        </div>

        <!-- Job Listings -->
        <div class="col-lg-9 col-xl-10">
            <div class="card border-0 shadow-sm">

                <div class="card-body">

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
                        <h5 class="fw-bold mb-0">
                            Job Listings
                            <span class="badge bg-light text-dark border ms-2"
                                  id="totalJobs">
                                0 total
                            </span>
                        </h5>
                    </div>

            
                    <div class="table-responsive">

                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="py-3">Job Title</th>
                                    <th>Department</th>
                                    <th>Employment Type</th>
                                    <th>Closing Date</th>
                                    <th>Status</th>
                                    <th>Applicants</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>

                            <tbody id="jobsTableBody">
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="spinner-border text-primary"
                                             role="status">
                                        </div>
                                        <p class="text-muted mt-2 mb-0">
                                            Loading job listings...
                                        </p>
                                    </td>
                                </tr>
                            </tbody>

                        </table>

                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3">
                        <span class="text-muted small" id="jobsPageInfo" aria-live="polite">
                            Showing 0 of 0
                        </span>
                        <nav aria-label="Job listings pagination">
                            <div class="btn-group" role="group">
                                <button type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        id="previousJobsPage"
                                        disabled>
                                    Previous
                                </button>
                                <button type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        id="nextJobsPage"
                                        disabled>
                                    Next
                                </button>
                            </div>
                        </nav>
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const BASE_URL = <?php echo json_encode(BaseConfig::$BASE_URL); ?>;

    const API_URL = BASE_URL + 'backend/job-list.php';
    const JOB_FORM_URL = BASE_URL + 'pages/hr/job.php';
    const APPLICATIONS_URL = BASE_URL + 'pages/hr/applications.php';

    let jobs = [];
    let selectedDepartments = new Set();
    let selectedStatus = 'all';
    let currentPage = 1;
    const pageSize = 10;

    const jobsTableBody = document.getElementById('jobsTableBody');
    const departmentFilters = document.getElementById('departmentFilters');
    const jobsPageInfo = document.getElementById('jobsPageInfo');
    const previousJobsPage = document.getElementById('previousJobsPage');
    const nextJobsPage = document.getElementById('nextJobsPage');

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    let messageTimer;

    function showMessage(message, type = 'danger', duration = 5000) {
        const element = document.getElementById('pageMessage');

        clearTimeout(messageTimer); // restart timer if already showing a message

        element.className = `alert alert-${type}`;
        element.textContent = message;

        messageTimer = setTimeout(function () {
            element.classList.add('d-none');
        }, duration);
    }

    async function loadJobs() {

        try {

            const response = await fetch(API_URL, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to load job listings.');
            }

            jobs = result.data || [];

            renderDepartmentFilters();
            renderJobs();

        } catch (error) {

            console.error('Job listing error:', error);

            jobsTableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-danger py-5">
                        <i class="fa-solid fa-circle-exclamation fa-2x mb-3"></i>
                        <p class="mb-0">${escapeHtml(error.message)}</p>
                    </td>
                </tr>
            `;
        }
    }

    function renderDepartmentFilters() {

        const departments = [
            ...new Set(
                jobs.map(job => job.department_name).filter(Boolean)
            )
        ];

        if (departments.length === 0) {
            departmentFilters.innerHTML = `
                <p class="text-muted small mb-0">
                    No departments available.
                </p>
            `;
            return;
        }

        departmentFilters.innerHTML = departments.map(department => `
            <div class="form-check mb-2">
                <input
                    class="form-check-input department-filter"
                    type="checkbox"
                    value="${escapeHtml(department)}"
                    id="department-${escapeHtml(department)}"
                    ${selectedDepartments.has(department) ? 'checked' : ''}
                >

                <label class="form-check-label"
                       for="department-${escapeHtml(department)}">
                    ${escapeHtml(department)}
                </label>
            </div>
        `).join('');

    }

    function getFilteredJobs() {

        return jobs.filter(job => {
            const departmentMatch =
                selectedDepartments.size === 0 ||
                selectedDepartments.has(job.department_name);

            const statusMatch =
                selectedStatus === 'all' ||
                String(job.status).toLowerCase() === selectedStatus;

            return departmentMatch && statusMatch;

        });

    }

    function getStatusBadge(status) {

        const normalizedStatus = String(status || '').toLowerCase();
        const badges = {
            published: 'bg-success-subtle text-success',
            draft: 'bg-secondary-subtle text-secondary',
            closed: 'bg-danger-subtle text-danger'
        };

        const badgeClass = badges[normalizedStatus]
            || 'bg-light text-dark';

        const label = normalizedStatus
            ? normalizedStatus.charAt(0).toUpperCase() + normalizedStatus.slice(1)
            : 'Unknown';

        return `
            <span class="badge ${badgeClass} px-3 py-2">
                ${escapeHtml(label)}
            </span>
        `;
    }

    function renderJobs() {

        const filteredJobs = getFilteredJobs();
        const pageCount = Math.max(1, Math.ceil(filteredJobs.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const startIndex = (currentPage - 1) * pageSize;
        const pageJobs = filteredJobs.slice(startIndex, startIndex + pageSize);

        document.getElementById('totalJobs').textContent = `${filteredJobs.length} total`;
        jobsPageInfo.textContent = filteredJobs.length === 0
            ? 'Showing 0 of 0'
            : `Showing ${startIndex + 1}-${Math.min(startIndex + pageSize, filteredJobs.length)} of ${filteredJobs.length}`;
        previousJobsPage.disabled = currentPage === 1;
        nextJobsPage.disabled = currentPage === pageCount;

        if (filteredJobs.length === 0) {

            jobsTableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-5">
                        <i class="fa-solid fa-folder-open fa-2x text-muted mb-3"></i>
                        <h6 class="fw-semibold">No job listings found</h6>
                        <p class="text-muted mb-0">
                            No listings match your selected filters.
                        </p>
                    </td>
                </tr>
            `;

            return;
        }

        jobsTableBody.innerHTML = pageJobs.map(job => `

            <tr>
                <td>
                    <span class="fw-semibold">${escapeHtml(job.title)}</span>
                </td>

                <td class="text-muted">${escapeHtml(job.department_name || '-')}
                </td>

                <td class="text-muted">${escapeHtml(job.employment_type || '-')}
                </td>

                <td class="text-muted">${escapeHtml(job.closing_date || '-')}
                </td>
                <td>
                    ${getStatusBadge(job.status)}
                </td>

                <td>
                    <span class="fw-semibold">${Number(job.applicants_count || 0)}</span>
                </td>

                <td class="text-end text-nowrap">
                    <button type="button"
                            class="btn btn-sm btn-outline-danger"
                            title="Delete Job"
                            onclick="deleteJob(${Number(job.id)})">
                        <i class="fa-solid fa-trash"></i>
                    </button>

                    <a href="${JOB_FORM_URL}?id=${encodeURIComponent(job.id)}"
                       class="btn btn-sm btn-outline-primary"
                       title="Edit Job">
                        <i class="fa-solid fa-pen"></i>
                    </a>

                    <a href="${APPLICATIONS_URL}?job_id=${encodeURIComponent(job.id)}"
                       class="btn btn-sm btn-outline-secondary ms-1"
                       title="View Applications">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                </td>
            </tr>

        `).join('');

    }

    // Department filter change
    departmentFilters.addEventListener('change', function (event) {

        if (!event.target.classList.contains('department-filter')) {
            return;
        }

        const department = event.target.value;

        if (event.target.checked) {
            selectedDepartments.add(department);
        } else {
            selectedDepartments.delete(department);
        }

        currentPage = 1;
        renderJobs();

    });


    window.deleteJob = async function (id) {

        if (!confirm('Are you sure you want to delete this job?')) {
            return;
        }

        try {
            const response = await fetch(BASE_URL + 'backend/job-delete.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id: id })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to delete the job.');
            }

            showMessage('Job deleted successfully.', 'success');
            loadJobs();

        } catch (error) {
            showMessage(error.message, 'danger');
        }
    };

    document.querySelectorAll('.status-filter').forEach(input => {

        input.addEventListener('change', function () {
            selectedStatus = this.value;
            currentPage = 1;
            renderJobs();

        });

    });

    previousJobsPage.addEventListener('click', function () {
        if (currentPage > 1) {
            currentPage--;
            renderJobs();
        }
    });

    nextJobsPage.addEventListener('click', function () {
        const pageCount = Math.ceil(getFilteredJobs().length / pageSize);
        if (currentPage < pageCount) {
            currentPage++;
            renderJobs();
        }
    });


    document.getElementById('resetFilters').addEventListener('click', function () {

        selectedDepartments.clear();
        selectedStatus = 'all';
        currentPage = 1;

        document.querySelectorAll('.department-filter').forEach(input => {
            input.checked = false;
        });

        document.getElementById('statusAll').checked = true;

        renderJobs();

    });

    loadJobs();

});
</script>

<?php include '../../includes/layout_end.php'; ?>