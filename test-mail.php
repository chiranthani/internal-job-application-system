<?php

require_once __DIR__ . '/includes/logger.php';

$to = 'test@example.com';
$subject = 'Mailtrap SMTP Test';
$message = 'Testing PHP mail() function with Mailtrap.';

$headers = [
    'From' => 'no-reply@example.com',
    'Reply-To' => 'no-reply@example.com',
    'Content-Type' => 'text/plain; charset=UTF-8'
];

if (mail($to, $subject, $message, $headers)) {
    echo 'Email submitted successfully!';
} else {
    echo 'Email sending failed!';

    $error = error_get_last();

    if ($error !== null) {
        logError(
            'Mail error: ' . $error['message'] .
            ' | File: ' . $error['file'] .
            ' | Line: ' . $error['line']
        );
    } else {
        logError('Mail sending failed without a PHP error message.');
    }
}