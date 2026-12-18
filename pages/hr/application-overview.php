<?php
$applicationId = $_GET['id'] ?? '';

include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<main class="overview-content">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <a id="backToPipeline" class="back-link" href="#">
            <i class="fa-solid fa-arrow-left me-1"></i>
            Back to Pipeline
        </a>

        <div class="d-flex gap-3 action-buttons">

            <button type="button"
                class="btn btn-secondary"
                id="openRejectModalBtn"
                data-bs-toggle="modal"
                data-bs-target="#rejectModal">
                Reject
            </button>

            <button type="button"
                class="btn btn-primary"
                id="openChangeStageModalBtn"
                data-bs-toggle="modal"
                data-bs-target="#changeStageModal">
                Change Stage
            </button>

        </div>

    </div>

    <div class="row g-4">

        <div class="col-12 col-lg-4 col-xl-3">

            <div class="overview-card profile-card">

                <div class="profile-avatar" id="applicantAvatar">--</div>

                <h4 class="applicant-name" id="applicantName">Loading...</h4>

                <span class="stage-badge" id="currentStageBadge">
                    Loading...
                </span>

                <div class="profile-divider"></div>

                <div class="profile-info">

                    <div class="info-item">
                        <span class="info-label">Email</span>
                        <div class="info-value" id="applicantEmail"></div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Phone</span>
                        <div class="info-value" id="applicantPhone"></div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Current Position</span>
                        <div class="info-value" id="currentPosition"></div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Applied Date</span>
                        <div class="info-value" id="appliedDate"></div>
                    </div>

                    <div class="info-item mb-0">
                        <span class="info-label">Interview</span>
                        <div class="info-value" id="interviewDate"></div>
                    </div>

                </div>

            </div>

        </div>

        <div class="col-12 col-lg-8 col-xl-9">

            <div class="overview-card">

                <ul class="nav nav-tabs" id="applicationTabs" role="tablist">

                    <li class="nav-item" role="presentation">

                        <button class="nav-link active"
                            id="documents-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#documents"
                            type="button"
                            role="tab">
                            Resume & Cover Letter
                        </button>

                    </li>

                    <li class="nav-item" role="presentation">

                        <button class="nav-link"
                            id="history-tab"
                            data-bs-toggle="tab"
                            data-bs-target="#history"
                            type="button"
                            role="tab">
                            Stage History Log
                        </button>

                    </li>

                </ul>

                <div class="tab-content">

                    <div class="tab-pane fade show active"
                        id="documents"
                        role="tabpanel">

                        <div class="document-card">

                            <h5 class="document-heading" id="documentApplicantName">
                                Loading...
                            </h5>

                            <p class="department-text mb-0" id="departmentName"></p>

                            <div class="resume-file">

                                <div class="resume-file-info">
                                    <i class="fa fa-file"></i>
                                    <span id="resumeFileName">No resume uploaded</span>
                                </div>

                                <a href="#"
                                    id="resumeDownload"
                                    class="download-link d-none"
                                    title="Download Resume">
                                    <i class="fa fa-download"></i>
                                </a>

                            </div>

                            <div class="mt-4">

                                <p class="cover-note-label">COVER NOTE</p>

                                <p class="cover-note" id="coverNote">
                                    No cover note provided.
                                </p>

                            </div>

                        </div>

                    </div>

                    <div class="tab-pane fade" id="history" role="tabpanel">

                        <div class="p-3">

                            <h5 class="mb-4">Application Stage History</h5>

                            <div id="stageHistoryContainer">
                                <p class="text-secondary">Loading stage history...</p>
                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</main>


<!-- Change Stage Modal -->

<div class="modal fade" id="changeStageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Change Application Stage</h5>

                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">
                <p class="text-secondary small" id="changeStageDescription">
                    Select the next stage for this application.
                </p>

                <div id="stageError" class="alert alert-danger d-none"></div>

                <div class="mb-3">
                    <label for="newStage" class="form-label"> Application Stage </label>
                    <select class="form-select" id="newStage">
                        <option value="" disabled>Select application stage</option>
                       <?php foreach (AppConstants::APPLICATION_STATUS as $key => $value): ?>
                           <option value="<?= $key ?>" data-label="<?= $value ?>"><?= $value ?></option>
                       <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3 d-none" id="interviewDateTimeContainer">
                    <label for="interviewDateTime" class="form-label">
                        Interview Date & Time <span class="text-danger">*</span>
                    </label>
                    <input
                        type="datetime-local"
                        class="form-control"
                        id="interviewDateTime"
                        min="<?php echo date('Y-m-d\TH:i'); ?>"
                    >
                </div>

                <div class="mb-3">
                    <label for="stageRemark" class="form-label">Remark</label>
                    <textarea class="form-control"
                        id="stageRemark"
                        rows="3"
                        placeholder="Enter a remark (optional)"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button"
                    class="btn btn-light"
                    data-bs-dismiss="modal">
                    Cancel
                </button>

                <button type="button"
                    class="btn btn-primary"
                    id="saveStageBtn">
                    Update Stage
                </button>
            </div>
        </div>
    </div>
