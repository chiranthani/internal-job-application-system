
<?php
$applicationId = $_GET['application'] ?? '';

include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<main class="overview-content">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/applications.php" class="back-link">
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
                <div class="profile-avatar">CK</div>

                <h4 class="applicant-name">Clark Kent</h4>

                <span class="stage-badge" id="currentStageBadge">INTERVIEW STAGE</span>

                <div class="profile-divider"></div>
                <div class="profile-info">
                    <div class="info-item">
                        <span class="info-label">Email</span>
                        <div class="info-value">
                            clark.kent@work.lk
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Phone</span>
                        <div class="info-value">
                            71 019 2007
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Position Applied</span>
                        <div class="info-value">
                            Senior Software Engineer
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Applied Date</span>
                        <div class="info-value">
                            Sep 15, 2026
                        </div>
                    </div>

                    <div class="info-item mb-0">
                        <span class="info-label">Interview</span>
                        <div class="info-value">
                            Oct 25, 2026, 9:00 AM
                        </div>
                    </div>

                </div>

            </div>

        </div>


        <!-- Right: Application Documents and History -->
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

                            <h5 class="document-heading">CLARK KENT</h5>

                            <p class="department-text mb-0">Current Department: Engineering</p>


                            <!-- Resume -->
                            <div class="resume-file">

                                <div class="resume-file-info">
                                    <i class="fa fa-file"></i>

                                    <span>Clark_Kent_Resume.pdf</span>
                                </div>

                                <a href="../../assets/resumes/Resume1.pdf"
                                download="Clark_Kent_Resume.pdf"
                                class="download-link"
                                title="Download Resume">

                                    <i class="fa fa-download"></i>

                                </a>

                            </div>

                            <div class="mt-4">

                                <p class="cover-note-label">COVER NOTE</p>

                                <p class="cover-note">
                                    I am applying because my current work has given me a solid base for this role,
                                    and I would like to take on more responsibility. I have worked closely with
                                    this team over the past few years and would like to bring that experience
                                    to this position.
                                </p>

                            </div>
                        </div>
                    </div>


                    <div class="tab-pane fade" id="history" role="tabpanel">

                        <div class="p-3">
                            <h5 class="mb-4">Application Stage History</h5>

                            <div class="history-item">
                                <h6 class="history-stage">
                                    Interview
                                    <span class="badge bg-primary ms-2">Current</span>
                                </h6>

                                <p class="history-date">
                                    October 20, 2026 • 10:30 AM
                                </p>

                                <p class="history-remark">
                                    Candidate shortlisted for technical interview.
                                </p>

                            </div>


                            <div class="history-item">

                                <h6 class="history-stage">
                                    Shortlisted
                                </h6>

                                <p class="history-date">
                                    October 10, 2026 • 2:15 PM
                                </p>

                                <p class="history-remark">
                                    Application reviewed and shortlisted by HR.
                                </p>

                            </div>


                            <div class="history-item">

                                <h6 class="history-stage">
                                    New
                                </h6>

                                <p class="history-date">
                                    September 15, 2026 • 9:00 AM
                                </p>

                                <p class="history-remark">
                                    Candidate submitted the job application.
                                </p>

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

</script>


<?php include '../../includes/layout_end.php'; ?>
