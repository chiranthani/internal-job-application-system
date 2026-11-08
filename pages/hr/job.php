
<?php include '../../includes/layout_start.php'; ?>
<?php include '../../includes/header.php'; ?>

<?php
$jobId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = $jobId !== null && $jobId !== false && $jobId > 0;
?>

<main class="container-fluid bg-light min-vh-100 px-3 px-md-4 py-4">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-semibold text-dark mb-1"><?= $isEdit ? 'Edit Job Vacancy' : 'Post Job Vacancy'; ?></h3>
            <p class="text-secondary mb-0"> Draft, finalize and configure job submission requirements.</p>
        </div>
        <a href="<?= BaseConfig::$BASE_URL; ?>pages/hr/jobs.php" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-2"></i>
            Back to Listings
        </a>
    </div>


    <div id="formMessage" class="alert d-none" role="alert"></div>

    <form id="jobForm" novalidate>
        <input type="hidden" id="jobId" value="<?= $isEdit ? (int)$jobId : ''; ?>" >

        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="fw-semibold text-dark pb-3 mb-4 border-bottom">
                            <i class="fa-solid fa-briefcase me-2 text-primary"></i>
                            Job Details
                        </h5>

                        <div class="mb-4">
                            <label for="title" class="form-label fw-medium">
                                Job Title <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="title" name="title" placeholder="Enter job title" maxlength="150" required>
                            <div class="invalid-feedback">
                                Please enter a job title.
                            </div>
                        </div>

          
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label for="department_id" class="form-label fw-medium">
                                    Department <span class="text-danger">*</span>
                                </label>
                                <select
                                    class="form-select"
                                    id="department_id"
                                    name="department_id"
                                    required
                                >
                                    <option value="">Loading departments...</option>
                                </select>
                                <div class="invalid-feedback">
                                    Please select a department.
                                </div>

                            </div>

                            <div class="col-12 col-md-6">
                                <label for="location" class="form-label fw-medium">
                                    Location
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="location"
                                    name="location"
                                    placeholder="Automatically loaded from department"
                                    readonly
                                >
                                <div class="form-text">
                                    Automatically populated based on the selected department.
                                </div>
                            </div>
                        </div>

  
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-medium">
                                    Employment Type <span class="text-danger">*</span>
                                </label>

                                <div class="d-flex flex-wrap gap-3 pt-2">

                                    <?php foreach (AppConstants::EMPLOYMENT_TYPES as $index => $type): ?>
                                        <div class="form-check">
                                            <input
                                                class="form-check-input"
                                                type="radio"
                                                name="employment_type"
                                                id="employment_type_<?= $index; ?>"
                                                value="<?= htmlspecialchars($type); ?>"
                                                <?= $index === 0 ? 'checked' : ''; ?>
                                            >
                                            <label
                                                class="form-check-label"
                                                for="employment_type_<?= $index; ?>"
                                            >
                                                <?= htmlspecialchars($type); ?>
                                            </label>

                                        </div>

                                    <?php endforeach; ?>

                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="no_of_vacancy" class="form-label fw-medium">
                                    No. of Vacancies <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="number"
                                    class="form-control"
                                    id="no_of_vacancy"
                                    name="no_of_vacancy"
                                    min="1"
                                    step="1"
                                    value="1"
                                >
                                <div class="invalid-feedback">
                                    Enter at least one vacancy.
                                </div>

                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="description" class="form-label fw-medium">
                                Job Description
                            </label>
                            <textarea
                                class="form-control"
                                id="description"
                                name="description"
                                rows="9"
                                placeholder="Enter job responsibilities, requirements and qualifications..."
                            ></textarea>
                            <div class="invalid-feedback">
                                Please enter the job description.
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="fw-semibold text-dark pb-3 mb-4 border-bottom">
                            <i class="fa-solid fa-gear me-2 text-primary"></i>
                            Posting Configuration
                        </h5>

                        <div class="mb-4">
                            <label for="closing_date" class="form-label fw-medium">
                                Application Deadline <span class="text-danger">*</span>
                            </label>
                            <input
                                type="date"
                                class="form-control"
                                id="closing_date"
                                name="closing_date"
                                min="<?php echo date('Y-m-d'); ?>"
                            >
                            <div class="invalid-feedback">
                                Please select a valid application deadline.
                            </div>

                            <div class="form-text">
                                Applicants cannot submit applications after this date.
                            </div>
                        </div>

                        <button
                            type="button"
                            class="btn btn-primary w-100 py-2 mb-3"
                            id="publishButton"
                        >
                            <i class="fa-solid fa-paper-plane me-2"></i>
                            <?= $isEdit ? 'Update & Publish' : 'Publish Job Listing'; ?>
                        </button>


                        <button
                            type="button"
                            class="btn btn-outline-secondary w-100 py-2"
                            id="draftButton"
                        >
                            <i class="fa-regular fa-floppy-disk me-2"></i>
                            Save Draft
                        </button>

                        <p class="text-secondary small mt-3 mb-0">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            Published jobs will be visible to eligible applicants.
                            Draft jobs will not be visible to applicants.
                        </p>

                    </div>
                </div>
            </div>
        </div>
    </form>
