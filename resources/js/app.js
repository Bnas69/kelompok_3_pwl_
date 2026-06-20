const state = {
    charts: {},
    refreshTimer: null,
};

const palette = {
    blue: '#2563eb',
    navy: '#173b73',
    green: '#1f9d63',
    red: '#dc2626',
    amber: '#d97706',
    slate: '#64748b',
    blueSoft: 'rgba(37, 99, 235, .12)',
};

function qs(selector) {
    return document.querySelector(selector);
}

function byId(id) {
    return document.getElementById(id);
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function formatNumber(value) {
    return new Intl.NumberFormat('id-ID').format(Math.round(Number(value) || 0));
}

function formatDecimal(value) {
    return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value) || 0);
}

function formatGrowth(value) {
    const number = Number(value) || 0;
    const sign = number > 0 ? '+' : '';

    return `${sign}${formatDecimal(number)}%`;
}

function waitForChart(callback) {
    if (window.Chart) {
        callback();
        return;
    }

    setTimeout(() => waitForChart(callback), 80);
}

function destroyChart(id) {
    if (state.charts[id]) {
        state.charts[id].destroy();
        state.charts[id] = null;
    }
}

function setChartEmpty(id, visible) {
    const empty = document.querySelector(`[data-chart-empty="${id}"]`);
    const canvas = byId(id);

    if (empty) empty.hidden = !visible;
    if (canvas) canvas.hidden = visible;
}

async function fetchJson(url) {
    const response = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        const firstError = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
        throw new Error(firstError || payload?.message || 'Data gagal dimuat.');
    }

    return payload;
}

function queryString(params) {
    const search = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            search.set(key, value);
        }
    });

    return search.toString();
}

function currentFilters() {
    const filter = byId('analyticsFilter').value;

    if (filter === 'date_range') {
        const startDate = byId('startDate').value;
        const endDate = byId('endDate').value;

        if (!startDate || !endDate) {
            throw new Error('Tanggal awal dan akhir wajib diisi.');
        }

        if (endDate < startDate) {
            throw new Error('Tanggal akhir tidak boleh lebih kecil.');
        }

        return {
            filter,
            start_date: startDate,
            end_date: endDate,
        };
    }

    const params = { filter };
    const year = byId('analyticsYear').value;
    const month = byId('analyticsMonth').value;

    if (year) {
        params.year = year;
    }

    if (month) {
        params.month = month;
        params.year ??= new Date().getFullYear();
    }

    return params;
}

function renderSummary(summary) {
    const cards = summary.cards ?? {};
    const highRiskValue = `${formatNumber(cards.high_risk)} (${formatDecimal(cards.high_risk_percentage)}%)`;
    const items = [
        ['Total Karyawan', formatNumber(cards.total_employees), 'Data di database'],
        ['High Risk', highRiskValue, 'Perlu dipantau'],
        ['Rata-rata Kepuasan', formatDecimal(cards.avg_job_satisfaction), 'Skala 1-5'],
        ['Sync Terakhir', cards.last_sync ?? '-', 'Pembaruan terakhir'],
    ];

    byId('analyticsSummaryGrid').innerHTML = items.map(([label, value, note]) => `
        <article class="kpi-card">
            <span>${escapeHtml(label)}</span>
            <strong>${escapeHtml(value)}</strong>
            <small>${escapeHtml(note)}</small>
        </article>
    `).join('');

    byId('analyticsUpdatedAt').textContent = summary.last_updated_at ?? '-';
    renderRecentEmployees(summary.recent_employees ?? []);
}

function renderRecentEmployees(rows) {
    byId('recentDataTable').innerHTML = rows.map(row => `
        <tr>
            <td>${escapeHtml(row.name)}</td>
            <td>${escapeHtml(row.department)}</td>
            <td>${escapeHtml(row.job_role)}</td>
            <td><span class="risk-badge ${riskClass(row.risk_level)}">${escapeHtml(row.risk_label)}</span></td>
            <td>${escapeHtml(row.synced_at)}</td>
        </tr>
    `).join('') || '<tr><td colspan="5">Tidak ada data karyawan terbaru.</td></tr>';
}

function renderTrendChart(data) {
    const id = 'trendDataChart';
    const items = data.items ?? [];
    destroyChart(id);
    setChartEmpty(id, data.empty || items.length === 0);
    byId('trendInfo').textContent = periodInfo(data);

    if (data.empty || items.length === 0) {
        return;
    }

    state.charts[id] = new Chart(byId(id), {
        type: 'line',
        data: {
            labels: items.map(item => item.label),
            datasets: [{
                label: 'Total Data',
                data: items.map(item => item.total_data),
                borderColor: palette.blue,
                backgroundColor: palette.blueSoft,
                borderWidth: 2,
                pointRadius: 2,
                pointHoverRadius: 4,
                tension: 0.25,
                fill: true,
            }],
        },
        options: trendOptions('Jumlah Data', items, 'total_data'),
    });
}

