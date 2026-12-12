<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Throwable;

class BackupLibrary extends Command
{
    protected $signature = 'library:backup {--keep=14 : Number of snapshots to retain}';
    protected $description = 'Create a consistent private SQLite database snapshot';

    public function handle(): int
    {
        $keep = filter_var($this->option('keep'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($keep === false || DB::connection()->getDriverName() !== 'sqlite'
            || ! is_file(DB::connection()->getDatabaseName())) {
            $this->error('A file-backed SQLite database and positive retention count are required.');
            return self::FAILURE;
        }

        $directory = storage_path('app/private/backups');
        File::ensureDirectoryExists($directory, 0700, true);
        $path = $directory.'/library-'.now()->utc()->format('Ymd-His').'-'.bin2hex(random_bytes(6)).'.sqlite';
        $temporary = $path.'.partial';
        $previousMask = umask(0077);
        try {
            $pdo = DB::connection()->getPdo();
            $pdo->exec('VACUUM INTO '.$pdo->quote($temporary));
            $snapshot = new PDO('sqlite:'.$temporary);
            if ($snapshot->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
                throw new \RuntimeException('Snapshot integrity check failed.');
            }
            $snapshot = null;
            if (! chmod($temporary, 0600) || ! rename($temporary, $path)) {
                throw new \RuntimeException('Unable to secure snapshot.');
            }
            $files = glob($directory.'/library-*.sqlite') ?: [];
            rsort($files, SORT_STRING);
            foreach (array_slice($files, $keep) as $old) {
                if (! unlink($old)) {
                    $this->warn('Could not remove an expired snapshot.');
                }
            }
        } catch (Throwable $exception) {
            if (is_file($temporary)) {
                unlink($temporary);
            }
            report($exception);
            $this->error('Backup failed. Existing snapshots were retained.');
            return self::FAILURE;
        } finally {
            umask($previousMask);
        }
        $this->info('Backup created: '.basename($path));
        return self::SUCCESS;
    }
}
