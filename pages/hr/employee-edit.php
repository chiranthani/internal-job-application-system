<?php

include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../includes/header.php';

require_once '../../config/db.php';
require_once '../../config/constants.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT *
    FROM employees
    WHERE id = :id
      AND employee_type = :employee_type
    LIMIT 1
");

$stmt->execute([':id' => $id,':employee_type' => AppConstants::ROLE_APPLICANT]);

$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    echo '<div class="container py-4"><div class="alert alert-danger">Employee not found.</div></div>';
    include '../../includes/layout_end.php';
    exit;
}

$departments = $pdo->query("SELECT id, name
    FROM departments
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

$positions = $pdo->prepare("SELECT id, position_name
    FROM positions
    WHERE department_id = :department_id
    ORDER BY position_name
");

$positions->execute([':department_id' => $employee['department_id']]);

$employeePositions = $positions->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="container-fluid px-3 px-md-4 py-4">

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-semibold mb-1">Edit Employee</h3>
             <p class="text-muted mb-0">Update employee information.</p>
        </div>
        <a href="<?= BaseConfig::$BASE_URL; ?>pages/hr/employees.php" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-2"></i>
            Back to Listings
        </a>
    </div>

    <div id="pageMessage" class="alert d-none"></div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form id="employeeForm">

                <input type="hidden" id="employeeId" value="<?= (int)$employee['id'] ?>">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Employee ID</label>
                        <input type="text" class="form-control"
                               value="<?= htmlspecialchars($employee['id']) ?>"
                               disabled>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control"
                               id="email"
                               value="<?= htmlspecialchars($employee['email']) ?>"
                               readonly>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">First Name</label>
                        <input type="text" class="form-control"
                               id="firstName"
                               value="<?= htmlspecialchars($employee['first_name']) ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Last Name</label>
                        <input type="text" class="form-control"
                               id="lastName"
                               value="<?= htmlspecialchars($employee['last_name']) ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Join Date</label>
                        <input type="date" class="form-control"
                               id="joinDate"
                               value="<?= htmlspecialchars($employee['join_date'] ?? '') ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select class="form-select" id="departmentId" required>
                            <?php foreach ($departments as $department): ?>
                                <option
                                    value="<?= (int)$department['id'] ?>"
                                    <?= (int)$department['id'] === (int)$employee['department_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($department['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Position</label>
                        <select class="form-select" id="positionId" required>
                            <?php foreach ($employeePositions as $position): ?>
                                <option
                                    value="<?= (int)$position['id'] ?>"
                                    <?= (int)$position['id'] === (int)$employee['current_position'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($position['position_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary" id="saveButton">
                        Save Changes
                    </button>

                    <a href="<?= BaseConfig::$BASE_URL ?>pages/hr/employees.php"
                       class="btn btn-outline-secondary">
                        Cancel
                    </a>
                </div>

            </form>

        </div>
    </div>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const BASE_URL = <?= json_encode(BaseConfig::$BASE_URL) ?>;

    const form = document.getElementById('employeeForm');
    const saveButton = document.getElementById('saveButton');

    document.getElementById('departmentId').addEventListener('change', async function () {

        const departmentId = this.value;
        const positionSelect = document.getElementById('positionId');

        positionSelect.innerHTML = '<option value="">Loading positions...</option>';

        try {
            const response = await fetch(
                BASE_URL + 'backend/positions.php?department_id=' + encodeURIComponent(departmentId),
                {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                }
            );

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to load positions.');
            }

            positionSelect.innerHTML = '<option value="">Select Position</option>';

            (result.data.positions || []).forEach(position => {
                const option = document.createElement('option');
                option.value = position.id;
                option.textContent = position.position_name;
                positionSelect.appendChild(option);
            });

        } catch (error) {
            positionSelect.innerHTML = '<option value="">Unable to load positions</option>';
            showMessage(error.message, 'danger');
        }
    });

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        saveButton.disabled = true;

        try {
            const response = await fetch(BASE_URL + 'backend/employee-update.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    id: Number(document.getElementById('employeeId').value),
                    first_name: document.getElementById('firstName').value.trim(),
                    last_name: document.getElementById('lastName').value.trim(),
                    join_date: document.getElementById('joinDate').value,
                    department_id: Number(document.getElementById('departmentId').value),
                    position_id: Number(document.getElementById('positionId').value)
                })
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to update employee.');
            }

            showMessage(result.data.message || 'Employee updated successfully.', 'success');

        } catch (error) {
            showMessage(error.message, 'danger');
        } finally {
            saveButton.disabled = false;
        }
    });

    function showMessage(message, type) {
        const element = document.getElementById('pageMessage');
        element.className = `alert alert-${type}`;
        element.textContent = message;
    }

});
</script>

<?php include '../../includes/layout_end.php'; ?>