# Internal Job Application Tracking System

This is a web application for managing job openings and applications inside a company. HR admin can manage jobs and applicants, while applicants can view vacancies and follow their applications.

The application name shown in the system is **ABC Company Recruitment Platform**.

## Features

### HR Admin

- View dashboard information and reports.
- Create, edit, publish, and close job postings.
- Review applications and update their stages in the hiring process.
- Manage employee accounts, including importing applicant details.
- Send job offer updates and view notifications.

### Applicants

- View available jobs and job details.
- Apply for jobs and upload a resume.
- Track application progress.
- Accept or reject a job offer.
- View notifications and change their password.

## Technologies

- PHP 8.0 or later 
- MySQL with PDO
- HTML, CSS, and JavaScript
- Bootstrap

## Requirements

- XAMPP or another local PHP and MySQL environment
- PHP with the PDO MySQL extension enabled
- A MySQL database

## Local setup

1. Copy or clone this project into your web server's document folder, such as `htdocs` in XAMPP.
2. Start Apache and MySQL.
3. Create the database `company_job_application_system`, open **Import**, and import [`database-sql/db-schema.sql`](database-sql/db-schema.sql).
4. In phpMyAdmin, select the database, open **Import**, and import [`database-sql/seed-data.sql`](database-sql/seed-data.sql). Run it only on a clean database. It adds sample departments, positions, employees (HR, applicant) and job records.
5. Check the database settings in [`config/db.php`](config/db.php). The current settings use host `127.0.0.1`, port `3307`, database `company_job_application_system`, user `root`, and a blank password. Change them to match your local MySQL setup. XAMPP commonly uses port `3306`, so check your MySQL port.
6. Open the project in your browser. For a folder named `internal-job-application-system`, the address is:

   ```text
   http://localhost/internal-job-application-system/
   ```

7. Sign in with one of the sample accounts:

   | Role | Email |
   |---|---|
   | HR staff | `hr.admin@example.test` |
   | Applicant | `alex.applicant@example.test` |
   | Applicant | `jamie.applicant@example.test` |

   The password for all sample accounts is `DemoPass123!`. These are development-only credentials; change or remove them before using real data.

## Email and resume uploads

Some employee features send email using PHP's `mail()` function. Configure a mail service in your PHP environment if you want these emails to be delivered.

Applicants can upload PDF resumes. Make sure the web server can write to the upload folder and follow your organization's rules for storing personal information.

## Automatically close expired jobs

Run [`scripts/close-expired-jobs.php`](scripts/close-expired-jobs.php) daily using PHP CLI. It changes published jobs to `CLOSED` when their closing date is before the current database date, and leaves drafts and deleted jobs unchanged. A job remains open through its closing date.

On Windows/XAMPP, create a daily task in Task Scheduler. Set **Program/script** to `C:\xampp\php\php.exe` and **Add arguments** to the full path of `scripts\close-expired-jobs.php` in your project. Adjust both paths if XAMPP or the project is installed elsewhere.

On Linux, add a cron entry using the absolute paths for your installation and PHP executable:

```cron
0 0 * * * /usr/bin/php /path/to/internal-job-application-system/scripts/close-expired-jobs.php
```

The script can also be run manually from a terminal with PHP CLI to check the number of jobs closed.


## Project structure

```text
backend/      PHP request handlers and APIs
assets/       CSS, JavaScript, images, and upload templates
config/       Database settings, constants, and permissions
helpers/      Shared employee, notification, and application functions
includes/     Shared page layout and logging files
scripts/      CLI maintenance tasks
pages/
  applicant/  Applicant pages
  hr/         HR pages
```

