<?php

require_once __DIR__ . '/../../config/baseConfig.php';

include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<main class="container-fluid px-3 px-md-4 py-4">

    <h3 class="fw-semibold mb-1">My Applications</h3>
    <p class="text-secondary mb-4">Keep track of your applications and next steps.</p>

    <div id="pageMessage" class="alert d-none" role="alert"></div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card dashboard-stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="stat-label small text-uppercase text-secondary">Total Applications</span>
                        <i class="fa-regular fa-file stat-icon text-secondary"></i>
                    </div>
                    <p class="stat-value fs-2 fw-semibold mb-0 mt-2" id="statTotal">-</p>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card dashboard-stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="stat-label small text-uppercase text-secondary">Pending Review</span>
                        <i class="fa-regular fa-calendar stat-icon text-secondary"></i>
                    </div>
                    <p class="stat-value fs-2 fw-semibold mb-0 mt-2" id="statPending">-</p>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card dashboard-stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="stat-label small text-uppercase text-secondary">Interviews Scheduled</span>
                        <i class="fa-regular fa-calendar stat-icon text-secondary"></i>
                    </div>
                    <p class="stat-value fs-2 fw-semibold mb-0 mt-2" id="statInterviews">-</p>
                </div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card dashboard-stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="stat-label small text-uppercase text-secondary">Offers Pending</span>
                        <i class="fa-regular fa-clipboard stat-icon text-secondary"></i>
                    </div>
                    <p class="stat-value fs-2 fw-semibold mb-0 mt-2" id="statOffers">-</p>
                </div>
            </div>
        </div>

    </div>

    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
        <h5 class="fw-semibold mb-0">List of Application</h5>
        <input type="search" class="form-control" style="max-width: 260px;" id="searchInput"
            placeholder="Search application..." aria-label="Search applications">
    </div>

    <div id="applicationList" aria-live="polite">
        <div class="text-center text-secondary py-5">
            <div class="spinner-border spinner-border-sm me-2" role="status"></div>
            Loading your applications...
        </div>
    </div>

</main>

<!-- modal -->
<div class="modal fade" id="respondModal" tabindex="-1" aria-labelledby="respondTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="respondForm" novalidate>
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-semibold" id="respondTitle">Respond to Job Offer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <p class="small text-secondary pb-3 border-bottom">
                    Position: <strong id="respondJobTitle">Loading...</strong>
                </p>
                <div id="respondError" class="alert alert-danger d-none" role="alert"></div>

                <input type="radio" class="btn-check" name="response"
                    id="respAccept" value="<?php echo AppConstants::OFFER_RESPONSE['ACCEPTED']; ?>" autocomplete="off">

                <label class="btn btn-outline-primary text-start w-100 p-3 mb-2" for="respAccept">
                    <strong class="d-block">Accept the offer</strong>
                    <span class="d-block small">HR will be told you want the role.</span>
                </label>

                <input type="radio" class="btn-check" name="response"
                    id="respDecline" value="<?php echo AppConstants::OFFER_RESPONSE['REJECTED']; ?>" autocomplete="off">

                <label class="btn btn-outline-secondary text-start w-100 p-3 mb-2" for="respDecline">
                    <strong class="d-block">Decline the offer</strong>
                    <span class="d-block small">HR will be told you do not want the role.</span>
                </label>
            </div>

            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" id="respondSubmit">
    
                    Submit
                </button>
            </div>

        </form>
    </div>
