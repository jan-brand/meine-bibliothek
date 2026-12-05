<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

class RestoreLibrary extends Command
{
    protected $signature = 'library:restore {snapshot : Snapshot basename in private backups} {--offline : Confirm all other database users are stopped} {--force : Skip interactive confirmation}';
    protected $description = 'Restore a verified SQLite snapshot while all other database users are stopped';

    public function handle(): int
    {
        $name = $this->argument('snapshot');
        $directory = storage_path('app/private/backups');
        $target = DB::connection()->getDatabaseName();
        if (! $this->option('offline') || DB::connection()->getDriverName() !== 'sqlite'
            || ! is_file($target) || is_link($target)
            || ! preg_match('/^library-\d{8}-\d{6}-[a-f0-9]{12}\.sqlite$/D', $name)) {
            $this->error('An existing file-backed SQLite database, valid snapshot name and --offline are required.');
            return self::FAILURE;
        }
        $source = $directory.'/'.$name;
        if (! is_file($source) || is_link($source)) {
            $this->error('Snapshot not found.');
            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('Replace the current database with this snapshot?')) {
            return self::FAILURE;
        }

        $temporary = $target.'.restore-'.bin2hex(random_bytes(6));
        $rollback = $directory.'/pre-restore-'.now()->utc()->format('Ymd-His').'-'.bin2hex(random_bytes(6)).'.sqlite';
        $mask = umask(0077);
        try {
            if (! copy($source, $temporary) || ! chmod($temporary, 0600)) {
                throw new \RuntimeException('Cannot stage snapshot.');
            }
            $check = new PDO('sqlite:'.$temporary);
            if ($check->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
                throw new \RuntimeException('Invalid snapshot.');
            }
            $tables = $check->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
            if (array_diff(['books', 'copies', 'users', 'migrations', 'annotations'], $tables)) {
                throw new \RuntimeException('Snapshot is not a library database.');
            }
            $check = null;

            $pdo = DB::connection()->getPdo();
            $pdo->exec('VACUUM INTO '.$pdo->quote($rollback));
            if (! chmod($rollback, 0600)) {
                throw new \RuntimeException('Cannot secure rollback snapshot.');
            }
            $checkpoint = $pdo->query('PRAGMA wal_checkpoint(TRUNCATE)')->fetch(PDO::FETCH_NUM);
            if (($checkpoint[0] ?? 1) !== 0) {
                throw new \RuntimeException('Database busy.');
            }
            $pdo = null;
            DB::disconnect();
            foreach (['-wal', '-shm', '-journal'] as $suffix) {
                if (file_exists($target.$suffix)) {
                    throw new \RuntimeException('SQLite sidecar still present; ensure all database users are stopped.');
                }
            }
            if (! rename($temporary, $target)) {
                throw new \RuntimeException('Cannot replace database.');
            }
        } catch (Throwable $exception) {
            if (is_file($temporary)) {
                unlink($temporary);
            }
            report($exception);
            $this->error('Restore failed. Check the original database and rollback snapshot before restarting.');
            return self::FAILURE;
        } finally {
            umask($mask);
        }
        $this->info('Restored. Rollback snapshot: '.basename($rollback));
        return self::SUCCESS;
    }
}
