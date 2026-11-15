<?php
include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<main class="container-fluid px-3 px-md-4 py-4">

    <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/applicant/dashboard.php"
       class="text-secondary text-decoration-none d-inline-block mb-3">
        <i class="fa-solid fa-arrow-left me-1"></i>
        Back to Vacancies
    </a>

    <div id="pageMessage" class="alert d-none" role="alert"></div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 pb-3 border-bottom">
                        <div>
                            <h2 class="fw-semibold mb-1" id="jobTitle">
                                <span class="placeholder-glow"><span class="placeholder col-8"></span></span>
                            </h2>
                            <small class="text-secondary" id="jobMeta">Loading...</small>
                        </div>

                        <div class="text-md-end small text-secondary text-uppercase">
                            <div>Closing date: <span id="closingDate">-</span></div>
                            <div>No of vacancy: <span id="noOfVacancy">-</span></div>
                        </div>

                    </div>

                    <p class="small text-uppercase text-secondary mt-4 mb-2">Description</p>
                    <p class="text-secondary" id="jobDescription" style="max-width: 70ch;">Loading...</p>
                    
                </div>
            </div>
        </div>


        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <div id="appliedBox" class="d-none">
                        <div class="card border-0">
                            <div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="bg-success-subtle text-success rounded-circle 
                                                d-flex align-items-center justify-content-center me-3"
                                        style="width: 45px; height: 45px;">
                                        <i class="fa-solid fa-circle-check fs-5"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-semibold mb-1">Your Application</h5>
                                        <small class="text-muted">Application submitted successfully</small>
                                    </div>
                                </div>

                                <hr class="text-muted opacity-25">

                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="text-muted small fw-medium">Application Status</span>
                                    <span class="badge bg-secondary-subtle text-secondary px-3 py-2"
                                        id="appliedStatus"></span>
                                </div>

                                <div class="alert alert-success border-0 bg-success-subtle rounded-3 mb-4">
                                    <div class="d-flex align-items-start">
                                        <i class="fa-solid fa-info-circle text-success me-2 mt-1"></i>
                                        <p class="mb-0 small text-success-emphasis">
                                            You have already submitted your application for this vacancy.
                                            You can track its progress and view updates in My Applications.
                                        </p>
                                    </div>
                                </div>

                                <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/applicant/my-applications.php"
                                class="btn btn-outline-primary w-100 fw-semibold py-2">
                                    <i class="fa-solid fa-folder-open me-2"></i>
                                    Open My Applications
                                    <i class="fa-solid fa-arrow-right ms-2"></i>
                                </a>

                            </div>
                        </div>
                    </div>


                    <form id="applyForm" novalidate>
                        <h5 class="fw-semibold pb-3 border-bottom mb-3">
                            <i class="fa-regular fa-paper-plane me-2"></i>Apply
                        </h5>
                        <div class="mb-3">
                            <label for="coverNote" class="form-label fw-semibold">Cover Note (Optional)</label>
                            <textarea class="form-control" id="coverNote" name="cover_note" rows="8"></textarea>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold d-block">Select Resume *</label>
                            <input type="file" id="resumeInput" name="resume"
                                   accept=".pdf,application/pdf" class="d-none">
                            <div class="input-group">
                                <span class="input-group-text bg-white text-secondary">
                                    <i class="fa-solid fa-paperclip"></i>
                                </span>
                                <span class="form-control text-secondary text-truncate" id="resumeName">
                                    No file selected
                                </span>
                                <button type="button" class="btn btn-outline-secondary" id="chooseResume">
                                    Choose
                                </button>
                            </div>

                            <div class="form-text">* .pdf only (max 5 MB)</div>
                            <div class="text-danger small mt-1 d-none" id="resumeError"></div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2" id="applyBtn">
                            <span class="spinner-border spinner-border-sm me-2 d-none" id="applySpinner" aria-hidden="true"></span>
                            <span id="applyBtnText">Apply</span>
                        </button>

                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const BASE_URL = <?php echo json_encode(BaseConfig::$BASE_URL); ?>;
    const JOB_API = BASE_URL + 'api/get-job.php';  
    const APPLY_API = BASE_URL + 'api/apply.php';
    const MY_APPLICATIONS_URL = BASE_URL + 'pages/applicant/my-applications.php';
    const MAX_FILE_SIZE = 5 * 1024 * 1024;

    const jobId = new URLSearchParams(window.location.search).get('id');

    const pageMessage = document.getElementById('pageMessage');
    const applyForm = document.getElementById('applyForm');
    const resumeInput = document.getElementById('resumeInput');
    const resumeName = document.getElementById('resumeName');
    const resumeError = document.getElementById('resumeError');
    const applyBtn = document.getElementById('applyBtn');
    const applySpinner = document.getElementById('applySpinner');
    const applyBtnText = document.getElementById('applyBtnText');

    function showMessage(text, type = 'danger') {
        pageMessage.className = `alert alert-${type}`;
        pageMessage.textContent = text;
    }

    function setApplying(on) {
        applyBtn.disabled = on;
        applySpinner.classList.toggle('d-none', !on);
        applyBtnText.textContent = on ? 'Submitting...' : 'Apply';
    }

    function formatDate(value) {
        if (!value) return '-';
        const d = new Date(value);
        return isNaN(d) ? value : d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    async function loadJob() {

        if (!jobId) {
            showMessage('No job selected.');
            return;
        }

        try {
            const response = await fetch(JOB_API + '?id=' + encodeURIComponent(jobId), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to load the job.');
            }
            renderJob(result.data.job);

        } catch (error) {
            console.error('Job details error:', error);
            showMessage(error.message);
            applyForm.classList.add('d-none');
        }
    }


    function renderJob(job) {

        document.getElementById('jobTitle').textContent = job.title + ' | Job Details';
        document.getElementById('jobMeta').textContent =
            [job.department_name + ' Department', job.location, job.employment_type]
            .filter(Boolean).join(' • ');
        document.getElementById('closingDate').textContent = formatDate(job.closing_date);
        document.getElementById('noOfVacancy').textContent = job.no_of_vacancy ?? '-';
        document.getElementById('jobDescription').textContent = job.description || '';

        const appliedBox = document.getElementById('appliedBox');

        if (job.has_applied === true || job.has_applied == 1 || job.application) {
            applyForm.classList.add('d-none');
            appliedBox.classList.remove('d-none');
            document.getElementById('appliedStatus').textContent = job.application?.status || 'Applied';

        } else {
            appliedBox.classList.add('d-none');
            applyForm.classList.remove('d-none');
        }
    }


    document.getElementById('chooseResume').addEventListener('click', function () {
        resumeInput.click();
    });

    resumeInput.addEventListener('change', function () {
        resumeError.classList.add('d-none');
        const file = resumeInput.files[0];

        if (!file) {
            resumeName.textContent = 'No file selected';
            return;
        }
        if (!/\.pdf$/i.test(file.name)) {
            resumeInput.value = '';
            resumeName.textContent = 'No file selected';
            resumeError.textContent = 'Only .pdf files are accepted.';
            resumeError.classList.remove('d-none');
            return;
        }
        if (file.size > MAX_FILE_SIZE) {
            resumeInput.value = '';
            resumeName.textContent = 'No file selected';
            resumeError.textContent = 'The file is larger than 5 MB.';
            resumeError.classList.remove('d-none');
            return;
        }
        resumeName.textContent = file.name;
    });

    applyForm.addEventListener('submit', async function (event) {
        event.preventDefault();
        pageMessage.classList.add('d-none');

        if (!resumeInput.files.length) {
            resumeError.textContent = 'Attach your resume (.pdf) to apply.';
            resumeError.classList.remove('d-none');
            return;
        }

        const formData = new FormData();
        formData.append('job_id', jobId);
        formData.append('cover_note', document.getElementById('coverNote').value.trim());
        formData.append('resume', resumeInput.files[0]);

        setApplying(true);
        try {
            const response = await fetch(APPLY_API, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
                body: formData
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Could not submit your application.');
            }

            showMessage('Application submitted. Taking you to My Applications...', 'success');
            setTimeout(function () { window.location.href = MY_APPLICATIONS_URL; }, 1500);
            return;

        } catch (error) {
            showMessage(error.message || 'Cannot reach the server. Try again.');
        }
        setApplying(false);
    });

    loadJob();
});
</script>

<?php include '../../includes/layout_end.php'; ?>