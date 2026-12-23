(function () {

    const API_URL = BASE_URL + 'backend/hr-dashboard.php';
    const JOB_FORM_URL = BASE_URL + 'pages/hr/job.php';
    const APPLICATIONS_URL = BASE_URL + 'pages/hr/applications.php';

    document.addEventListener('DOMContentLoaded', function () {

        const jobsTable = document.getElementById('recentJobsTable');
        const jobsError = document.getElementById('jobsError');
        const jobsEmpty = document.getElementById('jobsEmpty');


        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatDate(value) {
            if (!value) return '-';
            const date = new Date(String(value).replace(' ', 'T'));
            return isNaN(date)
                ? escapeHtml(value)
                : date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }

        function setText(id, text) {
            const element = document.getElementById(id);
            if (element) element.textContent = text;
        }

        function getStatusBadge(status) {
            const key = String(status || '').toUpperCase();
            const badges = {
                [JOB_STATUS.PUBLISHED]: ['bg-success-subtle text-success', 'Open'],
                [JOB_STATUS.DRAFT]: ['bg-secondary-subtle text-secondary', 'Draft'],
                [JOB_STATUS.CLOSED]: ['bg-secondary-subtle text-secondary', 'Closed']
            };

            const [cssClass, label] = badges[key] || ['bg-light text-dark', 'Unknown'];

            return `<span class="badge ${cssClass} text-uppercase px-2 py-2">${label}</span>`;
        }


        // "+2 this week", "6 scheduled today" ...
        function info(count, textWhenZero, textFor) {
            const n = Number(count || 0);
            return n > 0 ? textFor(n) : textWhenZero;
        }

        function renderStats(stats) {

            setText('openPositions', Number(stats.open_positions || 0));
            setText('openPositionsInfo',
                info(stats.open_positions_this_week, 'No new positions this week', n => `+${n} this week`));

            setText('totalApplications', Number(stats.total_applications || 0));
            setText('applicationsInfo',
                info(stats.applications_today, 'No new applications today', n => `+${n} new today`));

            setText('interviewsScheduled', Number(stats.interviews_scheduled || 0));
            setText('interviewsInfo',
                info(stats.interviews_today, 'None scheduled today', n => `${n} scheduled today`));

            setText('offersPending', Number(stats.offers_pending || 0));
            setText('offersInfo',
                info(stats.offers_past_due, 'No decisions past due', n => `${n} decision${n > 1 ? 's' : ''} past due`));
        }

        function renderStatsError() {
            ['openPositions', 'totalApplications', 'interviewsScheduled', 'offersPending']
                .forEach(id => setText(id, '-'));
            ['openPositionsInfo', 'applicationsInfo', 'interviewsInfo', 'offersInfo']
                .forEach(id => setText(id, 'Unavailable'));
        }

        /* ---------- recent jobs ---------- */

        function renderJobs(jobs) {

            if (!jobs || jobs.length === 0) {
                jobsTable.closest('.table-responsive').classList.add('d-none');
                jobsEmpty.classList.remove('d-none');
                return;
            }

            jobsEmpty.classList.add('d-none');
            jobsTable.closest('.table-responsive').classList.remove('d-none');

            jobsTable.innerHTML = jobs.map(job => `
                <tr>
                    <td class="fw-semibold">${escapeHtml(job.title)}</td>
                    <td class="text-secondary">${escapeHtml(job.department_name || '-')}</td>
                    <td>${getStatusBadge(job.status)}</td>
                    <td class="text-secondary">${Number(job.applicants_count || 0)}</td>
                    <td class="text-secondary">${formatDate(job.created_at)}</td>
                    <td class="text-nowrap">
                        <a href="${JOB_FORM_URL}?id=${encodeURIComponent(job.id)}"
                           class="btn btn-sm btn-outline-secondary">Edit</a>
                        <a href="${APPLICATIONS_URL}?job_id=${encodeURIComponent(job.id)}"
                           class="btn btn-sm btn-outline-secondary ms-1">Pipeline</a>
                    </td>
                </tr>
            `).join('');
        }

        function renderJobsError(message) {
            jobsTable.innerHTML = '';
            jobsTable.closest('.table-responsive').classList.add('d-none');
            jobsError.textContent = message;
            jobsError.classList.remove('d-none');
        }

        async function loadDashboard() {

            jobsError.classList.add('d-none');

            try {

                const response = await fetch(API_URL, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to load the dashboard.');
                }

                renderStats(result.data.stats || {});
                renderJobs(result.data.recent_jobs || []);

            } catch (error) {

                console.error('Dashboard error:', error);
                renderStatsError();
                renderJobsError(error.name === 'TypeError'
                    ? 'Cannot reach the server. Try again.'
                    : error.message);
            }
        }

        loadDashboard();
    });

})();
