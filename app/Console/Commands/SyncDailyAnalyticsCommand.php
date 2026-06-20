<?php

namespace App\Console\Commands;

use App\Services\Analytics\AnalyticsGeneratorService;
use Illuminate\Console\Command;

class SyncDailyAnalyticsCommand extends Command
{
    protected $signature = 'analytics:sync-daily';

    protected $description = 'Menambahkan data analytics hari ini jika belum ada.';

    public function handle(AnalyticsGeneratorService $generator): int
    {
        $result = $generator->syncDaily();

        $this->info('Sync analytics harian selesai.');
        $this->table(
            ['Item', 'Jumlah'],
            [
                ['Data harian baru', $result['daily_created']],
                ['Sync bulanan baru', $result['sync_created']],
                ['Sync bulanan update', $result['sync_updated']],
            ]
        );

        return self::SUCCESS;
    }
}
