<?php
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function validDate(string $v): string
{
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    return ($d && $d->format('Y-m-d') === $v) ? $v : '';
}

/** Stops spreadsheet formula injection in CSV cells. */
function csvSafe($v): string
{
    $v = (string)$v;
    return ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v;
}

/** Returns [id => label] pairs for dropdown filters. */
function loadOptions(PDO $pdo, string $sql): array
{
    try {
        return $pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (Throwable $ex) {
        logError('Reports options error: ' . $ex->getMessage());
        return [];
    }
}


/** Shows a date as "05 Mar 2026", or "-" when empty. */
function formatDate($value): string
{
    return $value ? date('d M Y', strtotime($value)) : '-';
}

/**
 * Turns a plain list ['Applied', 'Hired'] into ['Applied' => 'Applied', 'Hired' => 'Hired']
 * so it can be used as dropdown options. Arrays that already have keys are left as they are.
 */
function optionsFromList(array $items): array
{
    $isPlainList = array_keys($items) === range(0, count($items) - 1);
    return $isPlainList ? array_combine($items, $items) : $items;
}


/** Report 1: employee accounts. */
function employeesReport(PDO $pdo): array
{
    // Constants quoted once, ready to be used inside SQL text
    $active    = $pdo->quote(AppConstants::ACTIVE_STATUS);
    $hrAdmin   = $pdo->quote(AppConstants::ROLE_HR_ADMIN);
    $applicant = $pdo->quote(AppConstants::ROLE_APPLICANT);

    $typeLabels = [
        AppConstants::ROLE_HR_ADMIN  => 'HR Admin',
        AppConstants::ROLE_APPLICANT => 'Applicant',
    ];

    // "Active" => status = ACTIVE_STATUS,  "Inactive" => status <> ACTIVE_STATUS
    $statusCondition = function (string $choice) use ($active): array {
        $operator = ($choice === 'active') ? '=' : '<>';
        return ["e.status $operator $active", []];
    };

    $isActive = fn($status) => $status === AppConstants::ACTIVE_STATUS;

    return [
        'title'       => 'Employees',
        'from'  => 'employees e',
        'date'  => 'e.created_at',
        'order' => 'e.created_at DESC, e.id DESC',
        'filters' => [
            'q'      => ['label' => 'Search', 'type' => 'text', 'cols' => ['e.first_name', 'e.email'], 'w' => 4],
            'type'   => ['label' => 'Type', 'type' => 'select', 'col' => 'e.employee_type', 'options' => $typeLabels],
            'status' => ['label' => 'Status', 'type' => 'select',
                         'options' => ['active' => 'Active', 'inactive' => 'Inactive'],
                         'cb' => $statusCondition],
        ],
        'stats' => [
            ['Total accounts', 'COUNT(*)',                                              'fa-users',        'text-primary'],
            ['Active',         "COALESCE(SUM(e.status = $active), 0)",                  'fa-circle-check', 'text-success'],
            ['HR admins',      "COALESCE(SUM(e.employee_type = $hrAdmin), 0)",          'fa-user-shield',  'text-info'],
            ['Applicants',     "COALESCE(SUM(e.employee_type = $applicant), 0)",        'fa-user-tie',     'text-warning'],
        ],
        'monthlyTitle' => 'New accounts per month',
        'breakdown'    => ['title' => 'By account type', 'expr' => 'e.employee_type', 'map' => $typeLabels],
        'columns' => [
            ['#',     'e.id'],
            ['Name',  'e.first_name'],
            ['Email', 'e.email'],
            ['Type',  'e.employee_type', 'fmt' => fn($v) => $typeLabels[$v] ?? $v],
            ['Status', 'e.status',
                'fmt'   => fn($v) => $isActive($v) ? 'Active' : 'Inactive',
                'badge' => fn($v) => $isActive($v) ? 'bg-success' : 'bg-secondary'],
            ['Created', 'e.created_at', 'fmt' => 'formatDate'],
        ],
    ];
}

/** Report 2: job applications. */
function applicationsReport(PDO $pdo): array
{
    $jobOptions   = loadOptions($pdo, 'SELECT id, title FROM jobs ORDER BY title');
    $departmentOptions   = loadOptions($pdo, 'SELECT id, name FROM departments ORDER BY name');
    $stageOptions = optionsFromList(array_values(AppConstants::APPLICATION_STATUS));

    return [
        'title' => 'Applications',
        'from'  => 'applications a
                    JOIN jobs j      ON j.id = a.job_id
                    JOIN employees e ON e.id = a.applicant_id
                    JOIN departments d ON d.id = j.department_id',
        'date'  => 'a.applied_at',
        'order' => 'a.applied_at DESC, a.id DESC',
        'filters' => [
            'department' => ['label' => 'Department',    'type' => 'select', 'col' => 'j.department_id', 'options' => $departmentOptions],
            'job'   => ['label' => 'Job',    'type' => 'select', 'col' => 'a.job_id', 'options' => $jobOptions],
            'stage' => ['label' => 'Stage',  'type' => 'select', 'col' => 'a.current_stage', 'options' => $stageOptions],
        ],
        'stats' => [
            ['Applications',      'COUNT(*)',                                                    'fa-file-lines', 'text-primary'],
            ['Unique applicants', 'COUNT(DISTINCT a.applicant_id)',                              'fa-user-tie',   'text-info'],
            ['Jobs applied to',   'COUNT(DISTINCT a.job_id)',                                    'fa-briefcase',  'text-warning'],
            ['Last 30 days',      'COALESCE(SUM(a.applied_at >= (NOW() - INTERVAL 30 DAY)), 0)', 'fa-clock',      'text-success'],
        ],
        'monthlyTitle' => 'Applications received per month',
        'breakdown'    => ['title' => 'By stage', 'expr' => "COALESCE(a.current_stage, 'Not set')"],
        'columns' => [
            ['#',         'a.id'],
            ['Applicant', 'e.first_name'],
            ['Email',     'e.email'],
            ['Department', 'd.name'],
            ['Job',       'j.title'],
            ['Stage',     "COALESCE(a.current_stage, '-')"],
            ['Applied',   'a.applied_at', 'fmt' => 'formatDate'],
        ],
    ];
}

/** Report 3: job postings. */
function jobsReport(PDO $pdo): array
{
    $published = AppConstants::JOB_STATUS_PUBLISHED;
    $quoted    = $pdo->quote($published);

    // Reusable SQL: "this job has at least one application"
    $hasApplications = 'EXISTS(SELECT 1 FROM applications x WHERE x.job_id = j.id)';

    return [
        'title' => 'Jobs',
        'from'  => 'jobs j JOIN departments d ON d.id = j.department_id',
        'date'  => 'j.created_at',
        'order' => 'j.created_at DESC, j.id DESC',

        'filters' => [
            'q'      => ['label' => 'Search', 'type' => 'text',   'cols' => ['j.title'], 'w' => 4],
            'status' => ['label' => 'Status', 'type' => 'select', 'col' => 'j.status',
                         'options' => loadOptions($pdo, 'SELECT DISTINCT status, status FROM jobs WHERE status IS NOT NULL')],
        ],
        'stats' => [
            ['Total jobs',        'COUNT(*)',                                          'fa-briefcase',  'text-primary'],
            ['Published',         "COALESCE(SUM(j.status = $quoted), 0)",              'fa-door-open',  'text-success'],
            ['With applications', "COALESCE(SUM($hasApplications), 0)",                'fa-users',      'text-info'],
            ['No applications',   "COALESCE(SUM(NOT $hasApplications), 0)",            'fa-user-slash', 'text-warning'],
        ],

        'monthlyTitle' => 'Jobs posted per month',
        'breakdown'    => ['title' => 'By status', 'expr' => 'j.status'],
        'columns' => [
            ['#',     'j.id'],
            ['Title', 'j.title'],
            ['Employment Type', 'j.employment_type'],
            ['Closing Date', 'j.closing_date'],
            ['Department', 'd.name'],
            ['Status', 'j.status', 'badge' => fn($v) => $v === $published ? 'bg-success' : 'bg-secondary'],
            ['Applications', '(SELECT COUNT(*) FROM applications x WHERE x.job_id = j.id)'],
            ['Posted', 'j.created_at', 'fmt' => 'formatDate'],
        ],
    ];
}

/** All report types, in the order they appear in the "Report type" dropdown. */
function reportDefinitions(PDO $pdo): array
{
    return [
        'employees'    => employeesReport($pdo),
        'applications' => applicationsReport($pdo),
        'jobs'         => jobsReport($pdo),
    ];
}


/*  FILTERS  ->  SQL WHERE */
function buildWhere(array $report, array $get, bool $withDates): array
{
    $conditions = [];
    $params     = [];
    $values     = [];

    // 1. Normal filters (search box, dropdowns)
    foreach ($report['filters'] as $name => $filter) {
        $value = readFilterValue($filter, $get[$name] ?? '');
        $values[$name] = $value;

        if ($value === '') {
            continue;   // nothing chosen, so no condition
        }

        [$sql, $filterParams] = filterCondition($name, $filter, $value);
        $conditions[] = $sql;
        $params      += $filterParams;
    }

    // 2. Date range (only the form values are always returned)
    $from = validDate($get['from'] ?? '');
    $to   = validDate($get['to'] ?? '');
    $values['from'] = $from;
    $values['to']   = $to;

    if ($withDates) {
        [$dateConditions, $dateParams] = dateConditions($report['date'], $from, $to);
        $conditions = array_merge($conditions, $dateConditions);
        $params    += $dateParams;
    }

    return [$conditions, $params, $values];
}

/** Cleans one submitted value. A dropdown value that is not one of its keys is ignored. */
function readFilterValue(array $filter, $raw): string
{
    $value = trim((string)$raw);

    // Convert URL-encoded plus signs to spaces if still present
    $value = str_replace('+', ' ', $value);

    if ($filter['type'] === 'select' && !array_key_exists($value, $filter['options'])) {
        return '';
    }
    return $value;
}

/** Builds the SQL condition and parameters for one filter that has a value. */
function filterCondition(string $name, array $filter, string $value): array
{
    // Text box: LIKE on every listed column, any one may match
    if ($filter['type'] === 'text') {
        $parts  = [];
        $params = [];
        foreach ($filter['cols'] as $i => $column) {
            $parts[]              = "$column LIKE :{$name}_$i";
            $params["{$name}_$i"] = '%' . $value . '%';
        }
        return ['(' . implode(' OR ', $parts) . ')', $params];
    }

    // Custom rule: the report supplies its own function ('cb')
    if (isset($filter['cb'])) {
        return $filter['cb']($value);
    }

    // Plain dropdown: column = chosen value
    return ["{$filter['col']} = :$name", [$name => $value]];
}

/** Builds the "from" and "to" date conditions. The "to" day is included. */
function dateConditions(string $column, string $from, string $to): array
{
    $conditions = [];
    $params     = [];

    if ($from !== '') {
        $conditions[]     = "$column >= :d_from";
        $params['d_from'] = $from . ' 00:00:00';
    }

    if ($to !== '') {
        $nextDay          = (new DateTime($to))->modify('+1 day')->format('Y-m-d');
        $conditions[]     = "$column < :d_to";
        $params['d_to']   = $nextDay . ' 00:00:00';
    }

    return [$conditions, $params];
}



/**
 * Runs one report. Never throws: on failure 'error' is set.
 * When $exporting is true, all rows are returned and charts/stats are skipped.
 */
function runReport(PDO $pdo, array $rep, array $get, bool $exporting): array
{
    [$where, $params, $vals]  = buildWhere($rep, $get, true);
    [$baseWhere, $baseParams] = buildWhere($rep, $get, false);
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $d = [
        'vals' => $vals, 'statCards' => [], 'monthly' => [], 'breakdown' => [],
        'head' => [], 'rows' => [], 'total' => 0, 'pages' => 1,
        'page' => max(1, (int)($get['page'] ?? 1)), 'error' => '',
    ];

    try {
        if (!$exporting) {
            // Monthly series: last 12 months, ignores the date filter
            $start  = (new DateTime('first day of this month'))->modify('-11 months')->setTime(0, 0);
            $mWhere = array_merge($baseWhere, [$rep['date'] . ' >= :m_start']);
            $st = $pdo->prepare("SELECT DATE_FORMAT({$rep['date']}, '%Y-%m') AS ym, COUNT(*) AS c FROM {$rep['from']} WHERE "
                . implode(' AND ', $mWhere) . ' GROUP BY ym');
            $st->execute($baseParams + ['m_start' => $start->format('Y-m-d H:i:s')]);
            $counts = $st->fetchAll(PDO::FETCH_KEY_PAIR);
            $cur = clone $start;
            for ($i = 0; $i < 12; $i++) {
                $d['monthly'][] = ['label' => $cur->format('M y'), 'count' => (int)($counts[$cur->format('Y-m')] ?? 0)];
                $cur->modify('+1 month');
            }

            // Summary cards
            $sel = [];
            foreach ($rep['stats'] as $i => $s) $sel[] = "{$s[1]} AS s$i";
            $st = $pdo->prepare('SELECT ' . implode(', ', $sel) . " FROM {$rep['from']} $whereSql");
            $st->execute($params);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            foreach ($rep['stats'] as $i => $s) {
                $d['statCards'][] = [$s[0], (int)$row["s$i"], $s[2], $s[3]];
            }

            // Breakdown
            $b  = $rep['breakdown'];
            $st = $pdo->prepare("SELECT {$b['expr']} AS k, COUNT(*) AS c FROM {$rep['from']} $whereSql GROUP BY k ORDER BY c DESC LIMIT 8");
            $st->execute($params);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $label = ($r['k'] === null || $r['k'] === '') ? 'Unknown' : ($b['map'][$r['k']] ?? $r['k']);
                $d['breakdown'][] = [$label, (int)$r['c']];
            }
        }

        // Table
        $sel = [];
        foreach ($rep['columns'] as $i => $c) $sel[] = "{$c[1]} AS c$i";
        $d['head'] = array_map(fn($c) => $c[0], $rep['columns']);

        $st = $pdo->prepare("SELECT COUNT(*) FROM {$rep['from']} $whereSql");
        $st->execute($params);
        $d['total'] = (int)$st->fetchColumn();
        $d['pages'] = max(1, (int)ceil($d['total'] / REPORT_PER_PAGE));
        $d['page']  = min($d['page'], $d['pages']);

        $sql = 'SELECT ' . implode(', ', $sel) . " FROM {$rep['from']} $whereSql ORDER BY {$rep['order']}";
        if (!$exporting) $sql .= ' LIMIT :lim OFFSET :off';
        $st = $pdo->prepare($sql);
        foreach ($params as $k => $v) $st->bindValue(':' . $k, $v);
        if (!$exporting) {
            $st->bindValue(':lim', REPORT_PER_PAGE, PDO::PARAM_INT);
            $st->bindValue(':off', ($d['page'] - 1) * REPORT_PER_PAGE, PDO::PARAM_INT);
        }
        $st->execute();

        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $line = [];
            foreach ($rep['columns'] as $i => $c) {
                $raw  = $r["c$i"];
                $text = isset($c['fmt']) ? $c['fmt']($raw) : (string)$raw;
                $line[] = [$text, isset($c['badge']) ? $c['badge']($raw) : null];
            }
            $d['rows'][] = $line;
        }
    } catch (Throwable $ex) {
        logError('Report error: ' . $ex->getMessage());
        $d['error'] = 'Unable to load the report. Please try again later.';
    }

    return $d;
}

/** Streams report details, applied filters, and rows as a CSV download. */
function exportCsv(string $key, string $title, array $filters, array $head, array $rows): void
{

    while (ob_get_level()) { ob_end_clean(); }   // drop anything already buffered

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="report-' . $key . '-' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads it correctly
    fputcsv($out, ['Report', csvSafe($title)], ',', '"', '\\');
    fputcsv($out, ['Generated', date('Y-m-d H:i:s')], ',', '"', '\\');
    fputcsv($out, ['Filter', 'Selected value'], ',', '"', '\\');
    if ($filters) {
        foreach ($filters as [$label, $value]) {
            fputcsv($out, [csvSafe($label), csvSafe($value)], ',', '"', '\\');
        }
    } else {
        fputcsv($out, ['Filters', 'None'], ',', '"', '\\');
    }
    fputcsv($out, [], ',', '"', '\\');
    fputcsv($out, $head, ',', '"', '\\');
    foreach ($rows as $line) {
        fputcsv($out, array_map(fn($cell) => csvSafe($cell[0]), $line), ',', '"', '\\');
    }
    fclose($out);
    exit;
}