</div>


<!-- Reject Application Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reject Application</h5>
                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>
            </div>
            <div class="modal-body">
                <p class="text-secondary" id="rejectDescription">
                    Are you sure you want to reject this application?
                </p>
                <div id="rejectError" class="alert alert-danger d-none"></div>
                <div class="mb-3">
                    <label for="rejectionReason" class="form-label">
                        Rejection Reason
                    </label>
                    <textarea class="form-control"
                        id="rejectionReason"
                        rows="3"
                        placeholder="Enter rejection reason"></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button"
                    class="btn btn-light"
                    data-bs-dismiss="modal">
                    Cancel
                </button>
                <button type="button"
                    class="btn btn-danger"
                    id="confirmRejectBtn">
                    Reject Application
                </button>
            </div>

        </div>

    </div>

</div>


<script>

    const applicationId = <?= json_encode($applicationId) ?>;
    const BASE_URL = <?= json_encode(BaseConfig::$BASE_URL) ?>;

    const APPLICATION_STATUS = <?= json_encode(AppConstants::APPLICATION_STATUS) ?>;
    const STAGE_TRANSITIONS = <?= json_encode(AppConstants::APPLICATION_STAGE_TRANSITIONS) ?>;
    let TERMINAL_STAGES = <?= json_encode(AppConstants::TERMINAL_APPLICATION_STAGES) ?>;

    let currentApplication = null;
    const interviewContainer = document.getElementById('interviewDateTimeContainer');
    const interviewInput = document.getElementById('interviewDateTime');
    const stageSelect = document.getElementById('newStage');

    document.addEventListener('DOMContentLoaded', () => {

        loadApplicationOverview();
        

        document.getElementById('saveStageBtn').addEventListener('click', updateApplicationStage);
        document.getElementById('confirmRejectBtn').addEventListener('click', rejectApplication);

        document.getElementById('changeStageModal').addEventListener('show.bs.modal', () => {

        clearError('stageError');
            document.getElementById('stageRemark').value = '';

                if (currentApplication) {
                    updateAvailableStages(currentApplication.current_stage);
                }

            });

            document.getElementById('rejectModal')
            .addEventListener('show.bs.modal', () => {
                clearError('rejectError');
                document.getElementById('rejectionReason').value = '';

            });

            stageSelect.addEventListener('change', function () {
               
                const selectedOption = this.options[stageSelect.selectedIndex];

                const newStage = selectedOption.dataset.label;

                if (newStage === APPLICATION_STATUS['INTERVIEW']) {
                    interviewContainer.classList.remove('d-none');
                    interviewInput.required = true;
                } else {
                    interviewContainer.classList.add('d-none');
                    interviewInput.required = false;
                }
            });
    
        });


    async function loadApplicationOverview() {
        if (!applicationId) {
            showPageError('Application ID is missing.');
            return;
        }

        try {

            const response = await fetch(
                `${BASE_URL}backend/application-overview.php?application=${encodeURIComponent(applicationId)}`
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to load application.');
            }

            currentApplication = result.data.application;

            renderApplicationDetails(currentApplication);
            renderStageHistory(result.data.history);

        } catch (error) {
            console.error('Application overview error:', error);
            showPageError(error.message);
        }

    }

    function renderApplicationDetails(application) {

        const applicantName = `${application.first_name || ''} ${application.last_name || ''}`.trim();

        const firstName = application.first_name || '';
        const lastName = application.last_name || '';

        document.getElementById('applicantAvatar').textContent =
            `${firstName.charAt(0)}${lastName.charAt(0)}`.toUpperCase() || '--';

        document.getElementById('applicantName').textContent = applicantName || 'Not available';
        document.getElementById('documentApplicantName').textContent = application.job_title || 'Not available';
        document.getElementById('applicantEmail').textContent = application.email || 'Not available';
        document.getElementById('applicantPhone').textContent = application.phone || 'Not provided';
        document.getElementById('currentPosition').textContent = application.current_position || 'Not available';
        document.getElementById('appliedDate').textContent = formatDate(application.applied_at);
        document.getElementById('interviewDate').textContent =
            application.interview_datetime
                ? formatDate(application.interview_datetime)
                : 'Not scheduled';

               
        document.getElementById('interviewDateTime').value = application.interview_datetime || '';

        document.getElementById('coverNote').textContent = application.cover_note || 'No cover note provided.';

        document.getElementById('backToPipeline').href =
            BASE_URL + `pages/hr/applications.php?job_id=${encodeURIComponent(application.job_id)}`;

        document.getElementById('rejectDescription').textContent =
            `Are you sure you want to reject ${applicantName || 'this applicant'}'s application?`;

        updateStageBadge(application.current_stage || 'Not available');
        updateAvailableStages(application.current_stage);

        const resumeLink = document.getElementById('resumeDownload');
        const resumeFileName = document.getElementById('resumeFileName');

        if (application.cv_file) {

            resumeFileName.textContent = application.cv_file.split('/').pop();
            resumeLink.href = BASE_URL + application.cv_file;
            resumeLink.classList.remove('d-none');

        } else {

            resumeFileName.textContent = 'No resume uploaded';
            resumeLink.href = '#';
            resumeLink.classList.add('d-none');

        }

        const currentStage = getApplicationStageKey(application.current_stage,true);
        const allowedStages = STAGE_TRANSITIONS[currentStage] || [];

        const hasNextStage = allowedStages.some(stage => stage !== APPLICATION_STATUS['REJECTED']);
        const isTerminalStage = TERMINAL_STAGES.includes(currentStage);

        document.getElementById('openChangeStageModalBtn').disabled = isTerminalStage || !hasNextStage;

        let TERMINAL_STAGES_FOR_REJECT = new Set([
            ...TERMINAL_STAGES,
            getApplicationStageKey(APPLICATION_STATUS['OFFER_REJECTED'], true),
            getApplicationStageKey(APPLICATION_STATUS['OFFER_ACCEPTED'], true)
        ]);
        const isTerminalRejectStage = TERMINAL_STAGES_FOR_REJECT.has(currentStage);
        document.getElementById('openRejectModalBtn').disabled = isTerminalRejectStage;

    }

    function getApplicationStageKey(stage, isKey = true) {
        if (!stage) return null;

        const key = Object.keys(APPLICATION_STATUS).find(
            key => key === stage || APPLICATION_STATUS[key] === stage
        );

        if (!key) return null;

        return isKey ? key : APPLICATION_STATUS[key];
    }

    function updateStageBadge(stage) {
        const badge = document.getElementById('currentStageBadge');
        const stageLabel = APPLICATION_STATUS[stage] || stage;
        badge.textContent = `${stageLabel} Stage`;
    }


    function updateAvailableStages(currentStage) {

        const saveButton = document.getElementById('saveStageBtn');
        const currentStageKey = getApplicationStageKey(currentStage);
        stageSelect.innerHTML = '';

        const placeholder = document.createElement('option');

        placeholder.value = '';
        placeholder.textContent = 'Select application stage';
        placeholder.disabled = true;
        placeholder.selected = true;

        stageSelect.appendChild(placeholder);

        const allowedStages = (STAGE_TRANSITIONS[currentStageKey] || [])
            .filter(stage => stage !== APPLICATION_STATUS['REJECTED']);

        allowedStages.forEach(stage => {
            const option = document.createElement('option');
            const stage_data_attribute = getApplicationStageKey(stage,false);

            option.value = stage;
            option.textContent = APPLICATION_STATUS[stage] || stage;
            option.setAttribute('data-label', stage_data_attribute);
            stageSelect.appendChild(option);

        });

        if (allowedStages.length === 0) {

            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'No further stages available';

            stageSelect.appendChild(option);
            saveButton.disabled = true;

        } else {
            saveButton.disabled = false;
        }

        interviewContainer.classList.add('d-none');
        interviewInput.required = false;

    }


    function formatDate(date) {

        if (!date) {
            return 'Not available';
        }

        const parsedDate = new Date(date);

        if (Number.isNaN(parsedDate.getTime())) {
            return 'Not available';
        }

        return parsedDate.toLocaleString('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

    }


    function renderStageHistory(history) {

        const container = document.getElementById('stageHistoryContainer');
        container.innerHTML = '';

        if (!history || history.length === 0) {
            container.innerHTML = '<p class="text-secondary">No stage history available.</p>';
            return;
        }


        history.forEach((item, index) => {

            const historyItem = document.createElement('div');
            historyItem.className = 'history-item';
            const heading = document.createElement('h6');
            heading.className = 'history-stage';

            const stage = item.stage || 'Not available';
            heading.textContent = APPLICATION_STATUS[stage] || stage.replaceAll('_', ' ');

            if (index === 0) {

                const currentBadge = document.createElement('span');
                currentBadge.className = 'badge bg-primary ms-2';
                currentBadge.textContent = 'Current';
                heading.appendChild(currentBadge);

            }

            const date = document.createElement('p');
            date.className = 'history-date';
            date.textContent = formatDate(item.changed_at);

            const remark = document.createElement('p');
            remark.className = 'history-remark';
            remark.textContent = item.remark || 'No remark provided.';

            const changedBy = document.createElement('p');

            changedBy.className = 'text-secondary small';
            changedBy.textContent = item.first_name
                ? `Updated by ${item.first_name} ${item.last_name}`
                : 'Updated by HR';

            historyItem.append(heading, date, remark, changedBy);
            container.appendChild(historyItem);

        });

    }


    async function updateApplicationStage() {
        const selectedOption = stageSelect.options[stageSelect.selectedIndex];

        const newStageKey = selectedOption.value;
        const newStage = selectedOption.dataset.label;

        const currentStageKey = getApplicationStageKey(currentApplication.current_stage,true);

        const remark = document.getElementById('stageRemark').value.trim();
        const interviewDateTime = document.getElementById('interviewDateTime').value;

        const saveButton = document.getElementById('saveStageBtn');

        clearError('stageError');

        if (!newStageKey) {
            showError('stageError', 'Please select an application stage.');
            return;
        }

        if (!currentApplication || !currentApplication.current_stage) {
            showError('stageError', 'Application details are not available.');
            return;
        }

        if (!isValidStageTransition(currentStageKey, newStageKey)) {
            showError('stageError', 'This stage transition is not allowed.');
            return;
        }

        if (newStage === APPLICATION_STATUS['INTERVIEW'] && !interviewDateTime) {
            showError('stageError', 'Please select the interview date and time.');
            return;
        }

        saveButton.disabled = true;
        saveButton.textContent = 'Updating...';

        try {

            const response = await fetch(
                `${BASE_URL}backend/update-application-stage.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        application_id: applicationId,
                        new_stage: newStage,
                        remark: remark,
                        interview_datetime: interviewDateTime || null
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to update application stage.');
            }

            bootstrap.Modal.getOrCreateInstance(
                document.getElementById('changeStageModal')
            ).hide();

            await loadApplicationOverview();

            document.getElementById('stageRemark').value = '';

        } catch (error) {

            showError('stageError', error.message);

        } finally {

            saveButton.disabled = false;
            saveButton.textContent = 'Update Stage';

        }
    }

    async function rejectApplication() {

        const reason = document.getElementById('rejectionReason').value.trim();

        const rejectButton = document.getElementById('confirmRejectBtn');
        clearError('rejectError');

        if (!reason) {
            showError('rejectError', 'Please enter a rejection reason.');
            return;
        }

        if (!currentApplication || !currentApplication.current_stage) {
            showError('rejectError', 'Application details are not available.');
            return;
        }

        if (!isValidStageTransition(currentApplication.current_stage, APPLICATION_STATUS['REJECTED'])) {
            showError('rejectError', 'This application cannot be rejected at its current stage.');
            return;
        }

        rejectButton.disabled = true;
        rejectButton.textContent = 'Rejecting...';

        try {

            const response = await fetch(
                `${BASE_URL}backend/reject-application.php`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        application_id: applicationId,
                        reason: reason
                    })
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to reject application.');
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('rejectModal')).hide();

            await loadApplicationOverview();
            document.getElementById('rejectionReason').value = '';

        } catch (error) {

            console.error('Reject application error:', error);
            showError('rejectError', error.message);

        } finally {

            rejectButton.disabled = false;
            rejectButton.textContent = 'Reject Application';

        }
    }

    function isValidStageTransition(currentStage, newStage) {
        const allowedStages = STAGE_TRANSITIONS[currentStage] || [];
        return allowedStages.includes(newStage);

    }


    function showError(elementId, message) {
        const errorElement = document.getElementById(elementId);
        errorElement.textContent = message;
        errorElement.classList.remove('d-none');

    }


    function clearError(elementId) {
        const errorElement = document.getElementById(elementId);
        errorElement.textContent = '';
        errorElement.classList.add('d-none');

    }

    function showPageError(message) {
        const container = document.getElementById('stageHistoryContainer');
        container.innerHTML = '';
        const error = document.createElement('div');
        error.className = 'alert alert-danger';
        error.textContent = message;
        container.appendChild(error);

    }

</script>


<?php include '../../includes/layout_end.php'; ?>
