const state = {
    data: null,
    charts: {},
    page: 1,
    perPage: 25,
};

const chartPalette = {
    low: '#198754',
    medium: '#ffc107',
    high: '#dc3545',
    primary: '#0d6efd',
    secondary: '#6c757d',
    warning: '#fd7e14',
};

function parseCsv(text) {
    const lines = text.trim().split(/\r?\n/);
    const headers = lines.shift().split(',').map(item => item.trim());

    return lines
        .filter(line => line.trim() !== '')
        .map(line => {
            const values = line.split(',');
            return Object.fromEntries(headers.map((header, index) => [header, values[index] ?? '']));
        });
}

function average(sum, count) {
    return count > 0 ? Number((sum / count).toFixed(2)) : 0;
}

function ageGroup(age) {
    if (age < 25) return '< 25 Tahun';
    if (age <= 34) return '25-34 Tahun';
    if (age <= 44) return '35-44 Tahun';
    if (age <= 54) return '45-54 Tahun';
    return '55+ Tahun';
}

function riskLabel(level) {
    return ['Low Risk', 'Medium Risk', 'High Risk'][Number(level)] ?? 'Unknown';
}

function riskTone(level) {
    return ['Aman', 'Perlu Dipantau', 'Kritis'][Number(level)] ?? '-';
}

function incrementRiskBucket(bucket, key, risk) {
    if (!bucket[key]) {
        bucket[key] = { label: key, low: 0, medium: 0, high: 0, total: 0 };
    }

    const field = risk === 0 ? 'low' : risk === 1 ? 'medium' : 'high';
    bucket[key][field] += 1;
    bucket[key].total += 1;
}

function appendMetric(bucket, risk, metric, value) {
    if (!bucket[risk]) bucket[risk] = {};
    if (!bucket[risk][metric]) bucket[risk][metric] = { sum: 0, count: 0 };

    bucket[risk][metric].sum += value;
    bucket[risk][metric].count += 1;
}

function formatRiskBuckets(bucket) {
    return Object.values(bucket)
        .map(item => ({
            ...item,
            high_percentage: item.total > 0 ? Number(((item.high / item.total) * 100).toFixed(2)) : 0,
        }))
        .sort((a, b) => b.high - a.high);
}

function formatMetricAverages(bucket, metrics) {
    return [0, 1, 2].map(risk => {
        const row = { level: risk, label: riskLabel(risk) };
        metrics.forEach(metric => {
            row[metric] = average(bucket[risk]?.[metric]?.sum ?? 0, bucket[risk]?.[metric]?.count ?? 0);
        });
        return row;
    });
}

