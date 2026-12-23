<?php

function generateTemporaryPassword(int $length = 8): string
{
    $characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%';
    $password = '';

    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, strlen($characters) - 1)];
    }

    return $password;
}


function sendEmployeeLoginEmail(string $email, string $name, string $password, bool $isReset = false): bool
{

    $baseURL = BaseConfig::$BASE_URL;
    $companyName = AppConstants::APP_NAME;

    $subject = $isReset
        ? 'Your Recruitment Platform Password Has Been Reset'
        : 'Welcome to company recruitment platform - Your Login Details';

    $introMessage = $isReset
        ? 'Your recruitment platform password has been reset successfully.'
        : 'Your employee account has been created successfully.';

    $message = "
    <html>
    <body style='font-family: Arial, sans-serif; color: #333; padding:10px'>
        <h2>Hello " . htmlspecialchars($name) . ",</h2>

        <p>{$introMessage}</p>

        <h3>Login Details</h3>

        <p>
            <strong>Login Email:</strong> " . htmlspecialchars($email) . "<br>
            <strong>Temporary Password:</strong> " . htmlspecialchars($password) . "
        </p>

        <p>
            <strong>Recruitment Platform:</strong>
            <a href='" . htmlspecialchars($baseURL, ENT_QUOTES, 'UTF-8') . "'>
                Login Here
            </a>
        </p>

        <p>Please log in and change your temporary password immediately.</p>

        <br>
        <p>
            Regards,<br>
            HR Administration<br>
            " . htmlspecialchars($companyName) . "
        </p>
    </body>
    </html>
    ";

    $headers = [
        'From' => 'no-reply@abc.com',
        'Reply-To' => 'no-reply@abc.com',
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/html; charset=UTF-8',
        'X-Mailer' => 'PHP/' . phpversion()
    ];

    return mail($email, $subject, $message, $headers);
}





function convertJoinDate(string $joinDate): ?string{

    $joinDate = trim($joinDate);

    $formats = [
        'Y-m-d',
        'd/m/Y',
        'd-m-Y',
        'm/d/Y'
    ];

    foreach ($formats as $format) {

        $date = DateTimeImmutable::createFromFormat(
            '!' . $format,
            $joinDate
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $date !== false &&
            ($errors === false ||
                ($errors['warning_count'] === 0 &&
                 $errors['error_count'] === 0))
        ) {
            // Verify the input represents the same date.
            $normalisedInput = match ($format) {
                'Y-m-d' => $date->format('Y-m-d'),
                'd/m/Y' => $date->format('d/m/Y'),
                'd-m-Y' => $date->format('d-m-Y'),
                'm/d/Y' => $date->format('n/j/Y')
            };

            if ($normalisedInput === $joinDate) {
                return $date->format('Y-m-d');
            }
        }
    }

    logError("Invalid join date: {$joinDate}");

    return null;
}



function hasCompletedOneYear(string $joinDate)
{
    $formattedDate = convertJoinDate($joinDate);
    if ($formattedDate === null) {
        return null;
    }

    $date = new DateTimeImmutable($formattedDate);
    $today = new DateTimeImmutable('today');


    if($date->modify('+1 year') <= $today){
        return $formattedDate;
    }
    return null;
}
