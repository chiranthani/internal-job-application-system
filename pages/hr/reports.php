<?php
include '../../includes/layout_start.php';
require '../../permission-check.php';
include '../../helpers/report.php';

const REPORT_PER_PAGE = 15;


if (!isset($_SESSION['employee']) || ($_SESSION['employee']['employee_type'] ?? '') !== AppConstants::ROLE_HR_ADMIN
) {
    header('Location: ' . BaseConfig::$BASE_URL . 'index.php');
    exit;
}
if (!isset($pdo) || !$pdo instanceof PDO) {
    logError('Reports: database connection is not available.');
    http_response_code(500);
    exit('Service unavailable.');
}

// Pick report type and load data
$reports   = reportDefinitions($pdo);
$key       = isset($reports[$_GET['report'] ?? '']) ? $_GET['report'] : 'employees';
$rep       = $reports[$key];
$exporting = ($_GET['export'] ?? '') === 'csv';

$d = runReport($pdo, $rep, $_GET, $exporting);

if ($exporting) {
    if ($d['error'] !== '') {
        http_response_code(500);
        exit('Export failed. Please try again later.');
    }
    $exportFilters = [];
    foreach ($rep['filters'] as $name => $filter) {
        $value = $d['vals'][$name] ?? '';
        $displayValue = $value === ''
            ? 'All'
            : ($filter['type'] === 'select' ? ($filter['options'][$value] ?? $value) : $value);
        $exportFilters[] = [$filter['label'], $displayValue];
    }
    foreach (['from' => 'From', 'to' => 'To'] as $name => $label) {
        $exportFilters[] = [$label, ($d['vals'][$name] ?? '') !== '' ? $d['vals'][$name] : 'All'];
    }

    exportCsv($key, $rep['title'], $exportFilters, $d['head'], $d['rows']);
}

// URLs used by the view
$baseQuery = ['report' => $key] + array_filter($d['vals'], fn($v) => $v !== '');
$pageUrl   = fn(int $p) => '?' . http_build_query($baseQuery + ['page' => $p]);
$exportUrl = '?' . http_build_query($baseQuery + ['export' => 'csv']);
?>