function buildAnalytics(rows) {
    const total = rows.length;
    const riskCounts = [0, 0, 0];
    const byRole = {};
    const byAgeGroup = {};
    const workloadByRisk = {};
    const satisfactionByRisk = {};
    const employees = [];
    const highRiskEmployees = [];

    let sumAge = 0;
    let sumIncome = 0;
    let sumHours = 0;
    let sumSatisfaction = 0;
    let sumWorkLife = 0;
    let sumDistance = 0;

    rows.forEach(row => {
        let risk = Number(row.Attrition_Risk_Level);
        risk = [0, 1, 2].includes(risk) ? risk : 0;

        const age = Number(row.Age) || 0;
        const income = Number(row.Monthly_Income) || 0;
        const hours = Number(row.Avg_Monthly_Hours) || 0;
        const projects = Number(row.Num_Projects) || 0;
        const satisfaction = Number(row.Job_Satisfaction) || 0;
        const workLife = Number(row.Work_Life_Balance) || 0;
        const distance = Number(row.Distance_From_Home_KM) || 0;
        const role = row.Job_Role || 'Tidak diketahui';
        const gender = row.Gender || '-';

        riskCounts[risk] += 1;
        incrementRiskBucket(byRole, role, risk);
        incrementRiskBucket(byAgeGroup, ageGroup(age), risk);
        appendMetric(workloadByRisk, risk, 'hours', hours);
        appendMetric(workloadByRisk, risk, 'projects', projects);
        appendMetric(satisfactionByRisk, risk, 'job_satisfaction', satisfaction);
        appendMetric(satisfactionByRisk, risk, 'work_life_balance', workLife);

        sumAge += age;
        sumIncome += income;
        sumHours += hours;
        sumSatisfaction += satisfaction;
        sumWorkLife += workLife;
        sumDistance += distance;

        const employee = {
            employee_id: row.Employee_ID || '-',
            age,
            gender,
            job_role: role,
            monthly_income: income,
            job_satisfaction: satisfaction,
            work_life_balance: workLife,
            distance_from_home_km: distance,
            num_projects: projects,
            avg_monthly_hours: hours,
            years_at_company: Number(row.Years_at_Company) || 0,
            years_since_last_promotion: Number(row.Years_Since_Last_Promotion) || 0,
            training_times_last_year: Number(row.Training_Times_Last_Year) || 0,
            education_level: Number(row.Education_Level) || 0,
            risk_level: risk,
            risk_label: riskLabel(risk),
            risk_tone: riskTone(risk),
        };

        employees.push(employee);
        if (risk === 2) highRiskEmployees.push(employee);
    });

    const riskByRole = formatRiskBuckets(byRole);
    const topRole = riskByRole[0] ?? { label: '-', high: 0, high_percentage: 0 };
    const highPercent = total > 0 ? Number(((riskCounts[2] / total) * 100).toFixed(2)) : 0;
    const highHours = average(workloadByRisk[2]?.hours?.sum ?? 0, workloadByRisk[2]?.hours?.count ?? 0);
    const lowHours = average(workloadByRisk[0]?.hours?.sum ?? 0, workloadByRisk[0]?.hours?.count ?? 0);
    const highSatisfaction = average(satisfactionByRisk[2]?.job_satisfaction?.sum ?? 0, satisfactionByRisk[2]?.job_satisfaction?.count ?? 0);
    const lowSatisfaction = average(satisfactionByRisk[0]?.job_satisfaction?.sum ?? 0, satisfactionByRisk[0]?.job_satisfaction?.count ?? 0);
    const riskStatus = highPercent >= 20 ? 'tinggi' : highPercent >= 10 ? 'cukup tinggi' : 'masih rendah';
    const workloadNote = highHours > lowHours
        ? 'Jam kerja kelompok High Risk lebih besar, jadi beban kerja perlu dicek lebih dulu.'
        : 'Jam kerja High Risk tidak lebih besar dari Low Risk, jadi penyebab lain seperti kepuasan dan promosi perlu dilihat.';
    const satisfactionNote = highSatisfaction < lowSatisfaction
        ? 'Kepuasan kerja High Risk lebih rendah dari Low Risk, sehingga engagement menjadi prioritas.'
        : 'Kepuasan kerja High Risk tidak lebih rendah dari Low Risk, jadi analisis bisa lanjut ke faktor jarak, promosi, atau training.';

    highRiskEmployees.sort((a, b) =>
        (a.job_satisfaction - b.job_satisfaction) ||
        (a.work_life_balance - b.work_life_balance) ||
        (b.avg_monthly_hours - a.avg_monthly_hours)
    );

    return {
        metadata: {
            title: 'Human Resource Analytics',
            dataset_rows: total,
            csv_file: 'hr_employee_attrition_data.csv',
            target: 'Attrition_Risk_Level: 0 Low, 1 Medium, 2 High',
        },
        kpi: {
            total_employees: total,
            high_risk: riskCounts[2],
            medium_risk: riskCounts[1],
            low_risk: riskCounts[0],
            high_risk_percentage: highPercent,
            avg_age: average(sumAge, total),
            avg_monthly_income: average(sumIncome, total),
            avg_monthly_hours: average(sumHours, total),
            avg_job_satisfaction: average(sumSatisfaction, total),
            avg_work_life_balance: average(sumWorkLife, total),
            avg_distance_from_home: average(sumDistance, total),
        },
        risk_summary: [0, 1, 2].map(risk => ({
            level: risk,
            label: riskLabel(risk),
            count: riskCounts[risk],
            percentage: total > 0 ? Number(((riskCounts[risk] / total) * 100).toFixed(2)) : 0,
        })),
        risk_by_role: riskByRole,
        risk_by_age_group: formatRiskBuckets(byAgeGroup),
        workload_by_risk: formatMetricAverages(workloadByRisk, ['hours', 'projects']),
        satisfaction_by_risk: formatMetricAverages(satisfactionByRisk, ['job_satisfaction', 'work_life_balance']),
        employees,
        high_risk_employees: highRiskEmployees,
        priority_employees: highRiskEmployees.slice(0, 25),
        insights: [
            `Persentase High Risk adalah ${highPercent}% dan statusnya ${riskStatus}. Angka ini dihitung dari jumlah High Risk dibagi total karyawan.`,
            `Role dengan jumlah High Risk terbesar adalah ${topRole.label} sebanyak ${topRole.high} karyawan (${topRole.high_percentage}% dari role tersebut).`,
            `Rata-rata jam kerja High Risk adalah ${highHours} jam/bulan, sedangkan Low Risk ${lowHours} jam/bulan. ${workloadNote}`,
            `Rata-rata kepuasan kerja High Risk adalah ${highSatisfaction}, sedangkan Low Risk ${lowSatisfaction}. ${satisfactionNote}`,
        ],
    };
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

function rupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);
}

