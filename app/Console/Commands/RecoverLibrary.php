<?php
namespace App\Console\Commands;

use App\Support\{BackupEncryption,FullBackupVerifier};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ZipArchive;
use Throwable;

class RecoverLibrary extends Command
{
    protected $signature='library:recover {archive} {--key-file=} {--offline : Confirm server and scheduler stopped}';
    protected $description='Recover a full library onto an empty database and empty digital store';

    public function handle(): int
    {
        $connection=config('database.default');
        $target=config('database.connections.'.$connection.'.database');
        $digital=config('filesystems.disks.digital.root');
        if(!$this->option('offline')||config('database.connections.'.$connection.'.driver')!=='sqlite'||!is_string($target)||$target===':memory:'||!is_string($digital)){
            $this->error('Offline recovery requires configured file-backed SQLite and local digital storage.');return self::FAILURE;
        }
        foreach(['','-wal','-shm','-journal'] as $suffix)if(file_exists($target.$suffix)||is_link($target.$suffix)){
            $this->error('Database or sidecar exists. Recovery refuses to overwrite existing files.');return self::FAILURE;
        }
        if(is_link($digital)||(file_exists($digital)&&(!is_dir($digital)||count(scandir($digital))!==2))){
            $this->error('Digital storage is not empty. Move existing files aside first.');return self::FAILURE;
        }
        $mask=umask(0077);$work=null;$zip=null;$stagedDb=null;$stagedMedia=null;$publishedMedia=false;$success=false;
        try{
            $dir=storage_path('app/private/full-backups');File::ensureDirectoryExists($dir,0700,true);
            $work=$dir.'/recover-'.bin2hex(random_bytes(12));
            if(!mkdir($work,0700))throw new \RuntimeException('Cannot create staging directory.');
            $source=$this->argument('archive');$local=$work.'/archive.zip';
            if(str_ends_with($source,'.libbackup'))BackupEncryption::transform($source,$local,BackupEncryption::key((string)$this->option('key-file')),true);
            elseif(!copy($source,$local))throw new \RuntimeException('Cannot stage archive.');
            $manifest=FullBackupVerifier::verify($local);
            File::ensureDirectoryExists(dirname($target),0700,true);
            File::ensureDirectoryExists(dirname($digital),0700,true);
            $stagedDb=$target.'.recover-'.bin2hex(random_bytes(6));
            $stagedMedia=$digital.'.recover-'.bin2hex(random_bytes(6));
            if(!mkdir($stagedMedia,0700)||!mkdir($stagedMedia.'/media',0700))throw new \RuntimeException('Cannot stage media.');
            $zip=new ZipArchive();
            if($zip->open($local,ZipArchive::RDONLY)!==true)throw new \RuntimeException('Cannot reopen archive.');
            $this->extract($zip,'database.sqlite',$stagedDb,$manifest['database']['sha256']);
            foreach($manifest['media'] as $entry)$this->extract($zip,$entry['path'],$stagedMedia.'/media/'.basename($entry['path']),$entry['sha256']);
            $zip->close();$zip=null;
            foreach(['','-wal','-shm','-journal'] as $suffix)if(file_exists($target.$suffix)||is_link($target.$suffix))throw new \RuntimeException('Database appeared during recovery.');
            if(is_dir($digital)&&!is_link($digital)&&count(scandir($digital))===2)rmdir($digital);
            if(file_exists($digital)||is_link($digital)||!rename($stagedMedia,$digital))throw new \RuntimeException('Cannot publish recovered media.');
            $publishedMedia=true;
            if(file_exists($target)||is_link($target)||!rename($stagedDb,$target))throw new \RuntimeException('Cannot publish recovered database.');
            $success=true;
            $this->info('Recovery complete. Restore the original app configuration and APP_KEY, run migrations, then start the server.');
            return self::SUCCESS;
        }catch(Throwable $e){$this->error($e->getMessage());return self::FAILURE;}
        finally{
            if($zip instanceof ZipArchive)$zip->close();
            if($stagedDb&&is_file($stagedDb))unlink($stagedDb);
            if($stagedMedia&&is_dir($stagedMedia))File::deleteDirectory($stagedMedia);
            if(!$success&&$publishedMedia)$this->warn('Recovered files were retained; database was not published. Move the digital folder aside before retrying.');
            if($work&&is_dir($work))File::deleteDirectory($work);
            umask($mask);
        }
    }

    private function extract(ZipArchive $zip,string $entry,string $target,string $hash): void
    {
        $in=$zip->getStream($entry);
        if(!$in)throw new \RuntimeException('Missing archive entry.');
        $out=null;
        try{
            $out=fopen($target,'xb');
            if(!$out||stream_copy_to_stream($in,$out)===false||!fflush($out))throw new \RuntimeException('Cannot extract archive entry.');
        }finally{fclose($in);if(is_resource($out))fclose($out);}
        if(hash_file('sha256',$target)!==$hash)throw new \RuntimeException('Extracted checksum mismatch.');
    }
}
