<?php
include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';
?>

<main class="container-fluid px-3 px-md-4 py-4">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-semibold mb-1">Employees</h3>
            <p class="text-muted mb-0">Manage employee records and information.</p>
        </div>

        <a href="<?= BaseConfig::$BASE_URL ?>pages/hr/employee-import.php"
            class="btn btn-primary">
            <i class="fa-solid fa-file-import me-2"></i>Import CSV
        </a>
    </div>

    <div id="pageMessage" class="alert d-none" role="alert"></div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <label class="form-label">Department</label>
            <select class="form-select" id="departmentFilter">
                <option value="0">All Departments</option>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Status</label>
            <select class="form-select" id="statusFilter">
                <option value="all">All Statuses</option>
                <option value="<?php echo(AppConstants::ACTIVE_STATUS);?>"><?php echo(AppConstants::ACTIVE_STATUS);?></option>
                <option value="<?php echo(AppConstants::INACTIVE_STATUS);?>"><?php echo(AppConstants::INACTIVE_STATUS);?></option>
            </select>
        </div>

        <div class="col-md-4 d-flex align-items-end">
            <button type="button" class="btn btn-outline-secondary w-100" id="resetFilters">
                <i class="fa-solid fa-rotate-left me-2"></i>Reset Filters
            </button>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone No</th>
                            <th>Join Date</th>
                            <th>Current Position</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="employeeTableBody">
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                Loading employees...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mt-3">
                <small class="text-muted" id="paginationInfo"></small>
                <nav>
                    <ul class="pagination pagination-sm mb-0" id="pagination"></ul>
                </nav>
            </div>
        </div>
    </div>
    </div>
