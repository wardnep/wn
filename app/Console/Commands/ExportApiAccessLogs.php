<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Rap2hpoutre\FastExcel\FastExcel;
use MongoDB\Client;
use MongoDB\BSON\UTCDateTime;
use Throwable;

class ExportApiAccessLogs extends Command
{
    protected $signature = 'api-logs:export
        {--months=1 : Number of months to include}
        {--extend-from= : Existing .xlsx export for the most recent month to include without querying it again}
        {--output= : Output .xlsx path (defaults to storage/app)}';

    protected $description = 'Export API access log counts by authentication ID and pathname from MongoDB';

    public function handle(): int
    {
        if (! class_exists(Client::class)) {
            $this->error('MongoDB PHP library is missing. Install it with: composer require mongodb/mongodb (and enable ext-mongodb).');
            return self::FAILURE;
        }

        if (! class_exists(FastExcel::class)) {
            $this->error('Excel export library is missing. Install it with: composer require rap2hpoutre/fast-excel.');
            return self::FAILURE;
        }

        $uri = config('services.mongodb.uri');
        $database = config('services.mongodb.database');
        if (! $uri || ! $database) {
            $this->error('Set MONGODB_URI and MONGODB_DATABASE in .env.');
            return self::FAILURE;
        }

        $months = max(1, (int) $this->option('months'));
        $since = CarbonImmutable::now('UTC')->subMonths($months);
        $until = CarbonImmutable::now('UTC');
        $queryUntil = $until;
        $spinnerPid = null;

        try {
            $rowsByKey = [];

            if ($sourcePath = $this->option('extend-from')) {
                $sourcePath = is_file($sourcePath) ? $sourcePath : base_path($sourcePath);
                if (! is_file($sourcePath)) {
                    $this->error('Existing export file not found: '.$sourcePath);
                    return self::FAILURE;
                }
                if ($months < 2) {
                    $this->error('--extend-from requires --months=2 or more.');
                    return self::FAILURE;
                }

                foreach ((new FastExcel())->importLazy($sourcePath) as $record) {
                    $id = (string) ($record['apiauthenticationsid'] ?? '');
                    $pathname = (string) ($record['pathname'] ?? '');
                    $key = json_encode([$id, $pathname]);
                    $rowsByKey[$key] = [
                        'apiauthenticationsid' => $id,
                        'pathname' => $pathname,
                        'count' => (int) ($record['count'] ?? 0),
                    ];
                }

                // The existing file contains the most recent month. Query only the older range.
                $queryUntil = $until->subMonth();
                $this->line('Loaded '.count($rowsByKey).' grouped rows from the existing recent-month export.');
            }

            $client = new Client($uri);
            $collection = $client->selectCollection($database, 'api_access_logs');
            $batchDays = 1;
            $totalBatches = (int) ceil($since->diffInDays($queryUntil) / $batchDays);
            $batchNumber = 0;
            $chunkStart = $since;

            while ($chunkStart->lessThan($queryUntil)) {
                $batchNumber++;
                $chunkEnd = $chunkStart->addDays($batchDays);
                if ($chunkEnd->greaterThan($queryUntil)) {
                    $chunkEnd = $queryUntil;
                }

                $spinnerPid = $this->startSpinner("Aggregating batch {$batchNumber}/{$totalBatches}");
                $cursor = $collection->aggregate([
                    ['$match' => ['updatedat' => [
                        '$gte' => new UTCDateTime($chunkStart->getTimestamp() * 1000),
                        '$lt' => new UTCDateTime($chunkEnd->getTimestamp() * 1000),
                    ]]],
                    ['$group' => [
                        '_id' => [
                            'apiauthenticationsid' => '$apiauthenticationsid',
                            'pathname' => '$pathname',
                        ],
                        'count' => ['$sum' => 1],
                    ]],
                ], ['allowDiskUse' => true]);

                foreach ($cursor as $record) {
                    $id = $record['_id']['apiauthenticationsid'] ?? null;
                    $id = $id === null ? '' : (string) $id;
                    $pathname = (string) ($record['_id']['pathname'] ?? '');
                    $key = json_encode([$id, $pathname]);

                    if (! isset($rowsByKey[$key])) {
                        $rowsByKey[$key] = [
                            'apiauthenticationsid' => $id,
                            'pathname' => $pathname,
                            'count' => 0,
                        ];
                    }
                    $rowsByKey[$key]['count'] += (int) $record['count'];
                }

                $this->stopSpinner($spinnerPid);
                $spinnerPid = null;
                $this->line("Batch {$batchNumber}/{$totalBatches} complete; ".count($rowsByKey).' grouped rows collected.');
                $chunkStart = $chunkEnd;
            }

            $rows = array_values($rowsByKey);

            $output = $this->option('output') ?: storage_path('app/api_access_logs_'.$since->format('Ymd').'_to_'.now('UTC')->format('Ymd').'.xlsx');
            if (! str_ends_with(strtolower($output), '.xlsx')) {
                $output .= '.xlsx';
            }
            $this->line('Writing Excel file...');
            (new FastExcel(collect($rows)))->export($output);

            $this->info('Exported '.count($rows).' grouped rows to '.$output);
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->stopSpinner($spinnerPid);
            $this->error('Export failed: '.$e->getMessage());
            return self::FAILURE;
        }
    }

    private function startSpinner(string $message): ?int
    {
        if (! function_exists('pcntl_fork') || ! function_exists('posix_kill') || ! $this->output->isDecorated()) {
            $this->line($message.'...');
            return null;
        }

        $pid = pcntl_fork();
        if ($pid === -1) {
            $this->line($message.'...');
            return null;
        }

        if ($pid === 0) {
            $frames = ['|', '/', '-', '\\'];
            $index = 0;
            while (true) {
                fwrite(STDOUT, "\r{$message} ".$frames[$index % count($frames)]);
                fflush(STDOUT);
                $index++;
                usleep(120000);
            }
        }

        return $pid;
    }

    private function stopSpinner(?int $pid): void
    {
        if ($pid !== null && function_exists('posix_kill')) {
            posix_kill($pid, SIGTERM);
            if (function_exists('pcntl_waitpid')) {
                pcntl_waitpid($pid, $status);
            }
            fwrite(STDOUT, "\r\033[2K");
            fflush(STDOUT);
        }
    }
}