function riskClass(level) {
    if (Number(level) === 2) return 'risk-high';
    if (Number(level) === 1) return 'risk-medium';
    return 'risk-low';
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
    }
}

function renderKpi(kpi) {
    const items = [
        ['Total Karyawan', formatNumber(kpi.total_employees), 'Semua baris dari CSV'],
        ['Low Risk', formatNumber(kpi.low_risk), 'Risiko keluar rendah'],
        ['Medium Risk', formatNumber(kpi.medium_risk), 'Perlu dipantau HR'],
        ['High Risk', formatNumber(kpi.high_risk), `${formatDecimal(kpi.high_risk_percentage)}% dari total`],
    ];

    document.getElementById('kpiGrid').innerHTML = items.map(([label, value, note]) => `
        <article class="kpi-card">
            <span>${label}</span>
            <strong>${value}</strong>
            <small>${note}</small>
        </article>
    `).join('');
}

function renderRiskChart(riskSummary) {
    destroyChart('riskChart');

    state.charts.riskChart = new Chart(document.getElementById('riskChart'), {
        type: 'pie',
        data: {
            labels: riskSummary.map(item => item.label),
            datasets: [{
                data: riskSummary.map(item => item.count),
                backgroundColor: [chartPalette.low, chartPalette.medium, chartPalette.high],
                borderColor: '#ffffff',
                borderWidth: 2,
            }],
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } },
    });
}

function renderRoleChart(roleData) {
    destroyChart('roleChart');
    const canvas = document.getElementById('roleChart');
    canvas.height = Math.max(260, roleData.length * 34);

    state.charts.roleChart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: roleData.map(item => item.label),
            datasets: [
                { label: 'Low Risk', data: roleData.map(item => item.low), backgroundColor: chartPalette.low },
                { label: 'Medium Risk', data: roleData.map(item => item.medium), backgroundColor: chartPalette.medium },
                { label: 'High Risk', data: roleData.map(item => item.high), backgroundColor: chartPalette.high },
            ],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            scales: {
                x: { beginAtZero: true, stacked: true },
                y: { stacked: true, ticks: { autoSkip: false } },
            },
            plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                    callbacks: {
                        afterLabel: context => {
                            const item = roleData[context.dataIndex];
                            return `Total role: ${formatNumber(item.total)} karyawan`;
                        },
                    },
                },
            },
        },
    });
}

function renderRoleSummary(roleData) {
    document.getElementById('roleSummary').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Job Role</th>
                    <th>Low</th>
                    <th>Medium</th>
                    <th>High</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                ${roleData.map(role => `
                    <tr>
                        <td>${escapeHtml(role.label)}</td>
                        <td>${formatNumber(role.low)}</td>
                        <td>${formatNumber(role.medium)}</td>
                        <td>${formatNumber(role.high)}</td>
                        <td>${formatNumber(role.total)}</td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
    `;
}

function renderHoursChart(workload) {
    destroyChart('hoursChart');

    state.charts.hoursChart = new Chart(document.getElementById('hoursChart'), {
        type: 'bar',
        data: {
            labels: workload.map(item => item.label),
            datasets: [
                { label: 'Rata-rata Jam', data: workload.map(item => item.hours), backgroundColor: chartPalette.primary },
                { label: 'Rata-rata Project', data: workload.map(item => item.projects), backgroundColor: chartPalette.secondary, yAxisID: 'projects' },
            ],
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Jam/Bulan' } },
                projects: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, title: { display: true, text: 'Project' } },
            },
            plugins: { legend: { position: 'bottom' } },
        },
    });
}