</main>
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const BASE_URL = <?php echo json_encode(BaseConfig::$BASE_URL); ?>;

        const API_URL = BASE_URL + 'backend/employee-list.php';

        const tableBody = document.getElementById('employeeTableBody');
        const departmentFilter = document.getElementById('departmentFilter');
        const statusFilter = document.getElementById('statusFilter');
        const pagination = document.getElementById('pagination');

        let currentPage = 1;
        const perPage = 10;

        function escapeHtml(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML;
        }

        function showMessage(message, type = 'success') {
            const element = document.getElementById('pageMessage');

            element.className = `alert alert-${type}`;
            element.textContent = message;

            setTimeout(() => {
                element.classList.add('d-none');
            }, 5000);
        }

        function getStatusBadge(status) {
            return Number(status) === 1 ?
                '<span class="badge bg-success-subtle text-success">Active</span>' :
                '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>';
        }

        async function loadEmployees() {

            tableBody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-4">
                    <div class="spinner-border spinner-border-sm text-primary"></div>
                    <span class="ms-2">Loading employees...</span>
                </td>
            </tr>
        `;

            try {
                const params = new URLSearchParams({
                    page: currentPage,
                    limit: perPage,
                    department_id: departmentFilter.value,
                    status: statusFilter.value
                });

                const response = await fetch(`${API_URL}?${params}`, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    }
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to load employees.');
                }

                const employees = result.data.employees || [];
                const pageData = result.data.pagination;

                renderEmployees(employees);
                renderPagination(pageData);

            } catch (error) {
                console.error(error);

                tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-danger py-4">
                        ${escapeHtml(error.message)}
                    </td>
                </tr>
            `;
            }
        }

        function renderEmployees(employees) {

            if (employees.length === 0) {
                tableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted py-5">
                        <i class="fa-solid fa-users fa-2x mb-3"></i>
                        <p class="mb-0">No employees found.</p>
                    </td>
                </tr>
            `;
                return;
            }

            tableBody.innerHTML = employees.map(employee => {

                const fullName = `${employee.first_name} ${employee.last_name}`;

                return `
                <tr>
                    <td>
                        <div class="fw-semibold">EMP:${escapeHtml(employee.id)} - ${escapeHtml(fullName)}</div>
                    </td>
                    <td>${escapeHtml(employee.email)}</td>
                    <td>${escapeHtml(employee.phone_no)}</td>
                    <td>${escapeHtml(employee.join_date || '-')}</td>
                    <td>${escapeHtml(employee.position_name || '-')}</td>
                    <td>${escapeHtml(employee.department_name || '-')}</td>
                    <td>${getStatusBadge(employee.status)}</td>
                    <td class="text-end text-nowrap">
                        <a href="${BASE_URL}pages/hr/employee-edit.php?id=${encodeURIComponent(employee.id)}"
                           class="btn btn-sm btn-outline-primary"
                           title="Edit Employee">
                            <i class="fa-solid fa-pen"></i>
                        </a>

                        <button type="button"
                            class="btn btn-sm btn-outline-warning reset-password-btn"
                            data-id="${Number(employee.id)}"
                            title="Reset Password">
                            <i class="fa-solid fa-key"></i>
                        </button>

                        <button type="button"
                            class="btn btn-sm btn-outline-${Number(employee.status) === 1 ? 'danger' : 'success'} toggle-status-btn"
                            data-id="${Number(employee.id)}"
                            data-status="${Number(employee.status)}"
                            title="${Number(employee.status) === 1 ? 'Deactivate' : 'Activate'}">
                            <i class="fa-solid fa-${Number(employee.status) === 1 ? 'ban' : 'check'}"></i>
                        </button>

                    </td>
                </tr>
            `;
            }).join('');
        }

        function renderPagination(data) {

            const totalPages = Number(data.total_pages);
            const current = Number(data.current_page);
            const totalRecords = Number(data.total_records);

            document.getElementById('paginationInfo').textContent =
                `Showing ${totalRecords === 0 ? 0 : ((current - 1) * perPage) + 1} to ${Math.min(current * perPage, totalRecords)} of ${totalRecords} employees`;

            pagination.innerHTML = '';

            if (totalPages <= 1) {
                return;
            }

            function addPage(label, page, disabled = false, active = false) {
                const li = document.createElement('li');
                const button = document.createElement('button');

                li.className = `page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}`;
                button.type = 'button';
                button.className = 'page-link';
                button.textContent = label;
                button.disabled = disabled;

                button.addEventListener('click', function() {
                    currentPage = page;
                    loadEmployees();
                });

                li.appendChild(button);
                pagination.appendChild(li);
            }

            addPage('Previous', current - 1, current === 1);

            for (let page = 1; page <= totalPages; page++) {
                if (
                    page === 1 ||
                    page === totalPages ||
                    Math.abs(page - current) <= 2
                ) {
                    addPage(String(page), page, false, page === current);
                }
            }

            addPage('Next', current + 1, current === totalPages);
        }

        async function loadDepartments() {
            try {
                const response = await fetch(
                    BASE_URL + 'backend/departments.php', {
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                );

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to load departments.');
                }

                const departments = result.data.departments || [];

                departmentFilter.innerHTML = `
                <option value="0">All Departments</option>
                ${departments.map(department => `
                    <option value="${Number(department.id)}"> ${escapeHtml(department.name)}</option>
                `).join('')}
            `;

            } catch (error) {
                console.error('Department loading error:', error);
            }
        }

        departmentFilter.addEventListener('change', function() {
            currentPage = 1;
            loadEmployees();
        });

        statusFilter.addEventListener('change', function() {
            currentPage = 1;
            loadEmployees();
        });

        document.getElementById('resetFilters').addEventListener('click', function() {
            departmentFilter.value = '0';
            statusFilter.value = 'all';
            currentPage = 1;
            loadEmployees();
        });

        tableBody.addEventListener('click', async function(event) {
            const toggleButton = event.target.closest('.toggle-status-btn');
            const resetButton = event.target.closest('.reset-password-btn');

            if (toggleButton) {
                const id = toggleButton.dataset.id;
                const status = Number(toggleButton.dataset.status);
                const action = status === 1 ? 'deactivate' : 'activate';

                if (!confirm(`Are you sure you want to ${action} this employee?`)) {
                    return;
                }

                await updateEmployeeAction(
                    'backend/employee-toggle-status.php',
                    id,
                    `Employee ${action}d successfully.`, {
                        status: status === 1 ? 0 : 1
                    }
                );
            }
            if (resetButton) {
                const id = resetButton.dataset.id;

                if (!confirm('Are you sure you want to reset this employee password?')) {
                    return;
                }

                await updateEmployeeAction(
                    'backend/employee-reset-password.php',
                    id,
                    'Password reset successfully. The temporary password was emailed.'
                );
            }
        });

        async function updateEmployeeAction(endpoint, id, successMessage, extraData = {}) {

            try {
                const response = await fetch(BASE_URL + endpoint, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        id: Number(id),
                        ...extraData
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to complete the action.');
                }

                showMessage(result.message || successMessage);
                loadEmployees();

            } catch (error) {
                showMessage(error.message, 'danger');
            }
        }

        async function init() {
            await loadDepartments();
            await loadEmployees();
        }

        init();

    });
</script>

<?php include '../../includes/layout_end.php'; ?>