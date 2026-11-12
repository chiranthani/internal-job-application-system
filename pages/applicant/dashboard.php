<?php

require_once __DIR__ . '/../../config/baseConfig.php';

include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<style>
    #vacancyApp {
        color: #203b5e;
    }

    #vacancyApp .form-control {
        min-height: 42px;
        border-color: #dfe5ee;
        font-size: 14px;
    }

    #departmentFilters .btn {
        padding: 7px 14px;
        font-size: 13px;
        border-color: #dfe5ee;
    }

    #departmentFilters .btn:not(.btn-primary) {
        background: #fff;
        color: #526781;
    }

    .job-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 15px;
        border: 1px solid #e1e7ef;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 11px;
        transition: border-color .2s, box-shadow .2s;
    }

    .job-card:hover {
        border-color: #b8c9e0;
        box-shadow: 0 3px 12px rgba(20, 50, 90, .05);
    }

    .job-info {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

    .job-icon {
        width: 42px;
        height: 42px;
        min-width: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #edf2f9;
        color: #647c99;
        border-radius: 8px;
    }

    .job-title {
        font-size: 15px;
        font-weight: 600;
        color: #203b5e;
        margin-bottom: 4px;
    }

    .job-meta {
        font-size: 12px;
        color: #71839a;
        margin-bottom: 7px;
    }

    .job-badge {
        display: inline-block;
        background: #edf2f9;
        color: #365575;
        padding: 3px 7px;
        border-radius: 4px;
        font-size: 11px;
        margin-right: 5px;
    }

    .job-actions {
        text-align: right;
        min-width: 120px;
    }

    .job-actions .btn {
        font-size: 12px;
        padding: 5px 12px;
    }

    .job-date {
        color: #71839a;
        font-size: 11px;
        margin-top: 7px;
    }

    @media (max-width: 576px) {
        .job-card {
            align-items: flex-start;
            padding: 12px;
        }

        .job-info {
            gap: 9px;
        }

        .job-icon {
            width: 35px;
            height: 35px;
            min-width: 35px;
        }

        .job-title {
            font-size: 13px;
        }

        .job-actions {
            min-width: 75px;
        }

        .job-actions .btn {
            padding: 5px 8px;
        }
    }
</style>

<main class="container-fluid px-3 px-md-4 py-4">

    <div id="vacancyApp">

        <div class="mb-4">
            <h3 class="fw-semibold mb-1">Job Vacancies</h3>
            <p class="text-secondary mb-0">
                Find your next opportunity at ABC Company.
            </p>
        </div>

        <div class="mb-3">
            <input type="text"
                class="form-control"
                id="searchInput"
                placeholder="Search by job title or keyword...">
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4" id="departmentFilters">
            <button type="button" class="btn btn-primary btn-sm active"
                data-department="All">
                All Listings
            </button>
        </div>

        <div class="alert alert-danger d-none" id="errorMessage"></div>

        <div class="text-center py-5" id="loading">
            <div class="spinner-border text-primary"></div>
            <p class="text-secondary mt-2 mb-0">Loading job vacancies...</p>
        </div>

        <div class="bg-white p-3 p-md-4 rounded" id="jobContainer">

            <div class="small text-secondary mb-3"> AVAILABLE ROLES (<span id="jobCount">0</span> OPEN) </div>
            <div id="jobList"></div>

            <div class="text-center py-5 d-none" id="noJobs">
                <div class="mb-2">
                    <i class="fa fa-briefcase fs-1 text-secondary"></i>
                </div>
                <h6>No job vacancies found</h6>
                <p class="text-secondary small mb-0">
                    Try changing your search or department filter.
                </p>
            </div>
        </div>
    </div>


</main>
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const BASE_URL = document.querySelector('meta[name="base-url"]')?.content ||
            <?php echo json_encode(BaseConfig::$BASE_URL); ?>;

        const JOB_VACANCIES_API_URL = BASE_URL + 'api/job-vacancies.php';
        const JOB_DETAILS_URL = BASE_URL + 'pages/applicant/job-details.php';
        const APPLY_JOB_URL = BASE_URL + 'pages/applicant/apply-job.php';

        const jobList = document.getElementById('jobList');
        const searchInput = document.getElementById('searchInput');
        const departmentFilters = document.getElementById('departmentFilters');
        const loading = document.getElementById('loading');
        const errorMessage = document.getElementById('errorMessage');
        const noJobs = document.getElementById('noJobs');

        let allJobs = [];
        let selectedDepartment = 'All';

        function loadJobs() {

            loading.classList.remove('d-none');
            errorMessage.classList.add('d-none');
            jobList.innerHTML = '';

            fetch(JOB_VACANCIES_API_URL, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                .then(response => {

                    if (!response.ok) {
                        throw new Error('Unable to load job vacancies.');
                    }

                    return response.json();
                })
                .then(response => {

                    if (!response.success) {
                        throw new Error(response.message || 'Something went wrong.');
                    }

                    allJobs = response.data.jobs || [];
                    createDepartmentFilters(response.data.departments || []);
                    displayJobs();

                })
                .catch(error => {

                    errorMessage.textContent = error.message;
                    errorMessage.classList.remove('d-none');

                })
                .finally(() => {
                    loading.classList.add('d-none');

                });
        }

        function createDepartmentFilters(departments) {

            departmentFilters.innerHTML = '';

            addDepartmentButton('All');

            departments.forEach(department => {
                addDepartmentButton(department);
            });
        }


        function addDepartmentButton(department) {

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm';
            button.textContent = department;
            button.dataset.department = department;

            if (department === selectedDepartment) {
                button.classList.add('btn-primary');
            } else {
                button.classList.add('btn-light', 'border');
            }

            button.addEventListener('click', function() {

                selectedDepartment = department;
                createDepartmentFilters(
                    [...new Set(allJobs.map(job => job.department).filter(Boolean))]
                );

                displayJobs();

            });

            departmentFilters.appendChild(button);
        }


        function displayJobs() {

            const keyword = searchInput.value.toLowerCase().trim();
            const filteredJobs = allJobs.filter(job => {

                const matchesSearch =
                    (job.title || '').toLowerCase().includes(keyword) ||
                    (job.department || '').toLowerCase().includes(keyword) ||
                    (job.employment_type || '').toLowerCase().includes(keyword) ||
                    (job.location || '').toLowerCase().includes(keyword);

                const matchesDepartment =
                    selectedDepartment === 'All' ||
                    job.department === selectedDepartment;

                return matchesSearch && matchesDepartment;

            });

            jobList.innerHTML = '';

            document.getElementById('jobCount').textContent = filteredJobs.length;
            noJobs.classList.toggle('d-none', filteredJobs.length > 0);

            filteredJobs.forEach(job => {

                const card = document.createElement('div');
                card.className = 'job-card';

                const info = document.createElement('div');
                info.className = 'job-info flex-grow-1';

                const icon = document.createElement('div');
                icon.className = 'job-icon';

                const iconElement = document.createElement('i');
                iconElement.className = 'fa fa-briefcase';

                icon.appendChild(iconElement);

                const details = document.createElement('div');
                details.className = 'min-w-0';

                const title = document.createElement('div');
                title.className = 'job-title';
                title.textContent = job.title;

                const meta = document.createElement('div');
                meta.className = 'job-meta';

                const department = job.department || 'General';

                meta.textContent = department + ' • ' + (job.location || 'Sri Lanka');

                const badges = document.createElement('div');

                addBadge(badges, job.employment_type || 'Full-time');

                if (job.application_status) {

                    addBadge(
                        badges,
                        job.application_status,
                        true
                    );

                }

                details.appendChild(title);
                details.appendChild(meta);
                details.appendChild(badges);

                info.appendChild(icon);
                info.appendChild(details);

                const actions = document.createElement('div');
                actions.className = 'job-actions';

                const actionButton = document.createElement('a');
                actionButton.className = job.application_status ?
                    'btn btn-sm btn-outline-primary' :
                    'btn btn-sm btn-primary';

                if (job.application_status) {

                    actionButton.textContent = 'View';
                    actionButton.href = JOB_DETAILS_URL + '?job=' +
                        encodeURIComponent(job.id);

                } else {

                    actionButton.textContent = 'Apply';
                    actionButton.href = APPLY_JOB_URL + '?job=' +
                        encodeURIComponent(job.id);

                }

                const date = document.createElement('div');
                date.className = 'job-date';

                if (job.application_status) {

                    date.textContent = 'Applied: ' +
                        (job.applied_at || '');

                } else {

                    date.textContent = 'Closing Date: ' +
                        (job.closing_date || 'Not specified');

                }

                actions.appendChild(actionButton);
                actions.appendChild(date);

                card.appendChild(info);
                card.appendChild(actions);

                jobList.appendChild(card);

            });
        }


        function addBadge(container, text, isStatus = false) {

            const badge = document.createElement('span');
            badge.className = 'job-badge';

            if (isStatus) {
                badge.classList.add('fw-semibold');
            }

            badge.textContent = text;
            container.appendChild(badge);
        }


        searchInput.addEventListener('input', function() {
            displayJobs();

        });

        loadJobs();

    });
</script>

<?php include '../../includes/layout_end.php'; ?>