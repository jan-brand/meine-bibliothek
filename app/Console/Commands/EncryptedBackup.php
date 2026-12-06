<?php
namespace App\Console\Commands;
use App\Support\{BackupEncryption,FullBackupVerifier};
use Illuminate\Console\Command;
use Throwable;

class EncryptedBackup extends Command
{
    protected $signature='library:backup-encrypted {archive : Verified local ZIP} {destination : New external .libbackup file} {--key-file= : Independent base64 backup key file}';
    protected $description='Encrypt a verified full archive to a separate destination';
    public function handle(): int
    {
        try{
            $key=BackupEncryption::key((string)$this->option('key-file'));
            $archive=$this->argument('archive');$destination=$this->argument('destination');
            FullBackupVerifier::verify($archive);
            if(!str_ends_with($destination,'.libbackup')||file_exists($destination))throw new \RuntimeException('Choose a new .libbackup destination.');
            $partial=$destination.'.'.bin2hex(random_bytes(6)).'.partial';
            try{
                BackupEncryption::transform($archive,$partial,$key);
                // Round-trip verification before publication.
                $check=tempnam(sys_get_temp_dir(),'libverify-');
                if($check===false)throw new \RuntimeException('Cannot stage verification.');
                unlink($check);
                try{BackupEncryption::transform($partial,$check,$key,true);
                    if(hash_file('sha256',$archive)!==hash_file('sha256',$check))throw new \RuntimeException('Round trip mismatch.');
                }finally{if(is_file($check))unlink($check);}
                if(file_exists($destination)||!rename($partial,$destination))throw new \RuntimeException('Cannot publish encrypted backup.');
            }finally{if(is_file($partial))unlink($partial);}
            $this->info('Encrypted backup verified and saved. Keep the key separately.');return self::SUCCESS;
        }catch(Throwable $e){$this->error($e->getMessage());return self::FAILURE;}
    }
}