function renderSatisfactionChart(satisfaction) {
    destroyChart('satisfactionChart');

    state.charts.satisfactionChart = new Chart(document.getElementById('satisfactionChart'), {
        type: 'bar',
        data: {
            labels: satisfaction.map(item => item.label),
            datasets: [
                { label: 'Job Satisfaction', data: satisfaction.map(item => item.job_satisfaction), backgroundColor: chartPalette.primary },
                { label: 'Work-Life Balance', data: satisfaction.map(item => item.work_life_balance), backgroundColor: chartPalette.warning },
            ],
        },
        options: { responsive: true, scales: { y: { min: 0, max: 5, ticks: { stepSize: 1 } } }, plugins: { legend: { position: 'bottom' } } },
    });
}

function renderWellbeingSummary(satisfaction) {
    const low = satisfaction.find(item => Number(item.level) === 0) ?? {};
    const high = satisfaction.find(item => Number(item.level) === 2) ?? {};
    const satisfactionGap = Number(high.job_satisfaction ?? 0) - Number(low.job_satisfaction ?? 0);
    const balanceGap = Number(high.work_life_balance ?? 0) - Number(low.work_life_balance ?? 0);

    const cards = satisfaction.map(item => `
        <div>
            <span>${escapeHtml(item.label)}</span>
            <strong>${formatDecimal(item.job_satisfaction)} / ${formatDecimal(item.work_life_balance)}</strong>
            <small>Job Satisfaction / WLB</small>
        </div>
    `).join('');

    document.getElementById('wellbeingSummary').innerHTML = `
        ${cards}
        <div>
            <span>Selisih High - Low</span>
            <strong>${formatDecimal(satisfactionGap)} / ${formatDecimal(balanceGap)}</strong>
            <small>Nilai negatif berarti High Risk lebih rendah</small>
        </div>
    `;
}

function renderAgeChart(ageData) {
    destroyChart('ageChart');

    state.charts.ageChart = new Chart(document.getElementById('ageChart'), {
        type: 'bar',
        data: {
            labels: ageData.map(item => item.label),
            datasets: [
                { label: 'Low', data: ageData.map(item => item.low), backgroundColor: chartPalette.low },
                { label: 'Medium', data: ageData.map(item => item.medium), backgroundColor: chartPalette.medium },
                { label: 'High', data: ageData.map(item => item.high), backgroundColor: chartPalette.high },
            ],
        },
        options: { responsive: true, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } }, plugins: { legend: { position: 'bottom' } } },
    });
}

function renderInsights(insights) {
    document.getElementById('insightList').innerHTML = insights.map((item, index) => `
        <article class="insight-item">
            <button class="insight-toggle" type="button" aria-expanded="${index === 0 ? 'true' : 'false'}">
                <span>Insight ${index + 1}</span>
                <strong>${index === 0 ? '-' : '+'}</strong>
            </button>
            <p ${index === 0 ? '' : 'hidden'}>${escapeHtml(item)}</p>
        </article>
    `).join('');

    document.querySelectorAll('.insight-toggle').forEach(button => {
        button.addEventListener('click', () => {
            const body = button.nextElementSibling;
            const isOpen = button.getAttribute('aria-expanded') === 'true';

            button.setAttribute('aria-expanded', String(!isOpen));
            button.querySelector('strong').textContent = isOpen ? '+' : '-';
            body.hidden = isOpen;
        });
    });
}

function populateRoleFilter(roleData) {
    const select = document.getElementById('roleFilter');
    const options = roleData.map(role => `<option value="${escapeHtml(role.label)}">${escapeHtml(role.label)}</option>`).join('');
    select.innerHTML = `<option value="all">Semua Job Role</option>${options}`;
}

function getFilteredRows() {
    const role = document.getElementById('roleFilter').value;
    const risk = document.getElementById('riskFilter').value;
    const keyword = document.getElementById('searchInput').value.trim().toLowerCase();

    return (state.data?.employees ?? []).filter(row => {
        const matchRole = role === 'all' || row.job_role === role;
        const matchRisk = risk === 'all' || String(row.risk_level) === risk;
        const text = [
            row.employee_id,
            row.job_role,
            row.gender,
            row.risk_label,
            row.education_level,
        ].join(' ').toLowerCase();
        const matchKeyword = keyword === '' || text.includes(keyword);

        return matchRole && matchRisk && matchKeyword;
    });
}

