<?php
include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<main class="container-fluid px-3 px-md-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-semibold mb-1">Import Employees</h3>
            <p class="text-muted mb-0">Upload a CSV file to import eligible employees.</p>
        </div>

        <a href="<?= BaseConfig::$BASE_URL ?>pages/hr/employees.php"
           class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-2"></i>Back
        </a>
    </div>

    <div id="pageMessage" class="alert d-none"></div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
             <h5 class="fw-semibold mb-3">CSV File Upload</h5>
            <div class="d-flex gap-5">
                <p class="text-muted">
                    Only employees who have completed at least one year of service
                    will be imported.
                </p>
                <a href="<?= BaseConfig::$BASE_URL ?>assets/files/employee-import-template.csv"
                class="btn btn-sm btn-outline-primary mb-4">
                    <i class="fa-solid fa-download me-2"></i>Download CSV Template
                </a>
            </div>

            <form id="employeeImportForm" enctype="multipart/form-data">
                <div class="d-flex justify-content-between align-items-end gap-3 mb-3">
                    <div class="flex-grow-1">
                        <label for="csvFile" class="form-label fw-semibold">
                            Select CSV File
                        </label>
                        <input type="file"
                            class="form-control"
                            id="csvFile"
                            name="csv_file"
                            accept=".csv"
                            required>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary" id="importButton">
                           <i class="fa-solid fa-file-import me-2"></i>Import Employees
                        </button>
                    </div>
                </div>
            </form>

            <div id="importResults" class="mt-4 d-none"></div>

        </div>
    </div>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const BASE_URL = <?= json_encode(BaseConfig::$BASE_URL) ?>;

    const form = document.getElementById('employeeImportForm');
    const button = document.getElementById('importButton');
    const results = document.getElementById('importResults');
    const message = document.getElementById('pageMessage');

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        const file = document.getElementById('csvFile').files[0];

        if (!file) {
            showMessage('Please select a CSV file.', 'danger');
            return;
        }

        if (!file.name.toLowerCase().endsWith('.csv')) {
            showMessage('Please select a CSV file.', 'danger');
            return;
        }

        const formData = new FormData(form);

        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Importing...';

        results.classList.add('d-none');

        try {
            const response = await fetch(
                BASE_URL + 'backend/employee-import.php',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData,
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to import employees.');
            }

            const data = result.data;

            showMessage(data.message || 'Import completed.', 'success');

            results.classList.remove('d-none');

            const successCount = Number(data.success_count || 0);
            const skippedCount = Number(data.skipped_count || 0);
            const failedCount = Number(data.failed_count || 0);
            const emailSuccessCount = Number(data.email_success_count || 0);
            const emailFailedCount = Number(data.email_failed_count || 0);

            const skippedRows = data.skipped_rows || [];
            const failedRows = data.failed_rows || [];

            results.innerHTML = `
                <div class="card border-0 shadow-sm mt-3">

                    <div class="card-header bg-light">
                        <h6 class="fw-semibold mb-0">
                            <i class="fas fa-file-import me-2"></i>
                            Employee Import Summary
                        </h6>
                    </div>

                    <div class="card-body">
                    
                        <!-- Import Summary -->
                        <div class="row g-3 mb-4">

                            <div class="col-md-4 col-sm-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-success mb-2">
                                        <i class="fas fa-check-circle fa-lg"></i>
                                    </div>
                                    <h4 class="fw-bold text-success mb-1">
                                        ${successCount}
                                    </h4>
                                    <small class="text-muted">Successfully Imported</small>
                                </div>
                            </div>

                            <div class="col-md-4 col-sm-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-warning mb-2">
                                        <i class="fas fa-forward fa-lg"></i>
                                    </div>
                                    <h4 class="fw-bold text-warning mb-1">
                                        ${skippedCount}
                                    </h4>
                                    <small class="text-muted">Skipped Records</small>
                                </div>
                            </div>

                            <div class="col-md-4 col-sm-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="text-danger mb-2">
                                        <i class="fas fa-exclamation-circle fa-lg"></i>
                                    </div>
                                    <h4 class="fw-bold text-danger mb-1">
                                        ${failedCount}
                                    </h4>
                                    <small class="text-muted">Failed Records</small>
                                </div>
                            </div>

                        </div>

                        <!-- Email Summary -->
                        <h6 class="fw-semibold mb-3">
                            <i class="fas fa-envelope me-2"></i>
                            Email Delivery Summary
                        </h6>

                        <div class="row g-3 mb-4">

                            <div class="col-md-6">
                                <div class="alert alert-success mb-0">
                                    <i class="fas fa-check-circle me-2"></i>
                                    Emails Sent:
                                    <strong>${emailSuccessCount}</strong>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="alert alert-danger mb-0">
                                    <i class="fas fa-times-circle me-2"></i>
                                    Email Failures:
                                    <strong>${emailFailedCount}</strong>
                                </div>
                            </div>

                        </div>

                        <!-- Skipped Records -->
                        ${skippedRows.length ? `
                            <h6 class="fw-semibold mt-4 mb-2">
                                <i class="fas fa-forward me-2 text-warning"></i>
                                Skipped Records
                            </h6>

                            <div class="table-responsive mb-4">
                                <table class="table table-sm table-bordered table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 100px;">CSV Row</th>
                                            <th>Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${skippedRows.map(row => `
                                            <tr>
                                                <td>${Number(row.row)}</td>
                                                <td>${escapeHtml(row.reason)}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        ` : ''}

                        <!-- Failed Records -->
                        ${failedRows.length ? `
                            <h6 class="fw-semibold mt-4 mb-2">
                                <i class="fas fa-exclamation-circle me-2 text-danger"></i>
                                Failed Records
                            </h6>

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 100px;">CSV Row</th>
                                            <th>Reason</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${failedRows.map(row => `
                                            <tr>
                                                <td>${Number(row.row)}</td>
                                                <td>${escapeHtml(row.reason)}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        ` : ''}

                        ${successCount > 0 && skippedCount === 0 && failedCount === 0
                            ? `
                                <div class="alert alert-success mb-0 mt-3">
                                    <i class="fas fa-check-circle me-2"></i>
                                    All employee records were imported successfully.
                                </div>
                            `
                            : ''
                        }

                        ${successCount === 0
                            ? `
                                <div class="alert alert-warning mb-0 mt-3">
                                    No employee records were imported.
                                    Please check the CSV records and try again.
                                </div>
                            `
                            : ''
                        }

                    </div>
                </div>
            `;


            form.reset();

        } catch (error) {
            showMessage(error.message, 'danger');
        } finally {
            button.disabled = false;
            button.innerHTML = '<i class="fa-solid fa-file-import me-2"></i>Import Employees';
        }
    });

    function showMessage(text, type) {
        message.className = `alert alert-${type}`;
        message.textContent = text;
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

});
</script>

<?php include '../../includes/layout_end.php'; ?>