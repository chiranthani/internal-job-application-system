
<?php
$jobId = $_GET['job_id'] ?? '';

include '../../includes/layout_start.php';
include '../../includes/header.php';

?>

<main class="container-fluid px-3 px-md-4 py-4">

    <!-- Page heading -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <h3 class="mb-1">Hiring Pipeline</h3>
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

    <!-- Pipeline board -->
    <div class="row g-3" id="pipelineBoard">
        <input type="hidden" id="jobId" value="<?=(int)$jobId?>" >
        <!-- Applied -->
        <div class="col-12 col-md-6 col-xl">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between">
                    <strong>Applied</strong>
                    <span class="badge bg-secondary" id="appliedCount">0</span>
                </div>
                <div class="card-body bg-light" id="appliedList"></div>
            </div>
        </div>

        <!-- Shortlisted -->
        <div class="col-12 col-md-6 col-xl">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between">
                    <strong>In Review</strong>
                    <span class="badge bg-info" id="shortlistedCount">0</span>
                </div>
                <div class="card-body bg-light" id="shortlistedList"></div>
            </div>
        </div>

        <!-- Interview -->
        <div class="col-12 col-md-6 col-xl">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between">
                    <strong>Interview</strong>
                    <span class="badge bg-warning text-dark" id="interviewCount">0</span>
                </div>
                <div class="card-body bg-light" id="interviewList"></div>
            </div>
        </div>

        <!-- Hired -->
        <div class="col-12 col-md-6 col-xl">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between">
                    <strong>Hired</strong>
                    <span class="badge bg-success" id="hiredCount">0</span>
                </div>
                <div class="card-body bg-light" id="hiredList"></div>
            </div>
        </div>

        <!-- Rejected -->
        <div class="col-12 col-md-6 col-xl">
            <div class="card h-100">
                <div class="card-header bg-light d-flex justify-content-between">
                    <strong>Rejected</strong>
                    <span class="badge bg-danger" id="rejectedCount">0</span>
                </div>
                <div class="card-body bg-light" id="rejectedList"></div>
            </div>
        </div>

    </div>

</main>
<style>
    #pipelineBoard .card {
        border: 1px solid #dee2e6;
        min-height: 350px;
    }

    #pipelineBoard .card-body {
        padding: 12px;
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
    }

    .applicant-card p {
        font-size: 12px;
        color: #6c757d;
        margin-bottom: 8px;
        overflow-wrap: anywhere;
    }
</style>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const app = document.getElementById('pipelineApp');
    const BASE_URL = document.querySelector('meta[name="base-url"]')?.content
        || <?php echo json_encode(BaseConfig::$BASE_URL); ?>;

    const PIPELINE_API_URL = BASE_URL + 'api/pipeline.php';
    const REVIEW_URL = BASE_URL + 'pages/hr/application-review.php';
    const initialJobId = document.getElementById('jobId').value;

    const jobSelect = document.getElementById('jobSelect');
    const board = document.getElementById('pipelineBoard');
    const loading = document.getElementById('loading');
    const errorMessage = document.getElementById('errorMessage');

    const stages = {
        <?php echo json_encode(AppConstants::APPLICATION_STATUS['APPLIED']); ?>: {
            list: 'appliedList',
            count: 'appliedCount'
        },
        <?php echo json_encode(AppConstants::APPLICATION_STATUS['IN_REVIEW']); ?>: {
            list: 'shortlistedList',
            count: 'shortlistedCount'
        },
        <?php echo json_encode(AppConstants::APPLICATION_STATUS['INTERVIEW']); ?>: {
            list: 'interviewList',
            count: 'interviewCount'
        },
        <?php echo json_encode(AppConstants::APPLICATION_STATUS['HIRED']); ?>: {
            list: 'hiredList',
            count: 'hiredCount'
        },
        <?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFERED']); ?>: {
            list: 'rejectedList',
            count: 'rejectedCount'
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
                throw new Error('Failed to retrieve pipeline data.');
            }

            return response.json();
        })
        .then(response => {

            if (!response.success) {
                throw new Error(response.message || 'Something went wrong.');
            }

            loadJobs(response.data.jobs, jobId);

            displayApplications(response.data.applications);

            document.getElementById('pipelineSub').textContent =
                response.data.applications.length + ' applications';

            loading.classList.add('d-none');
            board.classList.remove('d-none');

        })
        .catch(error => {

            loading.classList.add('d-none');

            errorMessage.textContent = error.message;
            errorMessage.classList.remove('d-none');

        });
    }


    // Load job dropdown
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

            if (String(job.id) === String(selectedJobId)) {
                option.selected = true;
            }

            jobSelect.appendChild(option);

        });

        // If no job was selected, select the first job
        if (!selectedJobId) {
            jobSelect.value = jobs[0].id;
        }
    }


    // Display applications
    function displayApplications(applications) {

        // Clear previous applications
        Object.values(stages).forEach(stage => {
            document.getElementById(stage.list).innerHTML = '';
        });

        // Reset counts
        Object.values(stages).forEach(stage => {
            document.getElementById(stage.count).textContent = '0';
        });

        const counts = {};

        Object.keys(stages).forEach(stage => {
            counts[stage] = 0;
        });

        // Loop through applications
        applications.forEach(application => {

            const stage = Object.keys(stages).find(item =>
                item.toLowerCase() === String(application.stage).toLowerCase()
            );

            if (!stage) {
                return;
            }

            counts[stage]++;

            const card = document.createElement('div');
            card.className = 'applicant-card';

            const name = document.createElement('h6');
            name.textContent = application.applicant_name || 'Unknown applicant';

            const email = document.createElement('p');
            email.textContent = application.email || '';

            const date = document.createElement('p');
            date.textContent = 'Applied: ' + (application.applied_at || '');

            const link = document.createElement('a');
            link.className = 'btn btn-sm btn-outline-primary w-100';
            link.textContent = 'View Application';

            link.href = REVIEW_URL + '?id=' + encodeURIComponent(application.id);

            card.appendChild(name);
            card.appendChild(email);
            card.appendChild(date);
            card.appendChild(link);

            document.getElementById(stages[stage].list).appendChild(card);

        });

        // Update counts and empty messages
        Object.keys(stages).forEach(stage => {

            const list = document.getElementById(stages[stage].list);

            document.getElementById(stages[stage].count).textContent =
                counts[stage];

            if (counts[stage] === 0) {

                const emptyMessage = document.createElement('p');

                emptyMessage.className =
                    'text-secondary text-center small py-3';

                emptyMessage.textContent = 'No applications';

                list.appendChild(emptyMessage);
            }

        });
    }


    // When selecting another job
    jobSelect.addEventListener('change', function () {

        loadPipeline(this.value);

    });


    // Initial API call
    loadPipeline(initialJobId);

});

</script>

<?php include '../../includes/layout_end.php'; ?>
