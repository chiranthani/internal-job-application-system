<?php

class RoleBasedMenus
{
    public static function render(int $role_id, string $base_url,string $activePath,string $type)
    {
        // check active menu
        $isActive = function ($path) use ($activePath, $type) {

                if ($type == 'web') {
                    return ($activePath == $path) ? 'active' : '';
                }

                return '';
        };


        switch ($role_id) {

            case 1: // hr admin
                echo '<li class="nav-item"><a class="nav-link ' . $isActive('dashboard.php') . '" href="' . $base_url . 'pages/hr/dashboard.php">Dashboard</a></li>';
                echo '<li class="nav-item"><a class="nav-link ' . $isActive('employees.php') . '" href="' . $base_url . 'pages/hr/employees.php">Employees</a></li>';
                echo '<li class="nav-item"><a class="nav-link ' . $isActive('jobs.php') . '" href="' . $base_url . 'pages/hr/jobs.php">Job Listings</a></li>';
                echo '<li class="nav-item"><a class="nav-link ' . $isActive('applications.php') . '" href="' . $base_url . 'pages/hr/applications.php">Applications</a></li>';
                echo '<li class="nav-item"><a class="nav-link ' . $isActive('reports.php') . '" href="' . $base_url . 'pages/hr/reports.php">Reports</a></li>';
                break;

            case 2: // applicant
                echo '<li class="nav-item"><a class="nav-link ' . $isActive('dashboard.php') . '" href="' . $base_url . 'pages/applicant/dashboard.php">Job Vacancies</a></li>';
                echo '<li class="nav-item"><a class="nav-link ' . $isActive('my-applications.php') . '" href="' . $base_url . 'pages/applicant/my-applications.php">My Applications</a></li>';
                break;

            default: 
                break;
        }
    }
}

?>
