
<?php
$jobId = $_GET['job_id'] ?? '';

include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';

?>

<main class="container-fluid px-3 px-md-4 py-4">

    <!-- Page heading -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <h3 class="mb-1" id="pipelineTitle">
                Hiring Pipeline: Senior Software Engineer
            </h3>
            <p class="text-secondary mb-0" id="pipelineSubtitle">
                Engineering Department • 8 Applicants total
            </p>
        </div>

        <div>
            <select class="form-select job-select" id="jobSelect">
                <option value="1">JOB-001 Senior Software Engineer</option>
                <option value="2">JOB-002 UI/UX Designer</option>
            </select>
        </div>

    </div>


    <!-- Hiring pipeline -->
    <div class="pipeline-wrapper">

        <div class="pipeline-board" id="job1Pipeline">

            <!-- applied -->
            <div class="pipeline-column">

                <div class="column-header">
                    <h6>New</h6>
                    <span class="column-count">1</span>
                </div>

                <div class="applicant-card">
                    <h6>John Doe</h6>
                    <p class="email">email@work.lk</p>

                    <div class="applicant-divider"></div>

                    <div class="applicant-footer">
                        <span class="applied-date">Applied Sep 28</span>
                        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/application-overview.php" class="details-link">Details →</a>
                    </div>
                </div>

            </div>


            <!-- review -->
            <div class="pipeline-column">

                <div class="column-header">
                    <h6>Review</h6>
                    <span class="column-count">2</span>
                </div>

                <div class="applicant-card">
                    <h6>Diana Prince</h6>
                    <p class="email">email1@work.lk</p>
                    <div class="applicant-divider"></div>
                    <div class="applicant-footer">
                        <span class="applied-date">Applied Sep 18</span>
                        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/application-overview.php" class="details-link">Details →</a>
                    </div>
                </div>

                <div class="applicant-card">
                    <h6>Barry Allen</h6>
                    <p class="email">email3@work.lk</p>
                    <div class="applicant-divider"></div>
                    <div class="applicant-footer">
                        <span class="applied-date">Applied Sep 17</span>
                        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/application-overview.php" class="details-link">Details →</a>
                    </div>
                </div>

            </div>


            <!-- interview -->
            <div class="pipeline-column">

                <div class="column-header">
                    <h6>Interview</h6>
                    <span class="column-count">1</span>
                </div>

                <div class="applicant-card">
                    <h6>Clark Kent</h6>
                    <p class="email">clark.kent@work.lk</p>
                    <span class="status-label status-interview">
                        SCHEDULED
                    </span>
                    <div class="applicant-divider"></div>
                    <div class="applicant-footer">
                        <span class="applied-date">Applied Sep 15</span>
                        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/application-overview.php" class="details-link">Details →</a>
                    </div>
                </div>

            </div>


            <!-- Offer -->
            <div class="pipeline-column">

                <div class="column-header">
                    <h6>Offer</h6>
                    <span class="column-count">1</span>
                </div>

                <div class="applicant-card">
                    <h6>Victor Stone</h6>
                    <p class="email">victor.stone@work.lk</p>
                    <span class="status-label status-offer">
                        RESPOND PENDING
                    </span>
                    <div class="applicant-divider"></div>
                    <div class="applicant-footer">
                        <span class="applied-date">Applied Sep 14</span>
                        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/application-overview.php" class="details-link">Details →</a>
                    </div>
                </div>

            </div>


            <!-- hired -->
            <div class="pipeline-column">

                <div class="column-header">
                    <h6>Hired</h6>
                    <span class="column-count">0</span>
                </div>

                <p class="empty-message">No candidates yet</p>

            </div>


            <!-- Rejected -->
            <div class="pipeline-column">

                <div class="column-header">
                    <h6>Rejected</h6>
                    <span class="column-count">3</span>
                </div>

                <div class="applicant-card">
                    <h6>Lex Luthor</h6>
                    <p class="email">lex.luthor@work.lk</p>

                    <div class="applicant-divider"></div>

                    <div class="applicant-footer">
                        <span class="applied-date">Applied Sep 12</span>
                        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/application-overview.php" class="details-link">Details →</a>
                    </div>
                </div>

                <div class="applicant-card">
                    <h6>James Dew</h6>
                    <p class="email">email10@work.lk</p>

                    <div class="applicant-divider"></div>

                    <div class="applicant-footer">
                        <span class="applied-date">Applied Sep 14</span>
                        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/application-overview.php" class="details-link">Details →</a>
                    </div>
                </div>

                <div class="applicant-card">
                    <h6>Fed Lopuze</h6>
                    <p class="email">email11@work.lk</p>

                    <div class="applicant-divider"></div>

                    <div class="applicant-footer">
                        <span class="applied-date">Applied Sep 14</span>
                        <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/application-overview.php" class="details-link">Details →</a>
                    </div>
                </div>

            </div>
        </div>

    </div>

</main>


<script>
    

    const jobSelect = document.getElementById('jobSelect');

    const jobDetails = {
        1: {
            title: 'Senior Software Engineer',
            department: 'Engineering Department',
            total: 8
        },
        2: {
            title: 'UI/UX Designer',
            department: 'Design Department',
            total: 0
        }
    };

</script>

<?php include '../../includes/layout_end.php'; ?>
