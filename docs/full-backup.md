# Full library backup

Requires PHP ZIP and file-backed SQLite. Run `php artisan migrate` before the first full backup.

- Daily database snapshots remain unchanged (14 retained).
- `php artisan library:backup-full` creates a ZIP of a consistent SQLite snapshot and all referenced immutable digital media, including soft-deleted media. Default retention: 7 archives.
- Weekly scheduled execution: Sunday 04:00 Europe/Berlin, only while the Laravel scheduler is running.
- Archives: storage/app/private/full-backups. Never expose this directory via Apache, Caddy or a storage link.
- Verify with `php artisan library:backup-verify "path/to/archive.zip"`.
- SHA-256 detects corruption, not malicious tampering by someone who can replace the archive and manifest. Archives are NOT encrypted. Store external copies on encrypted storage with restricted access.

## Manual recovery (offline only)

Stop all app processes, scheduler and workers. Verify the archive before extraction. Keep a separate copy of the current database, digital directory, and application configuration. Extract into a fresh private staging directory. Copy verified digital/media files into storage/app/private/digital/media without deleting any existing files; if a path exists with a different checksum, stop and investigate. Copy the extracted database.sqlite into storage/app/private/backups with a unique filename matching library-YYYYMMDD-HHMMSS-12hex.sqlite. Run the existing library:restore command with that basename and --offline. Run php artisan migrate before restarting. Test downloads and logins. Do not delete the previous database or files until recovery is validated. The automated alternative is documented below.

## Windows

Check `php -m | findstr /I zip`. If absent, enable extension=zip in the PHP configuration shown by `php --ini`. Run `php artisan schedule:work` in a separate CMD window for local scheduled operation; it does not run when the PC is off.

## Encrypted external copy

Requires PHP sodium. Create a key once, outside the repository and web root:
`php artisan library:backup-key "C:\Users\YOURNAME\library-backup.key"`
Keep independent protected copies of this key. It is not the Laravel APP_KEY. Losing the key makes encrypted backups unrecoverable. Do not store it alongside the external archive.

`php artisan library:backup-encrypted "path/to/full.zip" "E:\LibraryBackups\full.libbackup" --key-file="C:\Users\YOURNAME\library-backup.key"`

The destination directory must already exist. The command verifies the ZIP and authenticates a decryption round trip before publishing. The original ZIP remains unencrypted. External copies may also be scheduled as described below; no automatic remote deletion is configured.

## Automated full restore

Stop the web server, scheduler and workers. With the existing SQLite database available, run:
`php artisan library:restore-full "path/to/full.zip" --offline`
or
`php artisan library:restore-full "E:\LibraryBackups\full.libbackup" --key-file="C:\Users\YOURNAME\library-backup.key" --offline`
The command verifies the archive, creates a full rollback archive and preserves existing digital files. It aborts on conflicting file contents. New files copied before a failed database restore may remain unreferenced; no existing media are removed. A missing database can be recovered using library:recover; for a corrupt database move it and all sidecars aside first. Run migrations after success before restarting. Keep the Laravel application configuration and APP_KEY separately. Windows ACLs and encrypted temporary storage are the operator's responsibility; POSIX permissions are not Windows ACLs.

## Scheduled external export

Set LIBRARY_BACKUP_EXTERNAL_DIRECTORY and LIBRARY_BACKUP_KEY_FILE in .env to existing paths outside the project. Create a file named .library-backup-target in the destination directory containing exactly meine-bibliothek-backups-v1 (a trailing newline is fine). This marker prevents accidental writes to an unprepared mount. Keep the key outside the destination too. Configure actual filesystem permissions separately. Run php artisan optimize:clear and php artisan library:backup-external to test. The scheduler runs this weekly on Sunday at 05:00 Europe/Berlin if both values are configured. A disconnected drive causes failure rather than a silent fallback. External retention is manual. A fresh local ZIP is created on each external export.

## Disaster recovery on a fresh installation

Install the same or newer compatible application revision and dependencies. Restore the separately secured original .env and APP_KEY, adjust the configured database and digital storage paths to the new host, and ensure the database path is absolute. Do not migrate or create an empty SQLite file before recovery. Stop all app processes. The configured database and SQLite sidecars must not exist, and digital storage must be absent or empty. Run:
`php artisan library:recover "E:/Bibliothek.libbackup" --key-file="C:/Users/YOURNAME/library-backup.key" --offline`
or supply a full ZIP without a key. The command stages and verifies data before publication. If publishing the database fails after publishing media, those media are retained and must be moved aside before retrying. Run php artisan migrate and php artisan optimize:clear, build assets if necessary, then test login and downloads. The archive excludes application configuration and APP_KEY. Keep these in a separate protected backup.
