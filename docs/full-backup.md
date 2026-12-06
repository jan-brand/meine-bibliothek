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

The destination directory must already exist. The command verifies the ZIP and authenticates a decryption round trip before publishing. The original ZIP remains unencrypted. External copies are currently manual; no automatic upload or retention at the destination is configured.

## Automated full restore

Stop the web server, scheduler and workers. With the existing SQLite database available, run:
`php artisan library:restore-full "path/to/full.zip" --offline`
or
`php artisan library:restore-full "E:\LibraryBackups\full.libbackup" --key-file="C:\Users\YOURNAME\library-backup.key" --offline`
The command verifies the archive, creates a full rollback archive and preserves existing digital files. It aborts on conflicting file contents. New files copied before a failed database restore may remain unreferenced; no existing media are removed. A missing or corrupt current database requires separate offline recovery. Run migrations after success before restarting. Keep the Laravel application configuration and APP_KEY separately. Windows ACLs and encrypted temporary storage are the operator's responsibility; POSIX permissions are not Windows ACLs.
