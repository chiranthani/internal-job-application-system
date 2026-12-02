
<?php
$applicationId = $_GET['id'] ?? '';

include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<main class="overview-content">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <a id="backToPipeline" class="back-link">
            <i class="fa-solid fa-arrow-left me-1"></i>
            Back to Pipeline
        </a>

        <div class="d-flex gap-3 action-buttons">
            <button type="button"
                class="btn btn-secondary"
                data-bs-toggle="modal"
                data-bs-target="#rejectModal">
                Reject
            </button>

            <button type="button"
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#changeStageModal">
                Change Stage
            </button>
        </div>
    </div>


    <!-- Applicant Overview -->
    <div class="row g-4">

        <!-- Left: Applicant Information -->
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


        <!-- right: Application Documents and History -->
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

                <p class="text-secondary small">
                    Select the new stage for Clark Kent's application.
                </p>

                <div class="mb-3">

                    <label class="form-label">
                        Application Stage
                    </label>

                    <select class="form-select" id="newStage">
                        <?php foreach (AppConstants::APPLICATION_STATUS as $index => $type): ?>
                        <option value="<?= $type ?>"><?= $type ?></option>
                        <?php endforeach; ?>
                    </select>

                </div>

                <div class="mb-3">
                    <label class="form-label">Remark</label>
                    <textarea class="form-control" id="stageRemark" rows="3" placeholder="Enter a remark (optional)"></textarea>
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

                <h5 class="modal-title">
                    Reject Application
                </h5>

                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <div class="modal-body">

                <p class="text-secondary">
                    Are you sure you want to reject Clark Kent's application?
                </p>

                <div class="mb-3">

                    <label class="form-label">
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

    let currentStage = 'Interview';

    document.getElementById('saveStageBtn').addEventListener('click', function () {

        const newStage = document.getElementById('newStage').value;
        const remark = document.getElementById('stageRemark').value;

        if (!newStage) {
            alert('Please select an application stage.');
            return;
        }

        currentStage = newStage;

        document.getElementById('currentStageBadge').textContent =
            newStage.toUpperCase() + ' STAGE';

        bootstrap.Modal.getInstance(
            document.getElementById('changeStageModal')
        ).hide();

        alert('Application stage updated successfully.');

        document.getElementById('stageRemark').value = '';

    });


    // Reject application
    document.getElementById('confirmRejectBtn').addEventListener('click', function () {

        const reason = document.getElementById('rejectionReason').value.trim();

        if (!reason) {
            alert('Please enter a rejection reason.');
            return;
        }

        currentStage = 'Rejected';

        document.getElementById('currentStageBadge').textContent = 'REJECTED STAGE';

        bootstrap.Modal.getInstance(
            document.getElementById('rejectModal')
        ).hide();

        alert('Application rejected successfully.');
        document.getElementById('rejectionReason').value = '';

    });

    const applicationId = <?= json_encode($applicationId) ?>;

    const BASE_URL = <?php echo json_encode(BaseConfig::$BASE_URL); ?>;

    let currentApplication = null;

    // load application overview
    document.addEventListener('DOMContentLoaded', () => {
        loadApplicationOverview();
    });


    async function loadApplicationOverview() {

        try {

            const response = await fetch(
                `${BASE_URL}backend/application-overview.php?application=${encodeURIComponent(applicationId)}`
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to load application.');
            }

            currentApplication = result.data.application;

            renderApplicationDetails(result.data.application);
            renderStageHistory(result.data.history);

            document.getElementById('newStage').value = currentApplication.current_stage || '';

        } catch (error) {
            console.error('Application overview error:', error);
        }

    }


    // render applicant details
    function renderApplicationDetails(application) {

        const applicantName = `${application.first_name} ${application.last_name}`;

        document.getElementById('applicantAvatar').textContent =
            `${application.first_name.charAt(0)}${application.last_name.charAt(0)}`.toUpperCase();

        document.getElementById('applicantName').textContent = applicantName;
        document.getElementById('documentApplicantName').textContent = application.job_title;
        document.getElementById('applicantEmail').textContent = application.email;
        document.getElementById('applicantPhone').textContent = application.phone || 'Not provided';
        document.getElementById('currentPosition').textContent = application.current_position || 'Not available';
        document.getElementById('appliedDate').textContent = formatDate(application.applied_at);
        document.getElementById('interviewDate').textContent =
            application.interview_datetime
                ? formatDate(application.interview_datetime)
                : 'Not scheduled';

        document.getElementById('coverNote').textContent = application.cover_note || 'No cover note provided.';
        document.getElementById('backToPipeline').href = BASE_URL +`pages/hr/applications.php?job_id=${encodeURIComponent(application.job_id)}`;

        updateStageBadge(application.current_stage || 'Not available');

        if (application.cv_file) {

            const resumeLink = document.getElementById('resumeDownload');
            document.getElementById('resumeFileName').textContent = application.cv_file.split('/').pop();
            resumeLink.href = BASE_URL + application.cv_file;
            resumeLink.classList.remove('d-none');

        }

    }


    // update current stage badge
    function updateStageBadge(stage) {
        const badge = document.getElementById('currentStageBadge');
        badge.textContent = stage.replaceAll('_', ' ') + ' Stage';
    }


    function formatDate(date) {

        if (!date) return 'Not available';

        return new Date(date).toLocaleString('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

    }


    // render stage history
    function renderStageHistory(history) {

        const container = document.getElementById('stageHistoryContainer');
        container.innerHTML = '';

        if (!history || history.length === 0) {
            container.innerHTML = '<p class="text-secondary">No stage history available.</p>';
            return;
        }

        console.log('Stage history data:', history);
        history.forEach((item, index) => {

            const historyItem = document.createElement('div');
            historyItem.className = 'history-item';
            const heading = document.createElement('h6');
            heading.className = 'history-stage';

            heading.textContent = item.stage.replaceAll('_', ' ');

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

</script>


<?php include '../../includes/layout_end.php'; ?>