</main>

<script>

const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '<?= BaseConfig::$BASE_URL; ?>';
const JOB_STATUS = {
    DRAFT: <?php echo json_encode(AppConstants::JOB_STATUS_DRAFT); ?>,
    PUBLISHED: <?php echo json_encode(AppConstants::JOB_STATUS_PUBLISHED); ?>
};

const JOB_ID = document.getElementById('jobId').value;

const API = {
    departments: BASE_URL + 'api/departments.php',
    getJob: BASE_URL + 'api/get-job.php',
    saveJob: BASE_URL + 'api/save-job.php'
};

const form = document.getElementById('jobForm');
const formMessage = document.getElementById('formMessage');

const publishButton = document.getElementById('publishButton');
const draftButton = document.getElementById('draftButton');

const departmentSelect = document.getElementById('department_id');
const locationInput = document.getElementById('location');

let isSaving = false;


function showMessage(message, type = 'danger') {

    formMessage.className = `alert alert-${type}`;
    formMessage.textContent = message;

    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

function hideMessage() {
    formMessage.classList.add('d-none');
}


// API functions
async function fetchApi(url, options = {}) {

    const response = await fetch(url, {
        ...options,
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            ...(options.body ? {
                'Content-Type': 'application/json'
            } : {}),
            ...options.headers
        }
    });

    let result;
    try {
        result = await response.json();
    } catch (error) {
        throw new Error('Invalid server response. Please try again.');
    }

    if (!response.ok || !result.success) {
        throw new Error(result.message || 'Something went wrong.');
    }
    return result.data;
}


async function loadDepartments(selectedDepartment = '') {
    departmentSelect.innerHTML ='<option value="">Loading departments...</option>';

    departmentSelect.disabled = true;
    try {

        const data = await fetchApi(API.departments);

        departmentSelect.innerHTML ='<option value="">Select department</option>';

        (data.departments || []).forEach(department => {

            const option = document.createElement('option');
            option.value = department.id;
            option.textContent = department.name;

            option.dataset.location = department.location || '';

            if (String(department.id) === String(selectedDepartment)) {
                option.selected = true;
            }

            departmentSelect.appendChild(option);
        });

        departmentSelect.disabled = false;

        updateDepartmentLocation();

    } catch (error) {

        departmentSelect.innerHTML ='<option value="">Unable to load departments</option>';
        departmentSelect.disabled = true;
        locationInput.value = '';
        showMessage(error.message);
    }
}


function updateDepartmentLocation() {

    const selectedOption =
        departmentSelect.options[departmentSelect.selectedIndex];

    locationInput.value = selectedOption?.dataset.location || '';
}


departmentSelect.addEventListener('change', function () {
    updateDepartmentLocation();
    departmentSelect.classList.remove('is-invalid');

});


