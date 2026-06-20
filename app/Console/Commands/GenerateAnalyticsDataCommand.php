<?php

namespace App\Console\Commands;

use App\Services\Analytics\AnalyticsGeneratorService;
use Illuminate\Console\Command;

class GenerateAnalyticsDataCommand extends Command
{
    protected $signature = 'analytics:generate';

    protected $description = 'Generate dataset analytics simulasi dari 2005 sampai hari ini.';

    public function handle(AnalyticsGeneratorService $generator): int
    {
        $result = $generator->generateHistorical();

        $this->info('Generate analytics selesai.');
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
