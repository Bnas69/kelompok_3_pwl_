@extends('layouts.app')

@section('title', 'Dashboard HR')

@section('content')
<section class="page-header dashboard-heading" data-dashboard>
    <div>
        <p class="eyebrow">Kelompok 3 - {{ $course }}</p>
        <h1>Dashboard HR</h1>
        <p>Ringkasan data karyawan dan risiko turnover. Data analytics ini digunakan sebagai simulasi pembaruan data.</p>
        <div class="member-list">
            <span>{{ $group }}</span>
            @foreach ($members as $member)
                <strong>{{ $member }}</strong>
            @endforeach
        </div>
    </div>
    <div class="updated-box">
        <span>Terakhir Diperbarui</span>
        <strong id="analyticsUpdatedAt">Memuat...</strong>
        <small>Auto-refresh tiap 45 detik</small>
    </div>
</section>

<section class="kpi-grid analytics-summary-grid" id="analyticsSummaryGrid" aria-label="Ringkasan analytics">
    <div class="loading">Memuat ringkasan data...</div>
</section>

<section class="toolbar-card analytics-filter">
    <div>
        <label for="analyticsFilter">Filter Data</label>
        <select id="analyticsFilter">
            <option value="daily">Per Hari</option>
            <option value="monthly" selected>Per Bulan</option>
            <option value="yearly">Per Tahun</option>
            <option value="date_range">Rentang Tanggal</option>
        </select>
    </div>
    <div class="period-fields" id="periodFields">
        <div>
            <label for="analyticsYear">Pilih Tahun</label>
            <select id="analyticsYear">
                <option value="">Semua Tahun</option>
                @for ($year = now()->year; $year >= 2005; $year--)
                    <option value="{{ $year }}">{{ $year }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label for="analyticsMonth">Pilih Bulan</label>
            <select id="analyticsMonth">
                <option value="">Semua Bulan</option>
                @foreach ([1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'] as $number => $month)
                    <option value="{{ $number }}">{{ $month }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="range-fields" id="rangeFields" hidden>
        <div>
            <label for="startDate">Tanggal Awal</label>
            <input id="startDate" type="date">
        </div>
        <div>
            <label for="endDate">Tanggal Akhir</label>
            <input id="endDate" type="date">
        </div>
    </div>
    <button id="applyAnalyticsFilter" type="button">Tampilkan</button>
    <button id="refreshDashboardButton" type="button" class="button-secondary">Refresh</button>
    <span id="analyticsMessage" class="inline-status"></span>
</section>

<section class="content-grid two-columns analytics-charts">
    <article class="chart-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Tren Data Karyawan</p>
                <h2>Jumlah Data dari Waktu ke Waktu</h2>
            </div>
            <span class="table-note" id="trendInfo">-</span>
        </div>
        <div class="chart-box">
            <canvas id="trendDataChart"></canvas>
        </div>
        <div class="chart-empty" data-chart-empty="trendDataChart" hidden>Tidak ada data pada periode ini.</div>
    </article>

    <article class="chart-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Tren Sync Bulanan</p>
                <h2>Proses Pembaruan Data</h2>
            </div>
            <span class="table-note" id="syncInfo">-</span>
        </div>
        <div class="chart-box">
            <canvas id="syncMonthlyChart"></canvas>
        </div>
        <div class="chart-empty" data-chart-empty="syncMonthlyChart" hidden>Tidak ada data sync pada periode ini.</div>
    </article>
</section>

<section class="content-grid two-columns analytics-charts">
    <article class="chart-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Risiko per Departemen</p>
                <h2>Risiko Turnover per Departemen</h2>
            </div>
        </div>
        <div class="chart-box">
            <canvas id="departmentRiskChart"></canvas>
        </div>
        <div class="chart-empty" data-chart-empty="departmentRiskChart" hidden>Tidak ada data risiko departemen.</div>
    </article>

    <article class="chart-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Komposisi Risiko</p>
                <h2>Komposisi Risk Level</h2>
            </div>
        </div>
        <div class="chart-box compact-chart">
            <canvas id="riskCompositionChart"></canvas>
        </div>
        <div class="chart-empty" data-chart-empty="riskCompositionChart" hidden>Tidak ada data risk level.</div>
    </article>
</section>

<section class="content-grid two-columns analytics-charts">
    <article class="chart-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Job Role</p>
                <h2>Top 5 Job Role High Risk</h2>
            </div>
        </div>
        <div class="chart-box">
            <canvas id="topJobRoleChart"></canvas>
        </div>
        <div class="chart-empty" data-chart-empty="topJobRoleChart" hidden>Tidak ada data job role high risk.</div>
    </article>

    <article class="chart-card">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Kepuasan Kerja</p>
                <h2>Kepuasan Kerja per Departemen</h2>
            </div>
        </div>
        <div class="chart-box">
            <canvas id="jobSatisfactionChart"></canvas>
        </div>
        <div class="chart-empty" data-chart-empty="jobSatisfactionChart" hidden>Tidak ada data kepuasan kerja.</div>
    </article>
</section>

<section class="table-card">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Data Terbaru</p>
            <h2>Data Karyawan Terbaru</h2>
        </div>
        <span class="table-note">Simulasi pembaruan data</span>
    </div>
    <div class="table-wrapper compact-wrapper">
        <table class="compact-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Departemen</th>
                    <th>Job Role</th>
                    <th>Risk Level</th>
                    <th>Terakhir Sync</th>
                </tr>
            </thead>
            <tbody id="recentDataTable">
                <tr><td colspan="5">Memuat data...</td></tr>
            </tbody>
        </table>
    </div>
</section>
@endsection
