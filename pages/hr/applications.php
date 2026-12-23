<?php
$jobId = $_GET['job_id'] ?? '';

include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';

?>
<style>
    #pipelineBoard .card {
        border: 1px solid #dee2e6;
        min-height: 350px;
    }

    #pipelineBoard .card-body {
        padding: 12px;
    }

    #pipelineBoard .card-header {
        min-height: 48px;
        padding: 10px;
    }

    #pipelineBoard .card-header strong {
        font-size: 13px;
    }

    .applicant-card {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 12px;
        margin-bottom: 12px;
    }

    .applicant-card h6 {
        font-size: 14px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .applicant-card p {
        font-size: 12px;
        color: #6c757d;
        margin-bottom: 8px;
        overflow-wrap: anywhere;
    }
</style>

<main class="container-fluid px-3 px-md-4 py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <h3 class="mb-1" id="pipelineTitle">Hiring Pipeline</h3>
            <p class="text-secondary mb-0" id="pipelineSub">
                Manage job applications by stage.
            </p>
        </div>

        <div>
            <select class="form-select" id="jobSelect" style="min-width: 280px;">
                <option value="">Loading jobs...</option>
            </select>
        </div>

    </div>

    <!-- Error message -->
    <div class="alert alert-danger d-none" id="errorMessage"></div>

    <!-- Loading -->
    <div class="text-center py-5 d-none" id="loading">
        <div class="spinner-border text-primary"></div>
        <p class="text-secondary mt-2">Loading applications...</p>
    </div>

    <!-- Pipeline Board -->
    <div class="row g-3" id="pipelineBoard">

        <input type="hidden" id="jobId" value="<?= (int)$jobId ?>">

        <!-- Applied -->
        <div class="col-12 col-md-6 col-xl-4 col-xxl-2">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <strong>Applied</strong>
                    <span class="badge bg-secondary" id="appliedCount">0</span>
                </div>
                <div class="card-body bg-light" id="appliedList"></div>
            </div>
        </div>

        <!-- In Review -->
        <div class="col-12 col-md-6 col-xl-4 col-xxl-2">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <strong>In Review</strong>
                    <span class="badge bg-info" id="reviewCount">0</span>
                </div>
                <div class="card-body bg-light" id="reviewList"></div>
            </div>
        </div>

        <!-- Interview & Offers -->
        <div class="col-12 col-md-6 col-xl-4 col-xxl-2">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <strong>Interview & Offers</strong>
                    <span class="badge bg-warning text-dark" id="interviewCount">0</span>
                </div>
                <div class="card-body bg-light" id="interviewList"></div>
            </div>
        </div>


        <!-- Offer Decision -->
        <div class="col-12 col-md-6 col-xl-4 col-xxl-2">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <strong>Offer Decision</strong>
                    <span class="badge bg-primary" id="offerDecisionCount">0</span>
                </div>
                <div class="card-body bg-light" id="offerDecisionList"></div>
            </div>
        </div>

        <!-- Hired -->
        <div class="col-12 col-md-6 col-xl-4 col-xxl-2">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <strong>Hired</strong>
                    <span class="badge bg-success" id="hiredCount">0</span>
                </div>
                <div class="card-body bg-light" id="hiredList"></div>
            </div>
        </div>

        <!-- Unsuccessful -->
        <div class="col-12 col-md-6 col-xl-4 col-xxl-2">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <strong>Unsuccessful</strong>
                    <span class="badge bg-danger" id="unsuccessfulCount">0</span>
                </div>
                <div class="card-body bg-light" id="unsuccessfulList"></div>
            </div>
        </div>

    </div>

</main>


<script>
    document.addEventListener('DOMContentLoaded', function() {

        const BASE_URL = <?php echo json_encode(BaseConfig::$BASE_URL); ?>;

        const PIPELINE_API_URL = BASE_URL + 'backend/pipeline.php';
        const REVIEW_URL = BASE_URL + 'pages/hr/application-overview.php';
        const initialJobId = document.getElementById('jobId').value;

        const jobSelect = document.getElementById('jobSelect');
        const board = document.getElementById('pipelineBoard');
        const loading = document.getElementById('loading');
        const errorMessage = document.getElementById('errorMessage');

        const stages = {
            APPLIED: {
                list: 'appliedList',
                count: 'appliedCount',
                statuses: [<?php echo json_encode(AppConstants::APPLICATION_STATUS['APPLIED']); ?>]
            },
            IN_REVIEW: {
                list: 'reviewList',
                count: 'reviewCount',
                statuses: [<?php echo json_encode(AppConstants::APPLICATION_STATUS['IN_REVIEW']); ?>]
            },
            INTERVIEW_OFFERS: {
                list: 'interviewList',
                count: 'interviewCount',
                statuses: [<?php echo json_encode(AppConstants::APPLICATION_STATUS['INTERVIEW']); ?>, <?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFERED']); ?>]
            },
            OFFER_DECISION: {
                list: 'offerDecisionList',
                count: 'offerDecisionCount',
                statuses: [<?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFER_ACCEPTED']); ?>, <?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFER_REJECTED']); ?>]
            },
            UNSUCCESSFUL: {
                list: 'unsuccessfulList',
                count: 'unsuccessfulCount',
                statuses: [<?php echo json_encode(AppConstants::APPLICATION_STATUS['REJECTED']); ?>, <?php echo json_encode(AppConstants::APPLICATION_STATUS['WITHDRAWN']); ?>]
            },
            HIRED: {
                list: 'hiredList',
                count: 'hiredCount',
                statuses: [<?php echo json_encode(AppConstants::APPLICATION_STATUS['HIRED']); ?>]
            }
        };


        function loadPipeline(jobId = '') {

            loading.classList.remove('d-none');
            board.classList.add('d-none');
            errorMessage.classList.add('d-none');

            fetch(PIPELINE_API_URL + '?job=' + encodeURIComponent(jobId), {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                .then(response => {

                    if (!response.ok) {
                        throw new Error('Failed to retrieve pipeline data. HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(response => {

                    if (!response.success) {
                        throw new Error(response.message || 'Something went wrong.');
                    }


                    const jobs = response.data.jobs || [];
                    const applications = response.data.applications || [];

                    loadJobs(jobs, jobId);

                    displayApplications(applications);

                    document.getElementById('pipelineSub').textContent = (jobSelect.selectedOptions[0]?.dataset.department || '') +
                        ' Department | ' +
                        applications.length +
                        ' applications';
                    document.getElementById('pipelineTitle').textContent = 'Hiring Pipeline : ' + (jobSelect.selectedOptions[0]?.text || 'Unknown Job');
                    loading.classList.add('d-none');
                    board.classList.remove('d-none');

                })
                .catch(error => {

                    loading.classList.add('d-none');
                    errorMessage.textContent = error.message;
                    errorMessage.classList.remove('d-none');

                });
        }

        // load job dropdown
        function loadJobs(jobs, selectedJobId) {

            jobSelect.innerHTML = '';

            if (!jobs.length) {
                jobSelect.innerHTML = '<option value="">No jobs available</option>';
                return;
            }

            jobs.forEach(job => {

                const option = document.createElement('option');

                option.value = job.id;
                option.textContent = job.title;
                option.setAttribute('data-department', job.department_name);

                if (String(job.id) === String(selectedJobId)) {
                    option.selected = true;
                }

                jobSelect.appendChild(option);

            });

            // if no job was selected, select the first job
            if (!selectedJobId) {
                jobSelect.value = jobs[0].id;
            }
        }

        // Display applications
        function displayApplications(applications) {

            // clear previous applicant cards
            Object.values(stages).forEach(stage => {
                document.getElementById(stage.list).innerHTML = '';
            });

            // reset stage counts
            Object.values(stages).forEach(stage => {
                document.getElementById(stage.count).textContent = '0';
            });

            // initialise counts for all stages
            const counts = {};

            Object.keys(stages).forEach(stage => {
                counts[stage] = 0;
            });

            // loop through applications
            applications.forEach(application => {

                // find the matching pipeline column
                const applicationStatus = String(application.current_stage);

                const stage = Object.keys(stages).find(key =>
                    stages[key].statuses.includes(applicationStatus)
                );

                // skip applications without a matching stage
                if (!stage) {
                    console.warn('Unmatched application status:', applicationStatus);
                    return;
                }

                // increase the relevant stage count
                counts[stage]++;

                // create applicant card
                const card = document.createElement('div');
                card.className = 'applicant-card';

                const name = document.createElement('h6');
                name.textContent = application.applicant_name || 'Unknown applicant';

                const email = document.createElement('p');
                email.textContent = application.email || '';

                const date = document.createElement('p');
                date.textContent = 'Applied: ' + (application.applied_at || '');

                // display actual application status
                const status = document.createElement('span');
                status.className = 'badge bg-secondary mb-2';
                status.textContent = applicationStatus.replace(/_/g, ' ');

                const link = document.createElement('a');
                link.className = 'btn btn-sm btn-outline-primary w-100';
                link.textContent = 'View Application';
                link.href = REVIEW_URL + '?id=' + encodeURIComponent(application.id);

                // append elements to applicant card
                card.appendChild(name);
                card.appendChild(email);
                card.appendChild(date);
                card.appendChild(status);
                card.appendChild(link);

                // append card to the correct pipeline column
                document.getElementById(stages[stage].list).appendChild(card);

            });

            // update counts and empty messages
            Object.keys(stages).forEach(stage => {

                const list = document.getElementById(stages[stage].list);

                document.getElementById(stages[stage].count).textContent = counts[stage];

                // display empty message if no applications exist
                if (counts[stage] === 0) {
                    const emptyMessage = document.createElement('p');
                    emptyMessage.className = 'text-secondary text-center small py-3';
                    emptyMessage.textContent = 'No applications';
                    list.appendChild(emptyMessage);
                }

            });

        }

        // when selecting another job
        jobSelect.addEventListener('change', function() {
            loadPipeline(this.value);
        });

        // initial API call
        loadPipeline(initialJobId);

    });
</script>

<?php include '../../includes/layout_end.php'; ?>