function renderSyncChart(data) {
    const id = 'syncMonthlyChart';
    const items = data.items ?? [];
    destroyChart(id);
    setChartEmpty(id, data.empty || items.length === 0);
    byId('syncInfo').textContent = periodInfo(data);

    if (data.empty || items.length === 0) {
        return;
    }

    state.charts[id] = new Chart(byId(id), {
        type: 'bar',
        data: {
            labels: items.map(item => item.label),
            datasets: [
                {
                    label: 'Total Sync',
                    data: items.map(item => item.total_sync),
                    backgroundColor: 'rgba(23, 59, 115, .75)',
                    borderColor: palette.navy,
                    borderWidth: 1,
                },
                {
                    label: 'Berhasil',
                    data: items.map(item => item.success_sync),
                    backgroundColor: 'rgba(31, 157, 99, .72)',
                    borderColor: palette.green,
                    borderWidth: 1,
                },
                {
                    label: 'Gagal',
                    data: items.map(item => item.failed_sync),
                    backgroundColor: 'rgba(220, 38, 38, .68)',
                    borderColor: palette.red,
                    borderWidth: 1,
                },
            ],
        },
        options: trendOptions('Jumlah Sync', items, 'total_sync'),
    });
}

function renderDepartmentRiskChart(data) {
    const id = 'departmentRiskChart';
    const items = data.items ?? [];
    destroyChart(id);
    setChartEmpty(id, data.empty || items.length === 0);

    if (data.empty || items.length === 0) {
        return;
    }

    state.charts[id] = new Chart(byId(id), {
        type: 'bar',
        data: {
            labels: items.map(item => item.department),
            datasets: [
                {
                    label: 'High Risk',
                    data: items.map(item => item.high_risk),
                    backgroundColor: 'rgba(220, 38, 38, .72)',
                    borderColor: palette.red,
                    borderWidth: 1,
                },
                {
                    label: 'Medium Risk',
                    data: items.map(item => item.medium_risk),
                    backgroundColor: 'rgba(217, 119, 6, .70)',
                    borderColor: palette.amber,
                    borderWidth: 1,
                },
            ],
        },
        options: barOptions('Jumlah Karyawan', true),
    });
}

function renderRiskCompositionChart(data) {
    const id = 'riskCompositionChart';
    const items = data.items ?? [];
    destroyChart(id);
    setChartEmpty(id, data.empty || items.length === 0);

    if (data.empty || items.length === 0) {
        return;
    }

    state.charts[id] = new Chart(byId(id), {
        type: 'doughnut',
        data: {
            labels: items.map(item => item.label),
            datasets: [{
                data: items.map(item => item.total),
                backgroundColor: ['rgba(31, 157, 99, .78)', 'rgba(217, 119, 6, .78)', 'rgba(220, 38, 38, .78)'],
                borderColor: '#ffffff',
                borderWidth: 2,
            }],
        },
        options: doughnutOptions(),
    });
}

function renderTopJobRoleChart(data) {
    const id = 'topJobRoleChart';
    const items = data.items ?? [];
    destroyChart(id);
    setChartEmpty(id, data.empty || items.length === 0);

    if (data.empty || items.length === 0) {
        return;
    }

    state.charts[id] = new Chart(byId(id), {
        type: 'bar',
        data: {
            labels: items.map(item => item.job_role),
            datasets: [{
                label: 'High Risk',
                data: items.map(item => item.high_risk),
                backgroundColor: 'rgba(220, 38, 38, .72)',
                borderColor: palette.red,
                borderWidth: 1,
            }],
        },
        options: barOptions('Jumlah Karyawan'),
    });
}

function renderJobSatisfactionChart(data) {
    const id = 'jobSatisfactionChart';
    const items = data.items ?? [];
    destroyChart(id);
    setChartEmpty(id, data.empty || items.length === 0);

    if (data.empty || items.length === 0) {
        return;
    }

    state.charts[id] = new Chart(byId(id), {
        type: 'bar',
        data: {
            labels: items.map(item => item.department),
            datasets: [{
                label: 'Rata-rata Kepuasan',
                data: items.map(item => item.avg_job_satisfaction),
                backgroundColor: 'rgba(37, 99, 235, .70)',
                borderColor: palette.blue,
                borderWidth: 1,
            }],
        },
        options: barOptions('Nilai Rata-rata'),
    });
}