<link href="<?php echo BaseConfig::$BASE_URL; ?>assets/css/report.css" rel="stylesheet">
<?php include '../../includes/header.php'; ?>
<main class="container-fluid px-3 px-md-4 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Reports &mdash; <?php echo e($rep['title']); ?></h1>
            <small class="text-muted">Generated <?php echo e(date('d M Y, H:i')); ?></small>
        </div>
        <div class="d-flex gap-2 no-print">
            <a href="<?php echo BaseConfig::$BASE_URL; ?>pages/hr/dashboard.php" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-1"></i> Dashboard
            </a>
            <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
            <a href="<?php echo e($exportUrl); ?>" class="btn btn-primary" id="exportBtn">
                <i class="fa-solid fa-file-csv me-1" id="exportIcon"></i>
                <span id="exportText">Export CSV</span>
                <span id="exportSpinner" class="spinner-border spinner-border-sm ms-1 d-none" role="status" aria-hidden="true"></span>
            </a>
        </div>
    </div>

    <?php if ($d['error'] !== ''): ?>
        <div class="alert alert-danger" role="alert"><?php echo e($d['error']); ?></div>
    <?php endif; ?>
    <form method="GET" class="card shadow-sm mb-3 no-print">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-4">
                    <label for="report" class="form-label fw-semibold mb-1">Report type</label>
                    <select class="form-select" id="report" name="report" onchange="this.form.submit()">
                        <?php foreach ($reports as $k => $r): ?>
                            <option value="<?php echo e($k); ?>" <?php echo $k === $key ? 'selected' : ''; ?>>
                                <?php echo e($r['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="btn btn-primary btn-sm mt-2">Load report</button></noscript>
                </div>
            </div>
        </div>
    </form>
    <form method="GET" class="card shadow-sm mb-4 no-print" id="reportFilterForm">
        <input type="hidden" name="report" value="<?php echo e($key); ?>">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <?php foreach ($rep['filters'] as $k => $f): ?>
                    <div class="col-12 col-md-<?php echo (int)($f['w'] ?? 2); ?>">
                        <label for="f_<?php echo e($k); ?>" class="form-label"><?php echo e($f['label']); ?></label>
                        <?php if ($f['type'] === 'text'): ?>
                            <input type="text" class="form-control" id="f_<?php echo e($k); ?>" name="<?php echo e($k); ?>"
                                value="<?php echo e($d['vals'][$k]); ?>" placeholder="Search...">
                        <?php else: ?>
                            <select class="form-select" id="f_<?php echo e($k); ?>" name="<?php echo e($k); ?>">
                                <option value="">All</option>
                                <?php foreach ($f['options'] as $ov => $ol): ?>
                                    <option value="<?php echo e($ov); ?>" <?php echo (string)($d['vals'][$k] ?? '') === (string)$ov ? 'selected' : ''; ?>>
                                        <?php echo e($ol); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="col-6 col-md-2">
                    <label for="from" class="form-label">From</label>
                    <input type="date" class="form-control" id="from" name="from" value="<?php echo e($d['vals']['from']); ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label for="to" class="form-label">To</label>
                    <input type="date" class="form-control" id="to" name="to" value="<?php echo e($d['vals']['to']); ?>">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Apply filters</button>
                    <a href="?report=<?php echo e($key); ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </div>
        </div>
    </form>
    <div class="row g-3 mb-4">
        <?php foreach ($d['statCards'] as [$label, $value, $icon, $color]): ?>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div class="text-truncate">
                            <div class="text-muted small"><?php echo e($label); ?></div>
                            <div class="stat-value"><?php echo number_format($value); ?></div>
                        </div>
                        <i class="fa-solid <?php echo e($icon . ' ' . $color); ?> fa-2x opacity-75"></i>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
    $maxMonthly = max(array_merge([1], array_column($d['monthly'], 'count')));
    $denom      = max(1, $d['total']);
    ?>
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 mb-3"><?php echo e($rep['monthlyTitle']); ?> (last 12 months)</h2>
                    <div class="bar-chart" role="img" aria-label="<?php echo e($rep['monthlyTitle']); ?>">
                        <?php foreach ($d['monthly'] as $m): ?>
                            <div class="bar-col">
                                <span class="bar-count"><?php echo $m['count'] > 0 ? (int)$m['count'] : ''; ?></span>
                                <div class="bar-fill" style="height: <?php echo (int)round($m['count'] / $maxMonthly * 85); ?>%"
                                    title="<?php echo e($m['label'] . ': ' . $m['count']); ?>"></div>
                                <span class="bar-label"><?php echo e($m['label']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h6 mb-3"><?php echo e($rep['breakdown']['title']); ?></h2>
                    <?php if (!$d['breakdown']): ?>
                        <p class="text-muted small mb-0">No data.</p>
                    <?php endif; ?>
                    <?php foreach ($d['breakdown'] as [$label, $count]):
                        $w = (int)round($count / $denom * 100); ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-truncate me-2"><?php echo e($label); ?></span>
                                <span><?php echo number_format($count); ?> (<?php echo $w; ?>%)</span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar" role="progressbar" style="width: <?php echo $w; ?>%"
                                    aria-valuenow="<?php echo $w; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Detailed list</h2>
                <small class="text-muted"><?php echo number_format($d['total']); ?> record(s)</small>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><?php foreach ($d['head'] as $h): ?><th><?php echo e($h); ?></th><?php endforeach; ?></tr>
                    </thead>
                    <tbody>
                        <?php if (!$d['rows']): ?>
                            <tr>
                                <td colspan="<?php echo max(1, count($d['head'])); ?>" class="text-center text-muted py-4">
                                    No records match your filters.
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($d['rows'] as $line): ?>
                            <tr>
                                <?php foreach ($line as [$text, $badge]): ?>
                                    <td>
                                        <?php if ($badge): ?>
                                            <span class="badge <?php echo e($badge); ?>"><?php echo e($text); ?></span>
                                        <?php else: echo e($text);
                                        endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($d['pages'] > 1): ?>
                <nav class="mt-3 no-print" aria-label="Report pages">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        <li class="page-item <?php echo $d['page'] <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo e($pageUrl($d['page'] - 1)); ?>">Previous</a>
                        </li>
                        <?php for ($p = max(1, $d['page'] - 2); $p <= min($d['pages'], $d['page'] + 2); $p++): ?>
                            <li class="page-item <?php echo $p === $d['page'] ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo e($pageUrl($p)); ?>"><?php echo $p; ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?php echo $d['page'] >= $d['pages'] ? 'disabled' : ''; ?>">
                            <a class="page-link" href="<?php echo e($pageUrl($d['page'] + 1)); ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

</main>
<script>
(function () {
    var btn = document.getElementById('exportBtn');
    if (!btn) return;

    var filterForm = document.getElementById('reportFilterForm');
    var text    = document.getElementById('exportText');
    var spinner = document.getElementById('exportSpinner');
    var icon    = document.getElementById('exportIcon');

    function setLoading(on) {
        btn.classList.toggle('disabled', on);
        btn.setAttribute('aria-disabled', on ? 'true' : 'false');
        spinner.classList.toggle('d-none', !on);
        icon.classList.toggle('d-none', on);
        text.textContent = on ? 'Exporting...' : 'Export CSV';
    }

    btn.addEventListener('click', async function (e) {
        e.preventDefault();
        if (btn.classList.contains('disabled')) return;

        setLoading(true);
        try {
            var exportUrl = new URL(btn.getAttribute('href'), window.location.href);
            if (filterForm) {
                var params = new URLSearchParams(new FormData(filterForm));
                params.set('export', 'csv');
                exportUrl.search = params.toString();
            }

            var response = await fetch(exportUrl.toString(), { credentials: 'same-origin' });
            var type = response.headers.get('Content-Type') || '';

            // If the server sent an error page instead of a CSV file, stop here
            if (!response.ok || type.indexOf('text/csv') === -1) {
                throw new Error('Export failed');
            }

            var blob        = await response.blob();
            var disposition = response.headers.get('Content-Disposition') || '';
            var match       = /filename="?([^";]+)"?/.exec(disposition);
            var filename    = match ? match[1] : 'report.csv';

            // Save the file
            var objectUrl = URL.createObjectURL(blob);
            var link = document.createElement('a');
            link.href = objectUrl;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(function () { URL.revokeObjectURL(objectUrl); }, 1000);
        } catch (err) {
            alert('Export failed. Please try again.');
        } finally {
            setLoading(false);   // always reset the button
        }
    });
})();
</script>
<?php include '../../includes/layout_end.php'; ?>