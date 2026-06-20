<?php

use App\Http\Controllers\HrAnalyticsController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\HrDataSourceController;
use App\Http\Controllers\HrExportController;
use App\Http\Controllers\HrImportController;
use App\Http\Controllers\HrPageController;
use App\Http\Controllers\HrSettingsController;
use App\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->middleware('throttle:login')->name('login.submit');

Route::middleware('hr.auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', [HrAnalyticsController::class, 'index'])->name('dashboard');

    Route::get('/data-karyawan', [HrPageController::class, 'employees'])->name('employees.index');
    Route::get('/risiko-turnover', [HrPageController::class, 'risks'])->name('risks.index');
    Route::get('/analisis-faktor', [HrPageController::class, 'factors'])->name('factors.index');
    Route::get('/tentang-project', [HrPageController::class, 'about'])->name('about');
    Route::get('/profil-kelompok', [HrPageController::class, 'profile'])->name('profile');

    Route::get('/export-laporan', [HrExportController::class, 'index'])->name('exports.index');
    Route::get('/exports/employees.csv', [HrExportController::class, 'employeesCsv'])->name('exports.employees');
    Route::get('/exports/high-risk.csv', [HrExportController::class, 'highRiskCsv'])->name('exports.high-risk');
    Route::get('/exports/summary-pdf', [HrExportController::class, 'summaryPdf'])->name('exports.summary-pdf');

    Route::get('/api/hr-analytics', [HrAnalyticsController::class, 'analytics'])->name('api.hr-analytics');
    Route::get('/api/hr-analytics/kpi', [HrAnalyticsController::class, 'kpi'])->name('api.hr-analytics.kpi');
    Route::get('/api/hr-analytics/charts', [HrAnalyticsController::class, 'charts'])->name('api.hr-analytics.charts');
    Route::get('/api/hr-analytics/employees', [HrAnalyticsController::class, 'employees'])->name('api.hr-analytics.employees');
    Route::get('/api/analytics/summary', [AnalyticsController::class, 'summary'])->name('api.analytics.summary');
    Route::get('/api/analytics/trend-data', [AnalyticsController::class, 'trendData'])->name('api.analytics.trend-data');
    Route::get('/api/analytics/sync-monthly', [AnalyticsController::class, 'syncMonthly'])->name('api.analytics.sync-monthly');
    Route::get('/api/analytics/department-risk', [AnalyticsController::class, 'departmentRisk'])->name('api.analytics.department-risk');
    Route::get('/api/analytics/risk-composition', [AnalyticsController::class, 'riskComposition'])->name('api.analytics.risk-composition');
    Route::get('/api/analytics/top-job-role-risk', [AnalyticsController::class, 'topJobRoleRisk'])->name('api.analytics.top-job-role-risk');
    Route::get('/api/analytics/job-satisfaction', [AnalyticsController::class, 'jobSatisfaction'])->name('api.analytics.job-satisfaction');

    Route::middleware('hr.auth:admin')->group(function (): void {
        Route::get('/sync-logs', [HrPageController::class, 'logs'])->name('sync-logs.index');

        Route::get('/setting', [HrSettingsController::class, 'index'])->name('settings');
        Route::patch('/setting/profile', [HrSettingsController::class, 'updateProfile'])
            ->middleware('throttle:sensitive-action')
            ->name('settings.profile.update');
        Route::patch('/setting/password', [HrSettingsController::class, 'updatePassword'])
            ->middleware('throttle:sensitive-action')
            ->name('settings.password.update');
        Route::patch('/setting/preferensi', [HrSettingsController::class, 'updatePreferences'])
            ->middleware('throttle:sensitive-action')
            ->name('settings.preferences.update');

        Route::resource('data-sources', HrDataSourceController::class)
            ->parameters(['data-sources' => 'dataSource'])
            ->except(['show']);
        Route::post('/data-sources/{dataSource}/test', [HrDataSourceController::class, 'test'])
            ->middleware('throttle:sensitive-action')
            ->name('data-sources.test');
        Route::post('/data-sources/{dataSource}/sync', [HrDataSourceController::class, 'sync'])
            ->middleware('throttle:manual-sync')
            ->name('data-sources.sync');

        Route::get('/import', [HrImportController::class, 'index'])->name('import.index');
        Route::post('/import/fallback', [HrImportController::class, 'importFallback'])
            ->middleware('throttle:manual-sync')
            ->name('import.fallback');
        Route::post('/import/upload', [HrImportController::class, 'upload'])
            ->middleware('throttle:sensitive-action')
            ->name('import.upload');
        Route::get('/download-template', [HrImportController::class, 'template'])->name('template.download');

        Route::post('/api/hr-analytics/sync-now', [HrAnalyticsController::class, 'syncNow'])
            ->middleware('throttle:manual-sync')
            ->name('api.hr-analytics.sync-now');
        Route::get('/api/hr-analytics/sync-logs', [HrAnalyticsController::class, 'syncLogs'])->name('api.hr-analytics.sync-logs');
    });
});
