<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Tests\TestCase;

class BackupRestoreTest extends TestCase
{
    private string $directory;
    private string $originalStorage;
    private string $database;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalStorage = storage_path();
        $this->directory = sys_get_temp_dir().'/library-test-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($this->directory, 0700, true);
        $this->app->useStoragePath($this->directory);
        $this->database = $this->directory.'/library.sqlite';
        touch($this->database);
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->database,
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        $this->app->useStoragePath($this->originalStorage);
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_snapshot_and_offline_restore_round_trip(): void
    {
        DB::table('owners')->insert(['name' => 'Before snapshot']);
        $this->artisan('library:backup')->assertSuccessful();
        $files = glob(storage_path('app/private/backups/library-*.sqlite'));
        $this->assertCount(1, $files);
        $this->assertSame(0600, fileperms($files[0]) & 0777);
        $snapshot = new PDO('sqlite:'.$files[0]);
        $this->assertSame('ok', $snapshot->query('PRAGMA integrity_check')->fetchColumn());
        $snapshot = null;

        DB::table('owners')->insert(['name' => 'After snapshot']);
        $name = basename($files[0]);
        $this->artisan('library:restore', ['snapshot' => $name, '--force' => true])->assertFailed();
        $this->assertDatabaseHas('owners', ['name' => 'After snapshot']);
        $this->artisan('library:restore', ['snapshot' => $name, '--offline' => true, '--force' => true])->assertSuccessful();
        DB::purge('sqlite');
        $this->assertDatabaseHas('owners', ['name' => 'Before snapshot']);
        $this->assertDatabaseMissing('owners', ['name' => 'After snapshot']);
        $rollback = glob(storage_path('app/private/backups/pre-restore-*.sqlite'));
        $this->assertCount(1, $rollback);
        $previous = new PDO('sqlite:'.$rollback[0]);
        $this->assertSame(1, (int) $previous->query("SELECT COUNT(*) FROM owners WHERE name='After snapshot'")->fetchColumn());
    }

    public function test_invalid_snapshot_cannot_replace_database(): void
    {
        DB::table('owners')->insert(['name' => 'Retained']);
        $name = 'library-20260101-000000-0123456789ab.sqlite';
        File::ensureDirectoryExists(storage_path('app/private/backups'), 0700, true);
        file_put_contents(storage_path('app/private/backups/'.$name), 'not sqlite');
        $this->artisan('library:restore', ['snapshot' => $name, '--offline' => true, '--force' => true])->assertFailed();
        $this->assertDatabaseHas('owners', ['name' => 'Retained']);
    }
}
