<?php

namespace App\Services\HrAnalytics;

use App\Models\Employee;
use App\Models\HrDataSource;
use App\Models\HrSyncLog;
use App\Services\HrAnalytics\Fetchers\CsvUrlHrFetcher;
use App\Services\HrAnalytics\Fetchers\ExternalMysqlHrFetcher;
use App\Services\HrAnalytics\Fetchers\GoogleSheetHrFetcher;
use App\Services\HrAnalytics\Fetchers\JsonApiHrFetcher;
use App\Services\HrAnalytics\Fetchers\LocalCsvFallbackFetcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class HrDataSyncService
{
    public function __construct(
        private readonly HrRowNormalizer $normalizer,
        private readonly CsvUrlHrFetcher $csvUrlFetcher,
        private readonly JsonApiHrFetcher $jsonApiFetcher,
        private readonly GoogleSheetHrFetcher $googleSheetFetcher,
        private readonly LocalCsvFallbackFetcher $localCsvFallbackFetcher,
        private readonly ExternalMysqlHrFetcher $externalMysqlFetcher,
    ) {
    }

    public function syncAll(bool $force = false): array
    {
        $sources = HrDataSource::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($sources->isEmpty()) {
            $this->ensureLocalFallbackSource();
            $sources = HrDataSource::query()->where('is_active', true)->orderBy('id')->get();
        }

        return $sources
            ->filter(fn (HrDataSource $source) => $force || $this->sourceIsDue($source))
            ->map(fn (HrDataSource $source) => $this->syncSource($source))
            ->all();
    }

    public function syncSource(HrDataSource $source): HrSyncLog
    {
        $startedAt = now();
        $log = HrSyncLog::query()->create([
            'source_id' => $source->id,
            'status' => 'running',
            'started_at' => $startedAt,
        ]);

        try {
            $rows = $this->fetchRows($source);
            $result = $this->persistRows($rows, $source);
            $status = $result['total_failed'] > 0 ? 'partial' : 'success';

            $log->update([
                'status' => $status,
                'total_found' => $result['total_found'],
                'total_inserted' => $result['total_inserted'],
                'total_updated' => $result['total_updated'],
                'total_duplicate' => $result['total_duplicate'],
                'total_failed' => $result['total_failed'],
                'error_message' => $result['error_message'],
                'finished_at' => now(),
            ]);

            $source->update([
                'last_synced_at' => now(),
                'last_status' => $status,
                'last_error' => $result['error_message'],
            ]);

            $this->clearDashboardCache();

            Log::info('HR sync completed', [
                'source_id' => $source->id,
                'source_name' => $source->name,
                ...$result,
            ]);
        } catch (Throwable $exception) {
            $message = $this->safeError($exception);

            $log->update([
                'status' => 'failed',
                'error_message' => $message,
                'finished_at' => now(),
            ]);

            $source->update([
                'last_status' => 'failed',
                'last_error' => $message,
            ]);

            Log::error('HR sync failed', [
                'source_id' => $source->id,
                'source_name' => $source->name,
                'error' => $message,
            ]);
        }

        return $log->fresh();
    }

    public function testSource(HrDataSource $source): array
    {
        $rows = $this->fetchRows($source, 5);

        return [
            'ok' => true,
            'total_preview' => count($rows),
            'sample_columns' => array_keys($rows[0] ?? []),
        ];
    }

    public function importUploadedCsv(UploadedFile $file): HrSyncLog
    {
        $startedAt = now();
        $log = HrSyncLog::query()->create([
            'status' => 'running',
            'started_at' => $startedAt,
        ]);

        try {
            $rows = $this->localCsvFallbackFetcher->fromPath($file->getRealPath(), config('hr_analytics.sync_limit'));
            $result = $this->persistRows($rows, null, 'Import Manual CSV', $file->getClientOriginalName());
            $status = $result['total_failed'] > 0 ? 'partial' : 'success';

            $log->update([
                'status' => $status,
                'total_found' => $result['total_found'],
                'total_inserted' => $result['total_inserted'],
                'total_updated' => $result['total_updated'],
                'total_duplicate' => $result['total_duplicate'],
                'total_failed' => $result['total_failed'],
                'error_message' => $result['error_message'],
                'finished_at' => now(),
            ]);

            $this->clearDashboardCache();
        } catch (Throwable $exception) {
            $log->update([
                'status' => 'failed',
                'error_message' => $this->safeError($exception),
                'finished_at' => now(),
            ]);
        }

        return $log->fresh();
    }

    public function ensureLocalFallbackSource(): HrDataSource
    {
        return HrDataSource::query()->firstOrCreate(
            ['name' => 'CSV Lokal Fallback HR Analytics'],
            [
                'type' => 'local_csv_fallback',
                'source_url' => config('hr_analytics.fallback_csv_path'),
                'auth_type' => 'none',
                'is_active' => true,
                'sync_interval_minutes' => config('hr_analytics.scheduler_interval_minutes'),
                'last_status' => 'ready',
            ]
        );
    }

    private function fetchRows(HrDataSource $source, ?int $limit = null): array
    {
        $limit ??= config('hr_analytics.sync_limit');

        return match ($source->type) {
            'csv_url' => $this->csvUrlFetcher->fetch($source, $limit),
            'json_api' => $this->jsonApiFetcher->fetch($source, $limit),
            'google_sheet_csv' => $this->googleSheetFetcher->fetch($source, $limit),
            'mysql_external' => $this->externalMysqlFetcher->fetch($source, $limit),
            'local_csv_fallback' => $this->localCsvFallbackFetcher->fetch($source, $limit),
            default => throw new InvalidArgumentException('Tipe sumber data tidak didukung.'),
        };
    }

    private function persistRows(array $rows, ?HrDataSource $source = null, ?string $sourceName = null, ?string $sourceUrl = null): array
    {
        $totalFound = count($rows);
        $totalDuplicate = 0;
        $totalFailed = 0;
        $errors = [];
        $seen = [];
        $normalizedRows = [];

        foreach ($rows as $row) {
            try {
                $normalized = $this->normalizer->normalize($row, $source, $sourceName, $sourceUrl);

                if (isset($seen[$normalized['unique_hash']])) {
                    $totalDuplicate++;
                    continue;
                }

                $seen[$normalized['unique_hash']] = true;
                $normalizedRows[] = $normalized;
            } catch (Throwable $exception) {
                $totalFailed++;
                if (count($errors) < 3) {
                    $errors[] = $this->safeError($exception);
                }
            }
        }

        $totalInserted = 0;
        $totalUpdated = 0;

        foreach (array_chunk($normalizedRows, 500) as $chunk) {
            $hashes = array_column($chunk, 'unique_hash');
            $existingHashes = Employee::query()
                ->whereIn('unique_hash', $hashes)
                ->pluck('unique_hash')
                ->flip();

            foreach ($chunk as $row) {
                if ($existingHashes->has($row['unique_hash'])) {
                    $totalUpdated++;
                } else {
                    $totalInserted++;
                }
            }

            $timestamp = now();
            $payload = array_map(function (array $row) use ($timestamp): array {
                return [
                    ...$row,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }, $chunk);

            Employee::query()->upsert($payload, ['unique_hash'], [
                'employee_id',
                'full_name',
                'age',
                'gender',
                'department',
                'job_role',
                'education_level',
                'monthly_income',
                'years_at_company',
                'total_working_years',
                'monthly_work_hours',
                'projects_count',
                'job_satisfaction',
                'work_life_balance',
                'overtime',
                'attrition_risk_level',
                'attrition_risk_label',
                'source_name',
                'source_url',
                'imported_at',
                'synced_at',
                'updated_at',
            ]);
        }

        return [
            'total_found' => $totalFound,
            'total_inserted' => $totalInserted,
            'total_updated' => $totalUpdated,
            'total_duplicate' => $totalDuplicate,
            'total_failed' => $totalFailed,
            'error_message' => $errors ? implode(' | ', array_unique($errors)) : null,
        ];
    }

    private function sourceIsDue(HrDataSource $source): bool
    {
        if (! $source->last_synced_at) {
            return true;
        }

        return $source->last_synced_at
            ->addMinutes($source->sync_interval_minutes)
            ->lte(now());
    }

    private function clearDashboardCache(): void
    {
        Cache::forget('hr_dashboard_overview');
        Cache::forget('hr_dashboard_kpi');
        Cache::forget('hr_dashboard_charts');
    }

    private function safeError(Throwable $exception): string
    {
        return str($exception->getMessage())->limit(500, '')->toString();
    }
}