async function loadJob() {

    if (!JOB_ID) return;
    try {

        const data = await fetchApi(
            API.getJob + '?id=' + encodeURIComponent(JOB_ID)
        );

        const job = data.job;

        document.getElementById('title').value = job.title || '';
        document.getElementById('description').value = job.description || '';
        document.getElementById('no_of_vacancy').value = job.no_of_vacancy ?? 1;
        document.getElementById('closing_date').value = job.closing_date || '';

        const employmentRadio = Array.from(
            document.querySelectorAll('input[name="employment_type"]')
        ).find(radio => radio.value === job.employment_type);

        if (employmentRadio) {
            employmentRadio.checked = true;
        }

        await loadDepartments(job.department_id);

    } catch (error) {

        showMessage(error.message);
    }
}

// Form Validation

function clearValidation() {
    form.querySelectorAll('.is-invalid').forEach(element => {
        element.classList.remove('is-invalid');
    });
}


function validateForm(isPublish) {
    clearValidation();
    if (!isPublish) {
        return true;
    }

    let isValid = true;
    const requiredFields = [
        'title',
        'department_id',
        'no_of_vacancy',
        'description',
        'closing_date'
    ];

    requiredFields.forEach(fieldId => {

        const field = document.getElementById(fieldId);
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        }
    });

    const vacancies = document.getElementById('no_of_vacancy');

    if (!Number.isInteger(Number(vacancies.value)) || Number(vacancies.value) < 1) {

        vacancies.classList.add('is-invalid');
        isValid = false;
    }

    const employmentType = document.querySelector(
        'input[name="employment_type"]:checked'
    );

    if (!employmentType) {
        isValid = false;
    }

    if (!isValid) {
        showMessage('Please complete all required fields correctly.');
    }

    return isValid;
}


// save Job (new / edit)

async function saveJob(isPublish) {

    if (isSaving) return;

    hideMessage();
    if (!validateForm(isPublish)) return;

    const employmentType = document.querySelector(
        'input[name="employment_type"]:checked'
    );

    const payload = {
        id: JOB_ID || null,
        title: document.getElementById('title').value.trim(),
        description: document.getElementById('description').value.trim(),
        employment_type: employmentType?.value || '',
        closing_date: document.getElementById('closing_date').value,
        no_of_vacancy: document.getElementById('no_of_vacancy').value,
        status: isPublish ? JOB_STATUS.PUBLISHED : JOB_STATUS.DRAFT,
        department_id: departmentSelect.value
    };

    try {

        isSaving = true;
        publishButton.disabled = true;
        draftButton.disabled = true;
        const activeButton = isPublish
            ? publishButton
            : draftButton;

        activeButton.innerHTML = `
            <span class="spinner-border spinner-border-sm me-2"></span>
            Saving...
        `;

        const data = await fetchApi(API.saveJob, {
            method: 'POST',
            body: JSON.stringify(payload)
        });

        showMessage(data.message || 'Job vacancy saved successfully.','success');

        setTimeout(() => {
            window.location.href =
                BASE_URL + 'pages/hr/jobs.php';

        }, 1000);

    } catch (error) {
        showMessage(error.message);

    } finally {

        isSaving = false;
        publishButton.disabled = false;
        draftButton.disabled = false;
        publishButton.innerHTML =
            '<i class="fa-solid fa-paper-plane me-2"></i>' +
            (JOB_ID ? 'Update & Publish' : 'Publish Job Listing');

        draftButton.innerHTML =
            '<i class="fa-regular fa-floppy-disk me-2"></i>Save Draft';
    }
}

// button events
publishButton.addEventListener('click', () => {
    saveJob(true);
});

draftButton.addEventListener('click', () => {
    saveJob(false);
});


document.addEventListener('DOMContentLoaded', async () => {

    if (JOB_ID) {
        await loadJob();
    } else {
        await loadDepartments();
    }

});
</script>

<?php include '../../includes/layout_end.php'; ?>