function renderTable() {
    const rows = getFilteredRows();
    const totalRows = rows.length;
    const pageCount = Math.max(1, Math.ceil(totalRows / state.perPage));
    state.page = Math.min(state.page, pageCount);

    const startIndex = (state.page - 1) * state.perPage;
    const pageRows = rows.slice(startIndex, startIndex + state.perPage);
    const firstRow = totalRows === 0 ? 0 : startIndex + 1;
    const lastRow = Math.min(startIndex + state.perPage, totalRows);

    document.getElementById('employeeTable').innerHTML = pageRows.map(row => `
        <tr>
            <td><strong>${escapeHtml(row.employee_id)}</strong></td>
            <td>${escapeHtml(row.job_role)}</td>
            <td>${escapeHtml(row.gender)}</td>
            <td>${formatNumber(row.age)}</td>
            <td>${rupiah(row.monthly_income)}</td>
            <td>${formatDecimal(row.job_satisfaction)}</td>
            <td>${formatDecimal(row.work_life_balance)}</td>
            <td>${formatDecimal(row.avg_monthly_hours)}</td>
            <td>${formatDecimal(row.num_projects)}</td>
            <td><span class="risk-badge ${riskClass(row.risk_level)}">${escapeHtml(row.risk_label)}</span></td>
        </tr>
    `).join('') || `
        <tr>
            <td colspan="10">Tidak ada data yang sesuai dengan filter.</td>
        </tr>
    `;

    document.getElementById('tableInfo').textContent = `Menampilkan ${formatNumber(firstRow)}-${formatNumber(lastRow)} dari ${formatNumber(totalRows)} data`;
    document.getElementById('pageInfo').textContent = `Halaman ${formatNumber(state.page)} dari ${formatNumber(pageCount)}`;
    document.getElementById('prevPage').disabled = state.page <= 1;
    document.getElementById('nextPage').disabled = state.page >= pageCount;
}

function resetPageAndRender() {
    state.page = 1;
    state.perPage = Number(document.getElementById('pageSize').value);
    renderTable();
}

function bindFilters() {
    document.getElementById('searchInput').addEventListener('input', resetPageAndRender);
    document.getElementById('roleFilter').addEventListener('change', resetPageAndRender);
    document.getElementById('riskFilter').addEventListener('change', resetPageAndRender);
    document.getElementById('pageSize').addEventListener('change', resetPageAndRender);
    document.getElementById('prevPage').addEventListener('click', () => {
        state.page -= 1;
        renderTable();
    });
    document.getElementById('nextPage').addEventListener('click', () => {
        state.page += 1;
        renderTable();
    });
    document.getElementById('resetFilter').addEventListener('click', () => {
        document.getElementById('searchInput').value = '';
        document.getElementById('roleFilter').value = 'all';
        document.getElementById('riskFilter').value = 'all';
        document.getElementById('pageSize').value = '25';
        resetPageAndRender();
    });
}

function renderDashboard(data) {
    state.data = data;
    renderKpi(data.kpi);
    populateRoleFilter(data.risk_by_role);
    renderInsights(data.insights);
    renderWellbeingSummary(data.satisfaction_by_risk);
    resetPageAndRender();

    waitForChart(() => {
        renderRiskChart(data.risk_summary);
        renderRoleChart(data.risk_by_role);
        renderRoleSummary(data.risk_by_role);
        renderHoursChart(data.workload_by_risk);
        renderSatisfactionChart(data.satisfaction_by_risk);
        renderAgeChart(data.risk_by_age_group);
    });
}

async function boot() {
    document.getElementById('kpiGrid').innerHTML = '<div class="loading">Memuat data CSV...</div>';

    try {
        const response = await fetch('/data/hr_employee_attrition_data.csv');
        if (!response.ok) throw new Error('CSV tidak dapat dibaca.');
        const csv = await response.text();
        renderDashboard(buildAnalytics(parseCsv(csv)));
        bindFilters();
    } catch (error) {
        document.getElementById('kpiGrid').innerHTML = `<div class="error-state">${escapeHtml(error.message)}</div>`;
        console.error(error);
    }
}

document.addEventListener('DOMContentLoaded', boot);
