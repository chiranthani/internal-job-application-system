<?php
session_start();

include 'config/baseConfig.php';
include 'config/constants.php';

if (isset($_SESSION['employee'])) {
    $employeeType = $_SESSION['employee']['employee_type'];

    if ($employeeType === AppConstants::ROLE_HR_ADMIN) {
        header("Location: " . BaseConfig::$BASE_URL . "pages/hr/dashboard.php");
        exit;
    }

    if ($employeeType === AppConstants::ROLE_APPLICANT) {
        header("Location: " . BaseConfig::$BASE_URL . "pages/applicant/dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="shortcut icon"
        href="<?php echo BaseConfig::$BASE_URL; ?>assets/images/logo.png">
    <title>
        <?php echo AppConstants::APP_NAME; ?> |
        <?php echo AppConstants::APP_TAGLINE; ?>
    </title>

    <link href="<?php echo BaseConfig::$BASE_URL; ?>assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="<?php echo BaseConfig::$BASE_URL; ?>assets/css/styles.css" rel="stylesheet">

</head>

<body>
    <div class="container-fluid min-vh-100 d-flex align-items-center justify-content-center py-4">
        <div class="row w-100 justify-content-center g-0">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4 d-flex flex-column align-items-center">
                <div class="card login-card bg-white shadow-none">
                    <div class="card-body p-3 p-md-3">
                        <div class="text-center mb-4">
                            <div class="mb-3">
                                <img
                                    src="<?php echo BaseConfig::$BASE_URL; ?>assets/images/logo.png"
                                    alt="Company Logo"
                                    class="img-fluid"
                                    style="max-height: 80px;">
                            </div>
                            <h1 class="company-name mb-2">
                                <?php echo AppConstants::APP_NAME; ?>
                            </h1>
                            <p class="platform-name mb-4">
                                <?php echo AppConstants::APP_TAGLINE; ?>
                            </p>
                            <p class="login-description mb-4">
                                Sign in to your portal
                            </p>
                        </div>

                        <div
                            id="loginMessage"
                            class="alert d-none error-message"
                            role="alert"
                            aria-live="polite">
                        </div>

                        <form id="loginForm">
                            <div class="mb-4">
                                <label for="email" class="form-label mb-2">Email Address</label>
                                <input
                                    type="email"
                                    class="form-control"
                                    id="email"
                                    name="email"
                                    placeholder="example@work.lk"
                                    autocomplete="username"
                                    required>

                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label mb-2">Password</label>
                                <div class="input-group">
                                    <input
                                        type="password"
                                        class="form-control rounded-end-0"
                                        id="password"
                                        name="password"
                                        placeholder="Password"
                                        autocomplete="current-password"
                                        required>

                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary password-toggle bg-white"
                                        id="togglePassword"
                                        aria-label="Show password">

                                        <i class="fa-regular fa-eye" id="eyeIcon"></i>

                                    </button>

                                </div>

                            </div>
                            <button
                                type="submit"
                                class="btn btn-primary btn-signin w-100 mt-4"
                                id="loginButton">

                                <span id="loginButtonText">Sign In</span>

                                <span
                                    id="loginSpinner"
                                    class="spinner-border spinner-border-sm ms-2 d-none"
                                    role="status"
                                    aria-hidden="true">
                                </span>

                            </button>
                        </form>
                    </div>
                </div>

                <div class="login-footer text-center mt-4">

                    <p class="mb-0">
                        Need help signing in? Contact your administrator.
                    </p>

                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo BaseConfig::$BASE_URL; ?>assets/js/bootstrap.bundle.min.js"></script>

    <script>
        const loginForm = document.getElementById('loginForm');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');

        const togglePassword = document.getElementById('togglePassword');
        const eyeIcon = document.getElementById('eyeIcon');

        const loginButton = document.getElementById('loginButton');
        const loginButtonText = document.getElementById('loginButtonText');
        const loginSpinner = document.getElementById('loginSpinner');

        const loginMessage = document.getElementById('loginMessage');


        // Show / Hide password
        togglePassword.addEventListener('click', function() {

            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            eyeIcon.classList.toggle('fa-eye', !isPassword);
            eyeIcon.classList.toggle('fa-eye-slash', isPassword);

            this.setAttribute(
                'aria-label',
                isPassword ? 'Hide password' : 'Show password'
            );

        });


        function showMessage(message, type = 'danger') {

            loginMessage.textContent = message;
            loginMessage.className = `alert alert-${type} error-message`;

        }

        function hideMessage() {

            loginMessage.textContent = '';
            loginMessage.className = 'alert d-none error-message';

        }

        function setLoading(isLoading) {

            loginButton.disabled = isLoading;
            loginButtonText.textContent = isLoading ?
                'Signing In...' :
                'Sign In';
            loginSpinner.classList.toggle('d-none', !isLoading);

        }

        loginForm.addEventListener('submit', async function(e) {

            e.preventDefault();
            hideMessage();
            const email = emailInput.value.trim();
            const password = passwordInput.value;

            if (!email || !password) {
                showMessage('Please enter your email address and password.');
                return;
            }

            setLoading(true);

            try {
                const response = await fetch(
                    '<?php echo BaseConfig::$BASE_URL; ?>api/login.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            email: email,
                            password: password
                        })
                    }
                );

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.message || 'Unable to sign in. Please try again.'
                    );
                }

                showMessage('Login successful. Redirecting...', 'success');

                if (result.data.redirect_url) {
                    window.location.href =
                        '<?php echo BaseConfig::$BASE_URL; ?>' +
                        result.data.redirect_url;
                } else {
                    throw new Error('Dashboard redirect URL is missing.');
                }

            } catch (error) {

                showMessage(
                    error.message || 'Something went wrong. Please try again.'
                );

            } finally {
                setLoading(false);
            }

        });
    </script>

</body>
</html>