</div>
<script>
    const BASE_URL = <?php echo json_encode(BaseConfig::$BASE_URL); ?>;
    const LIST_API = BASE_URL + 'backend/my-applications.php';
    const RESPOND_API = BASE_URL + 'backend/respond-to-job-offer.php';
    const APPLICATION_STATUS = <?= json_encode(AppConstants::APPLICATION_STATUS) ?>;

    document.addEventListener('DOMContentLoaded', function() {

        let applications = [];
        let respondingId = null;
        let messageTimer;
        let searchTimer;

        const listEl = document.getElementById('applicationList');
        const messageEl = document.getElementById('pageMessage');
        const searchInput = document.getElementById('searchInput');
        const respondModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('respondModal'));

        function elementDisplay(tag, className, text) {
            const node = document.createElement(tag);
            if (className) node.className = className;
            if (text !== undefined) node.textContent = text;
            return node;
        }

        function formatDate(value, time = false) {
            const date = new Date(String(value).replace(' ', 'T'));

            if (isNaN(date.getTime())) {
                return String(value ?? '-');
            }

            const options = {
                month: 'short',
                day: 'numeric',
                year: 'numeric'
            };

            if (time) {
                options.hour = '2-digit';
                options.minute = '2-digit';
                options.hour12 = true;
            }

            return date.toLocaleString('en-US', options);
        }

        function showMessage(text, type = 'danger') {
            clearTimeout(messageTimer);
            messageEl.className = 'alert alert-' + type;
            messageEl.textContent = text;

            messageTimer = setTimeout(function() {
                messageEl.classList.add('d-none');
            }, 5000);
        }

        const BADGE_CLASSES = {
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['APPLIED']); ?>: 'stage-badge',
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['IN_REVIEW']); ?>: 'stage-badge',
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['WITHDRAWN']); ?>: 'stage-badge',
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['INTERVIEW']); ?>: 'status-label status-interview mb-0',
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFERED']); ?>: 'badge bg-success-subtle text-success',
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['HIRED']); ?>: 'badge text-bg-success',
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['REJECTED']); ?>: 'badge bg-danger-subtle text-danger',
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFER_REJECTED']); ?>: 'badge bg-success-subtle text-success',
            <?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFER_ACCEPTED']); ?>: 'badge bg-secondary-subtle text-secondary'
        };


        function statusBadge(stage, label) {

            const badgeClass = BADGE_CLASSES[stage] || 'stage-badge';
            const badgeText = stage === <?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFERED']); ?> ?
                'Pending Respond' :
                label;

            return elementDisplay(
                'span',
                badgeClass + ' text-uppercase',
                badgeText
            );
        }


        function renderStats(stats) {
            document.getElementById('statTotal').textContent = stats.total;
            document.getElementById('statPending').textContent = stats.pending_review;
            document.getElementById('statInterviews').textContent = stats.interviews_scheduled;
            document.getElementById('statOffers').textContent = stats.offers_pending;
        }


        function buildCard(app) {

            const isOffered = app.stage === <?php echo json_encode(AppConstants::APPLICATION_STATUS['OFFERED']); ?>;

            const isInterview = app.stage === <?php echo json_encode(AppConstants::APPLICATION_STATUS['INTERVIEW']); ?>;

            const respondButton = isOffered ?
                `<button type="button" class="btn btn-outline-secondary btn-sm"
                        onclick="openRespond(${app.id})">
                        Respond
                </button>` :
                '';

            const badge = statusBadge(app.stage, app.stage_label, app.offer_response);

            let interviewHTML = '';
            if (isInterview && app.interview_datetime) {

                const interviewDate = new Date(app.interview_datetime.replace(' ', 'T'));
                const now = new Date();
                const isFuture = interviewDate >= now;
                const interviewColor = isFuture ? 'text-success' : 'text-danger';
                const interviewIcon = isFuture ? 'fa-calendar-check' : 'fa-calendar-xmark';

                interviewHTML = `
                    <div class="small ${interviewColor} fw-semibold mt-2">
                        <i class="fa-solid ${interviewIcon} me-1"></i>
                        Interview: ${formatDate(app.interview_datetime,true)}
                    </div>
                `;
            }
            let historyHTML = '';

            if (app.history && app.history.length > 0) {
                app.history.forEach(function(h) {

                    historyHTML += `
                        <div class="history-item">
                            <div class="history-stage">${h.stage_label}</div>
                            <div class="history-date">
                                ${formatDate(h.changed_at)}, by ${h.changed_by}
                            </div>
                            ${h.remark ? `<p class="history-remark">${h.remark}</p>` : ''}
                        </div>
                    `;
                });

            } else {
                historyHTML = '<p class="text-secondary small mb-0">No history available.</p>';
            }

            // return the application card
            return `
                <div class="card rounded-4 mb-3">
                    <div class="card-body p-4">

                        <div class="d-flex flex-column flex-md-row
                                    justify-content-between align-items-md-center gap-3">

                            <div>
                                <h6 class="fw-semibold mb-1">${app.job_title}</h6>

                                <div class="small text-secondary mb-2">
                                    Applied on ${formatDate(app.applied_at)}
                                </div>

                                ${interviewHTML}

                                <span class="badge bg-primary-subtle text-primary-emphasis">
                                    ${app.employment_type || '-'}
                                </span>
                            </div>

                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                ${badge.outerHTML}

                                ${respondButton}

                                <button type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#details-${app.id}">
                                    View Details
                                </button>
                            </div>

                        </div>

                        <div class="collapse mt-3 pt-3 border-top" id="details-${app.id}">
                            ${historyHTML}
                        </div>

                    </div>
                </div>
            `;
        }


        function renderList() {

            const query = searchInput.value.trim().toLowerCase();
            const shown = applications.filter(function(app) {
                return !query || app.job_title.toLowerCase().includes(query);
            });

            listEl.replaceChildren();

            if (shown.length === 0) {
                const empty = elementDisplay('div', 'text-center text-secondary py-5');
                empty.appendChild(elementDisplay('i', 'fa-regular fa-folder-open fs-2 mb-2 d-block'));
                empty.appendChild(document.createTextNode(
                    query ? 'No applications match your search.' : 'You have not applied for any job yet.'));
                listEl.appendChild(empty);
                return;
            }

            shown.forEach(function(app) {
                listEl.innerHTML += buildCard(app);
            });
        }

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(renderList, 200);
        });

        async function loadApplications() {

            try {

                const response = await fetch(LIST_API, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to load your applications.');
                }

                applications = result.data.applications || [];
                renderStats(result.data.stats);
                renderList();

            } catch (error) {

                console.error('My applications error:', error);

                listEl.replaceChildren();
                const box = elementDisplay('div', 'text-center text-danger py-5');
                box.appendChild(elementDisplay('p', 'mb-2',
                    error.name === 'TypeError' ? 'Cannot reach the server. Try again.' : error.message));
                listEl.appendChild(box);
            }
        }

        function openRespond(applicationId) {
            console.log('openRespond called with applicationId:', applicationId);
            const app = applications.find(function(item) {
                return String(item.id) === String(applicationId);
            });

            if (!app || app.stage !== APPLICATION_STATUS['OFFERED']) {
                return;
            }

            respondingId = app.id;

            document.getElementById('respondJobTitle').textContent = app.job_title;
            document.getElementById('respondError').classList.add('d-none');
            document.getElementById('respondError').textContent = '';

            document.querySelectorAll('input[name="response"]').forEach(function(input) {
                input.checked = false;
            });

            const submitButton = document.getElementById('respondSubmit');
            submitButton.disabled = false;
            submitButton.textContent = 'Submit';

            respondModal.show();
        }

        window.openRespond = openRespond;


        document.getElementById('respondForm').addEventListener('submit', async function(event) {
            event.preventDefault();

            const selectedResponse = document.querySelector('input[name="response"]:checked');
            const errorEl = document.getElementById('respondError');
            const submitButton = document.getElementById('respondSubmit');

            errorEl.classList.add('d-none');
            errorEl.textContent = '';

            if (!respondingId) {
                errorEl.textContent = 'Invalid application selected.';
                errorEl.classList.remove('d-none');
                return;
            }

            if (!selectedResponse) {
                errorEl.textContent = 'Please select Accept or Decline.';
                errorEl.classList.remove('d-none');
                return;
            }

            const responseValue = selectedResponse.value;

            submitButton.disabled = true;
            submitButton.textContent = 'Submitting...';

            try {
                const response = await fetch(RESPOND_API, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        application_id: respondingId,
                        response: responseValue
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to submit your response.');
                }

                respondModal.hide();
                showMessage(result.message || 'Your response has been submitted successfully.', 'success');

                respondingId = null;

                await loadApplications();

            } catch (error) {
                console.error('Job offer response error:', error);

                errorEl.textContent = error.message || 'Something went wrong. Please try again.';
                errorEl.classList.remove('d-none');

            } finally {
                submitButton.disabled = false;
                submitButton.textContent = 'Submit';
            }
        });

        loadApplications();
    });
</script>
<?php include '../../includes/layout_end.php'; ?>