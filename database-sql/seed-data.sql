-- Sample data for local development.
-- Run only after creating the application tables in a clean database.
-- The IDs are fixed to keep the sample relationships easy to follow.
-- Do not run this file more than once or against production data.

SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO departments (id, name, location, status) VALUES
    (1, 'Technology', 'Colombo', 1),
    (2, 'Human Resources', 'Colombo', 1),
    (3, 'IT Support','Colombo', 1);

INSERT INTO positions (id, position_name, department_id, description, status) VALUES
    (1, 'Software Developer', 1, 'Build and maintain company software.', 1),
    (2, 'HR Administrator', 2, 'Support recruitment and employee administration.', 1),
    (3, 'IT Support Manager', 3, 'Manages IT support operations and support teams.', 1);

-- Demo password for all three accounts: DemoPass123!
-- Passwords are stored as hashes, as required by password_verify().
INSERT INTO employees (
    id, first_name, last_name, email, phone_no, password,
    employee_type, department_id, current_position, join_date, status
) VALUES
    (
        1, 'Taylor', 'HR', 'hr.admin@example.test', NULL,
        '$2y$10$QgAiunhfIB4OkCiv/rZ/Fu/mDSnck6zDs78OKD6aeFPC8Kn9XmtRu',
        1, 2, 2, '2024-01-15', 1
    ),
    (
        2, 'Alex', 'Applicant', 'alex.applicant@example.test', NULL,
        '$2y$10$QgAiunhfIB4OkCiv/rZ/Fu/mDSnck6zDs78OKD6aeFPC8Kn9XmtRu',
        2, 1, 1, '2025-08-04', 1
    ),
    (
        3, 'Jamie', 'Applicant', 'jamie.applicant@example.test', NULL,
        '$2y$10$QgAiunhfIB4OkCiv/rZ/Fu/mDSnck6zDs78OKD6aeFPC8Kn9XmtRu',
        2, 1, 1, '2025-02-03', 1
    );

INSERT INTO jobs (
    id, title, description, employment_type, closing_date,
    no_of_vacancy, status, department_id, posted_by
) VALUES
    (
        1, 'Junior Software Developer',
        'Help build and support internal web applications.',
        'Full-Time', '2027-06-30', 2, 'PUBLISHED', 1, 1
    ),
    (
        2, 'Quality Assurance Intern',
        'Help test web applications and report issues.',
        'Internship', '2027-06-30', 1, 'PUBLISHED', 1, 1
    ),
    (
        3, 'IT Support Engineer',
        'We are looking for a responsible and customer-focused IT Support Engineer to provide technical assistance to employees and maintain the organisation IT infrastructure. The candidate will handle technical issues, troubleshoot hardware and software problems, and ensure smooth day-to-day IT operations.',
        'Part-Time', '2027-06-30', 1, 'DRAFT', 3, 1
    );


COMMIT;
