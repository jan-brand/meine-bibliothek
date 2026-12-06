<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Support\FullBackupVerifier;
use Throwable;

class VerifyCompleteBackup extends Command
{
    protected $signature='library:backup-verify {archive : Path to full ZIP backup}';
    protected $description='Verify database integrity and all digital file checksums without restoring';
    public function handle(): int
    {
        try{
            $manifest=FullBackupVerifier::verify($this->argument('archive'));
            $this->info('Verified database and '.count($manifest['media']).' digital files.');
            return self::SUCCESS;
        }catch(Throwable $e){$this->error('Verification failed: '.$e->getMessage());return self::FAILURE;}
    }
}