function trendOptions(yTitle, items, valueKey) {
    return {
        ...baseChartOptions(),
        interaction: { mode: 'index', intersect: false },
        scales: {
            x: {
                ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 },
                title: { display: true, text: 'Periode' },
            },
            y: {
                beginAtZero: true,
                title: { display: true, text: yTitle },
            },
        },
        plugins: {
            ...baseChartOptions().plugins,
            tooltip: {
                callbacks: {
                    title: context => context[0]?.label ?? '-',
                    label: context => `${context.dataset.label}: ${formatNumber(context.raw)}`,
                    afterBody: context => {
                        const item = items[context[0]?.dataIndex ?? 0] ?? {};
                        return [
                            `Pertumbuhan: ${formatGrowth(item.growth_percentage)}`,
                            `Status: ${item.status ?? 'stabil'}`,
                            valueKey === 'total_data'
                                ? `Jumlah data: ${formatNumber(item.total_data)}`
                                : `Total sync: ${formatNumber(item.total_sync)}`,
                        ];
                    },
                },
            },
        },
    };
}

function barOptions(yTitle, horizontal = false) {
    const valueAxis = horizontal ? 'x' : 'y';
    const labelAxis = horizontal ? 'y' : 'x';

    return {
        ...baseChartOptions(),
        indexAxis: horizontal ? 'y' : 'x',
        scales: {
            [labelAxis]: {
                ticks: { autoSkip: false, maxRotation: horizontal ? 0 : 20 },
            },
            [valueAxis]: {
                beginAtZero: true,
                title: { display: true, text: yTitle },
            },
        },
    };
}

function doughnutOptions() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 400 },
        plugins: {
            legend: { position: 'bottom' },
            tooltip: {
                callbacks: {
                    label: context => `${context.label}: ${formatNumber(context.raw)}`,
                },
            },
        },
    };
}

function baseChartOptions() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 400 },
        plugins: {
            legend: { position: 'bottom' },
            tooltip: {
                callbacks: {
                    label: context => `${context.dataset.label}: ${formatNumber(context.raw)}`,
                },
            },
        },
    };
}

async function loadAnalytics(showSuccess = false) {
    const message = byId('analyticsMessage');
    message.textContent = 'Memuat data...';

    try {
        const filters = currentFilters();
        const params = queryString(filters);
        const [
            summary,
            trend,
            sync,
            departmentRisk,
            riskComposition,
            topJobRoleRisk,
            jobSatisfaction,
        ] = await Promise.all([
            fetchJson('/api/analytics/summary'),
            fetchJson(`/api/analytics/trend-data?${params}`),
            fetchJson(`/api/analytics/sync-monthly?${params}`),
            fetchJson(`/api/analytics/department-risk?${params}`),
            fetchJson(`/api/analytics/risk-composition?${params}`),
            fetchJson(`/api/analytics/top-job-role-risk?${params}`),
            fetchJson(`/api/analytics/job-satisfaction?${params}`),
        ]);

        renderSummary(summary);
        waitForChart(() => {
            renderTrendChart(trend);
            renderSyncChart(sync);
            renderDepartmentRiskChart(departmentRisk);
            renderRiskCompositionChart(riskComposition);
            renderTopJobRoleChart(topJobRoleRisk);
            renderJobSatisfactionChart(jobSatisfaction);
        });
        message.textContent = showSuccess ? 'Data berhasil dimuat.' : '';
    } catch (error) {
        message.textContent = error.message || 'Data gagal dimuat.';
    }
}

function bindAnalyticsDashboard() {
    const filter = byId('analyticsFilter');
    const rangeFields = byId('rangeFields');
    const periodFields = byId('periodFields');
    const monthField = byId('analyticsMonth');

    filter.addEventListener('change', () => {
        const isDateRange = filter.value === 'date_range';
        rangeFields.hidden = !isDateRange;
        periodFields.hidden = isDateRange;
        monthField.disabled = filter.value === 'yearly';

        if (filter.value === 'yearly') {
            monthField.value = '';
        }

        if (isDateRange) {
            fillDefaultDateRange();
        }
    });

    byId('applyAnalyticsFilter').addEventListener('click', () => loadAnalytics(true));
    byId('refreshDashboardButton').addEventListener('click', () => loadAnalytics(true));
}

function fillDefaultDateRange() {
    if (byId('startDate').value && byId('endDate').value) {
        return;
    }

    const end = new Date();
    const start = new Date();
    start.setDate(end.getDate() - 30);
    byId('startDate').value = dateInputValue(start);
    byId('endDate').value = dateInputValue(end);
}

function dateInputValue(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function riskClass(level) {
    if (Number(level) === 2) return 'risk-high';
    if (Number(level) === 1) return 'risk-medium';
    return 'risk-low';
}

function periodInfo(data) {
    const labels = {
        daily: 'Harian',
        monthly: 'Bulanan',
        yearly: 'Tahunan',
    };

    return labels[data.aggregation] ?? 'Periode';
}

function bootDashboard() {
    if (!qs('[data-dashboard]')) {
        return;
    }

    bindAnalyticsDashboard();
    loadAnalytics();
    state.refreshTimer = setInterval(() => loadAnalytics(), 45000);
}

document.addEventListener('DOMContentLoaded', bootDashboard);
