<?php

namespace App\Console\Commands;

use App\Services\OrderImportService;
use Illuminate\Console\Command;

class BenchmarkImport extends Command
{
    protected $signature = 'benchmark:import {file}';

    protected $description = 'Benchmark legacy order file import';

    public function handle(OrderImportService $importService): int
    {
        $file = $this->argument('file');

        $filePath = base_path($file);

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return self::FAILURE;
        }

        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);

        $result = $importService->import($filePath);

        $elapsedTime = microtime(true) - $startTime;

        $peakMemory = memory_get_peak_usage(true);

        $memoryUsed = $peakMemory - $startMemory;

        $this->newLine();

        $this->info('Import benchmark');

        $this->table(
            ['Metric', 'Result'],
            [
                ['File', basename($filePath)],
                ['Processed lines', $result['processed_lines']],
                ['Valid lines', $result['valid_lines']],
                ['Invalid lines', $result['invalid_lines']],
                ['Time', number_format($elapsedTime, 3) . ' s'],
                ['Peak memory', $this->formatBytes($peakMemory)],
                ['Additional memory', $this->formatBytes($memoryUsed)],
            ]
        );

        return self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        return number_format(
            $bytes / 1024 / 1024,
            2
        ) . ' MB';
    }
}