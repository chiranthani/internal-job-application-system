<?php

$ACCESS_RULES = [
    "/pages/hr/dashboard.php" => [AppConstants::ROLE_HR_ADMIN],
    "/pages/hr/employees.php" => [AppConstants::ROLE_HR_ADMIN],
    "/pages/hr/employee-import.php"=>[AppConstants::ROLE_HR_ADMIN],
    "/pages/hr/jobs.php" => [AppConstants::ROLE_HR_ADMIN],
    "/pages/hr/job.php" => [AppConstants::ROLE_HR_ADMIN],
    "/pages/hr/applications.php" => [AppConstants::ROLE_HR_ADMIN],
    "/pages/hr/application-overview.php" => [AppConstants::ROLE_HR_ADMIN],
    "/pages/hr/reports.php" => [AppConstants::ROLE_HR_ADMIN],
    "/pages/applicant/dashboard.php" => [AppConstants::ROLE_APPLICANT],
    "/pages/applicant/my-applications.php" => [AppConstants::ROLE_APPLICANT],
    "/pages/notifications.php" => [AppConstants::ROLE_APPLICANT,AppConstants::ROLE_HR_ADMIN]
];
?>