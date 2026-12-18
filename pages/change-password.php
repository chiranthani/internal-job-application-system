<?php
include '../includes/layout_start.php';
require '../permission-check.php';
include '../includes/header.php';
?>

<main class="container-fluid px-3 px-md-4 py-4">
    <div class="mb-4">
        <h3 class="fw-semibold mb-1">Change password</h3>
        <p class="text-secondary mb-0">Update the password for your account.</p>
    </div>

    <div class="d-flex justify-content-center">
        <div class="card border-0 shadow-sm rounded-3  w-100" style="max-width: 640px;">
            <div class="card-body p-3 p-md-4">
                <div id="passwordMessage" class="alert d-none" role="alert" aria-live="polite"></div>

                <form id="changePasswordForm">
                    <div class="mb-3">
                        <label for="currentPassword" class="form-label">Current password</label>
                        <input
                            type="password"
                            class="form-control"
                            id="currentPassword"
                            name="current_password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label for="newPassword" class="form-label">New password</label>
                        <input
                            type="password"
                            class="form-control"
                            id="newPassword"
                            name="new_password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >
                        <div class="form-text">Use at least 8 characters.</div>
                    </div>

                    <div class="mb-4">
                        <label for="confirmPassword" class="form-label">Re-enter new password</label>
                        <input
                            type="password"
                            class="form-control"
                            id="confirmPassword"
                            name="confirm_password"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >
                    </div>

                    <button type="submit" class="btn btn-primary" id="changePasswordButton">
                        Change password
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const BASE_URL = <?php echo json_encode(BaseConfig::$BASE_URL); ?>;
    const form = document.getElementById('changePasswordForm');
    const message = document.getElementById('passwordMessage');
    const submitButton = document.getElementById('changePasswordButton');
    const newPassword = document.getElementById('newPassword');
    const confirmPassword = document.getElementById('confirmPassword');

     const API_URL = BASE_URL + 'backend/change-password.php';

    function showMessage(text, isSuccess) {
        message.textContent = text;
        message.className = 'alert ' + (isSuccess ? 'alert-success' : 'alert-danger');
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        message.classList.add('d-none');

        if (newPassword.value !== confirmPassword.value) {
            showMessage('The new passwords do not match.', false);
            return;
        }

        submitButton.disabled = true;

        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    current_password: form.elements.current_password.value,
                    new_password: newPassword.value
                })
            });
            const result = await response.json();

            showMessage(
                result.message || 'Unable to change your password.',
                response.ok && result.success === true
            );

            if (response.ok && result.success === true) {
                form.reset();
            }
        } catch (error) {
            console.error('Change password request failed:', error);
            showMessage('Unable to contact the server. Please try again.', false);
        } finally {
            submitButton.disabled = false;
        }
    });
});
</script>

<?php include '../includes/layout_end.php'; ?>
