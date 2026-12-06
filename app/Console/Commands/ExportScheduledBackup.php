<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Throwable;

class ExportScheduledBackup extends Command
{
    protected $signature='library:backup-external';
    protected $description='Create a fresh full backup and export an authenticated encrypted copy to a configured external directory';

    public function handle(): int
    {
        $directory=config('library_backup.external_directory');
        $key=config('library_backup.key_file');
        if(!is_string($directory)||!is_dir($directory)||!is_writable($directory)||!is_string($key)){
            $this->error('Configure an existing writable external directory and a separate key file.');return self::FAILURE;
        }
        try{
            \App\Support\BackupEncryption::key($key);
            $external=realpath($directory);
            $project=realpath(base_path());
            $keyPath=realpath($key);
            $canonical=fn($p)=>strtolower(str_replace('\\','/',$p));
            $under=fn($p,$root)=>$canonical($p)===$canonical($root)||str_starts_with($canonical($p),rtrim($canonical($root),'/').'/');
            if($under($external,$project)||$under($keyPath,$external)||$under($keyPath,$project)){
                throw new \RuntimeException('External directory and key must be separate and outside the project.');
            }
            $marker=$external.'/.library-backup-target';
            if(!is_file($marker)||trim(file_get_contents($marker))!=='meine-bibliothek-backups-v1'){
                throw new \RuntimeException('External target marker missing. Check that the intended drive is mounted.');
            }
            $local=storage_path('app/private/full-backups');
            $before=glob($local.'/library-full-*.zip')?:[];
            if($this->call('library:backup-full',['--keep'=>7])!==self::SUCCESS)return self::FAILURE;
            $created=array_values(array_diff(glob($local.'/library-full-*.zip')?:[],$before));
            if(count($created)!==1)throw new \RuntimeException('Cannot identify the newly created full archive.');
            $archive=$created[0];
            $destination=$external.'/'.basename($archive,'.zip').'.libbackup';
            if($this->call('library:backup-encrypted',['archive'=>$archive,'destination'=>$destination,'--key-file'=>$key])!==self::SUCCESS)return self::FAILURE;
            $this->info('External encrypted copy saved. External archives are not automatically deleted.');
            return self::SUCCESS;
        }catch(Throwable $e){$this->error($e->getMessage());return self::FAILURE;}
    }
}
